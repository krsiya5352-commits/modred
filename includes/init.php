<?php
declare(strict_types=1);

const GENRES = ['Romance', 'Fantasy', 'Mystery', 'Horror', 'Adventure', 'Drama', 'Poetry', 'Other'];
const COVER_COLORS = 6;
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

error_reporting(E_ALL);
ini_set('display_errors', '0');
mb_internal_encoding('UTF-8');

header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

ini_set('session.use_strict_mode', '1');
session_name('modred');
session_set_cookie_params([
    'path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo 'Something went wrong. Check that MySQL is running and sql/modred.sql is imported. Details are in the PHP error log.';
});

function config(): array
{
    static $c;
    return $c ??= require __DIR__ . '/../config.php';
}

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $c = config();
        $pdo = new PDO(
            "mysql:host={$c['db_host']};port={$c['db_port']};dbname={$c['db_name']};charset=utf8mb4",
            $c['db_user'],
            $c['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Read a text field safely (arrays sent in place of text are ignored). */
function input(string $key, int $max = 200, array $source = null): string
{
    $v = ($source ?? $_POST)[$key] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
        return '';
    }
    return mb_substr(trim(str_replace("\r\n", "\n", $v)), 0, $max);
}

function get_id(string $key): int
{
    return (int) input($key, 10, $_GET);
}

function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = q('SELECT id, email, username, pen_name, photo, bio, role, password_hash, email_verified_at FROM users WHERE id = ?', [$_SESSION['uid']])->fetch() ?: null;
            // A changed password logs out every older session.
            if ($u && !hash_equals(password_mark($u['password_hash']), (string) ($_SESSION['pw'] ?? ''))) {
                $u = null;
            }
        }
    }
    return $u;
}

function password_mark(string $hash): string
{
    return substr(hash('sha256', $hash), 0, 16);
}

function login_as(int $id, string $hash): void
{
    session_regenerate_id(true);
    $_SESSION = ['uid' => $id, 'pw' => password_mark($hash)];
}

/** Writing and commenting need a verified email, once email sending is set up. */
function verified(array $u): bool
{
    return !mail_on() || $u['email_verified_at'] !== null;
}

function redirect(string $to): void
{
    header('Location: ' . $to, true, 303);
    exit;
}

/** Only allow redirects to pages of this site. */
function safe_back(string $to): string
{
    return preg_match('/^[a-z\-]+\.php(\?[a-zA-Z0-9=&_\-]*)?(#[a-z0-9\-]+)?$/', $to) ? $to : 'index.php';
}

function require_login(): array
{
    if ($u = user()) {
        return $u;
    }
    flash('Please log in first.');
    redirect('login.php');
}

function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Call at the start of every POST. */
function check_csrf(): void
{
    // A too-large upload arrives as an empty POST.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        fail(413, 'That upload is too large. Images must be 2 MB or less.');
    }
    if (!hash_equals(csrf_token(), input('csrf', 64))) {
        fail(400, 'This form has expired. Go back, reload the page and try again.');
    }
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function fail(int $code, string $msg): void
{
    http_response_code($code);
    page_start($code === 404 ? 'Not found' : 'Sorry', 'narrow');
    echo '<div class="card"><h1>Sorry</h1><p>' . e($msg) . '</p><p><a href="index.php">Go to the home page</a></p></div>';
    page_end();
    exit;
}

/** True if this key was used $max times within $seconds. */
function too_many(string $key, int $max, int $seconds): bool
{
    q('DELETE FROM rate_log WHERE at < ?', [time() - 86400]);
    return (int) q('SELECT COUNT(*) FROM rate_log WHERE bucket = ? AND at > ?', [hash('sha256', $key), time() - $seconds])->fetchColumn() >= $max;
}

function hit(string $key): void
{
    q('INSERT INTO rate_log (bucket, at) VALUES (?, ?)', [hash('sha256', $key), time()]);
}

/** Save an uploaded image. Returns the new file name, null if none was sent. */
function save_image(string $field, string $folder, ?string &$error): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || is_array($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > MAX_IMAGE_BYTES) {
        $error = 'The image must be 2 MB or less.';
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        $error = 'The image could not be uploaded.';
        return null;
    }
    $info = @getimagesize($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime'] ?? ''] ?? null;
    if (!$ext || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 25000000) {
        $error = 'Please choose a JPG, PNG or WebP image.';
        return null;
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . "/../uploads/$folder/$name")) {
        $error = 'The image could not be saved.';
        return null;
    }
    if ($ext === 'jpg') {
        strip_jpeg_data(__DIR__ . "/../uploads/$folder/$name");
    }
    return $name;
}

/** Remove the APP1 blocks of a JPEG, where cameras keep the place and time. */
function strip_jpeg_data(string $path): void
{
    $in = file_get_contents($path);
    if ($in === false || substr($in, 0, 2) !== "\xFF\xD8") {
        return;
    }
    $out = "\xFF\xD8";
    $i = 2;
    $len = strlen($in);
    while ($i + 4 <= $len && $in[$i] === "\xFF" && $in[$i + 1] !== "\xDA") {
        $size = (ord($in[$i + 2]) << 8) + ord($in[$i + 3]) + 2;
        if ($in[$i + 1] !== "\xE1") {
            $out .= substr($in, $i, $size);
        }
        $i += $size;
    }
    file_put_contents($path, $out . substr($in, $i));
}

function delete_image(?string $name, string $folder): void
{
    if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        @unlink(__DIR__ . "/../uploads/$folder/$name");
    }
}

require __DIR__ . '/layout.php';
require __DIR__ . '/content.php';
require __DIR__ . '/mail.php';
