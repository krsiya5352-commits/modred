<?php
const ICONS = [
    'folder' => '<path d="M3 6a2 2 0 0 1 2-2h4l2 3h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    'bookmark' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
    'author' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>',
    'star' => '<path d="M12 3l2.8 5.8 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.7l6.2-.9z"/>',
    'bubble' => '<path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/>',
    'share' => '<path d="M12 3v12M7 8l5-5 5 5M5 14v6h14v-6"/>',
];

function icon(string $name, int $size = 18, bool $filled = false): string
{
    return '<svg aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="' . ($filled ? 'currentColor' : 'none')
        . '" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . ICONS[$name] . '</svg>';
}

/** Adds the file's change time, so browsers fetch a new copy after every update. */
function asset(string $path): string
{
    return $path . '?v=' . filemtime(__DIR__ . '/../' . $path);
}

/** Small round profile picture, or the first letter of the name. */
function avatar(string $name, ?string $photo, string $class = ''): string
{
    $class = trim('avatar ' . $class);
    if ($photo) {
        $size = str_contains($class, 'large') ? 96 : 32;
        return '<img class="' . e($class) . '" src="uploads/profiles/' . e($photo) . '" width="' . $size . '" height="' . $size . '" alt="">';
    }
    return '<span class="' . e($class) . '" aria-hidden="true">' . e(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
}

function page_start(string $title, string $width = 'wide'): void
{
    $u = user();
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · MOdred</title>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link href="<?= asset('assets/style.css') ?>" rel="stylesheet">
<link rel="icon" href="assets/logo.png">
<script src="<?= asset('assets/app.js') ?>" defer></script>
</head>
<body>
<header class="top">
  <a href="index.php" class="brand"><img src="assets/logo.png" alt="">MOdred</a>
  <nav>
    <a href="search.php">Search</a>
    <a href="write.php">Write</a>
    <a href="writer.php" class="navlink"><?= icon('folder') ?>My writing</a>
    <a href="reading-list.php" class="navlink"><?= icon('bookmark') ?>Reading list</a>
  </nav>
  <?php if ($u && $u['role'] === 'admin'): ?><a href="reports.php">Reports</a><?php endif; ?>
  <?php if ($u): ?>
    <a href="writer.php" class="me" title="My profile"><?= avatar($u['pen_name'], $u['photo']) ?><span><?= e($u['pen_name']) ?></span></a>
    <form method="post" action="action.php"><?= csrf_field() ?><input type="hidden" name="do" value="logout"><button class="btn">Log out</button></form>
  <?php else: ?>
    <a href="login.php" class="loginicon" aria-label="Log in" title="Log in"><?= icon('author', 20) ?></a>
    <a href="signup.php" class="signup">Sign up</a>
  <?php endif; ?>
</header>
<main class="<?= e($width) ?>">
<?php
    if ($m = flash()) {
        echo '<p class="flash" role="status">' . e($m) . '</p>';
    }
}

function page_end(): void
{
    ?>
</main>
<footer><a href="terms.php">Terms</a><a href="privacy.php">Privacy</a><a href="copyright.php">Copyright complaints</a></footer>
</body>
</html>
<?php
}

function cover_class(array $work): string
{
    return 'c' . ((int) $work['id'] % COVER_COLORS);
}

function cover_img(array $work): string
{
    return $work['cover'] ? '<img src="uploads/covers/' . e($work['cover']) . '" alt="">' : '';
}

function work_url(array $work): string
{
    if ($work['type'] === 'novel') {
        return 'novel.php?id=' . (int) $work['id'];
    }
    return 'read.php?work=' . (int) $work['id'];
}
