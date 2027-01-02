<?php
// A very small email sender (SMTP), so that nothing extra has to be installed.

function mail_on(): bool
{
    return config()['mail_user'] !== '' && config()['mail_pass'] !== '';
}

/** Send a plain text email. Returns false and writes to the PHP error log if it fails. */
function send_mail(string $to, string $subject, string $body): bool
{
    $c = config();
    if (!mail_on() || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $server = ($c['mail_secure'] === 'ssl' ? 'ssl://' : '') . $c['mail_host'];
    $s = @stream_socket_client($server . ':' . $c['mail_port'], $errno, $error, 15);
    if (!$s) {
        error_log("Mail: cannot connect ($error)");
        return false;
    }
    stream_set_timeout($s, 15);
    // Send one line (or none) and check the number at the start of the reply.
    $say = function (?string $line, int $expect) use ($s): void {
        if ($line !== null) {
            fwrite($s, $line . "\r\n");
        }
        do {
            $reply = (string) fgets($s, 1000);
        } while (isset($reply[3]) && $reply[3] === '-');
        if ((int) $reply !== $expect) {
            throw new RuntimeException('server said ' . trim($reply));
        }
    };
    try {
        $say(null, 220);
        $say('EHLO localhost', 250);
        $say('AUTH LOGIN', 334);
        $say(base64_encode($c['mail_user']), 334);
        $say(base64_encode(str_replace(' ', '', $c['mail_pass'])), 235);
        $say('MAIL FROM:<' . $c['mail_user'] . '>', 250);
        $say('RCPT TO:<' . $to . '>', 250);
        $say('DATA', 354);
        $message = 'From: MOdred <' . $c['mail_user'] . ">\r\nTo: <$to>\r\nSubject: $subject\r\nDate: " . date('r')
            . "\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n"
            . preg_replace('/^\./m', '..', str_replace("\n", "\r\n", $body));
        $say($message . "\r\n.", 250);
        fwrite($s, "QUIT\r\n");
        return true;
    } catch (RuntimeException $e) {
        error_log('Mail: ' . $e->getMessage());
        return false;
    } finally {
        fclose($s);
    }
}

/** A new one-time link token. Older ones for the same purpose stop working. */
function new_token(int $userId, string $purpose, int $seconds): string
{
    $token = bin2hex(random_bytes(32));
    q('DELETE FROM tokens WHERE (user_id = ? AND purpose = ?) OR expires_at < ?', [$userId, $purpose, time()]);
    q('INSERT INTO tokens (token_hash, user_id, purpose, expires_at) VALUES (?, ?, ?, ?)', [hash('sha256', $token), $userId, $purpose, time() + $seconds]);
    return $token;
}

/** The user a token belongs to, or 0 if it is wrong, used or expired. */
function token_user(string $token, string $purpose): int
{
    return (int) q('SELECT user_id FROM tokens WHERE token_hash = ? AND purpose = ? AND expires_at >= ?', [hash('sha256', $token), $purpose, time()])->fetchColumn();
}

function site_link(string $path): string
{
    return rtrim(config()['site_url'], '/') . '/' . $path;
}

function send_verification(int $userId, string $email): bool
{
    $link = site_link('verify.php?token=' . new_token($userId, 'verify', 86400));
    return send_mail($email, 'Verify your MOdred email', "Open this link to verify your email:\n\n$link\n\nIt works once, for 24 hours.\nIf you did not sign up, ignore this email.\n");
}
