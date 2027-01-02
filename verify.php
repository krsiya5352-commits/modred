<?php
require __DIR__ . '/includes/init.php';

$token = input('token', 64, is_post() ? $_POST : $_GET);
$tokenUser = $token !== '' ? token_user($token, 'verify') : 0;

if (is_post()) {
    check_csrf();
    if ($token !== '') {
        if ($tokenUser) {
            q('UPDATE users SET email_verified_at = NOW() WHERE id = ?', [$tokenUser]);
            q("DELETE FROM tokens WHERE user_id = ? AND purpose = 'verify'", [$tokenUser]);
            flash('Your email is verified.');
        }
        redirect($tokenUser ? 'index.php' : 'verify.php?token=' . urlencode($token));
    }
    $u = require_login();
    if (!verified($u)) {
        if (too_many('verify:' . $u['id'], 3, 3600)) {
            flash('Please wait an hour before asking again.');
        } else {
            hit('verify:' . $u['id']);
            flash(send_verification((int) $u['id'], $u['email']) ? 'Email sent.' : 'The email could not be sent. Please try later.');
        }
    }
    redirect('verify.php');
}
$u = $token === '' ? require_login() : null;

page_start('Verify email', 'narrow');
?>
<div class="card stack18">
  <h1>Verify your email</h1>
  <?php if ($token !== '' && $tokenUser): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>"><button class="btn primary">Verify my email</button></form>
  <?php elseif ($token !== ''): ?>
    <p>This link is wrong, already used or too old. <a href="verify.php">Ask for a new one</a></p>
  <?php elseif (verified($u)): ?>
    <p>Nothing to do. You can write and comment.</p>
  <?php else: ?>
    <p>We sent a link to <strong><?= e($u['email']) ?></strong>. Open it to write and comment. Until then you can read.</p>
    <form method="post"><?= csrf_field() ?><button class="btn">Send again</button></form>
  <?php endif; ?>
</div>
<?php page_end();
