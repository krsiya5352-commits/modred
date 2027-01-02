<?php
require __DIR__ . '/includes/init.php';

$token = input('token', 64, is_post() ? $_POST : $_GET);
$userId = $token !== '' ? token_user($token, 'reset') : 0;
$error = null;

if (is_post() && $userId) {
    check_csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'The password must be 8 to 72 characters.';
    } else {
        // The link arrived by email, so the address is also verified.
        q('UPDATE users SET password_hash = ?, email_verified_at = COALESCE(email_verified_at, NOW()) WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
        q('DELETE FROM tokens WHERE user_id = ?', [$userId]);
        $_SESSION = [];
        flash('Password changed. Please log in.');
        redirect('login.php');
    }
}
page_start('New password', 'narrow');
?>
<div class="card stack18">
  <h1>New password</h1>
  <?php if (!$userId): ?>
    <p>This link is wrong, already used or too old. <a href="forgot.php">Ask for a new one</a></p>
  <?php else: ?>
    <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="stack10"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
      <label for="np">New password</label><input class="field" id="np" type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
      <button class="btn primary">Save password</button>
    </form>
  <?php endif; ?>
</div>
<?php page_end();
