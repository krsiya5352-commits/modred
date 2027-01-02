<?php
require __DIR__ . '/includes/init.php';

if (user()) {
    redirect('index.php');
}
$error = null;
$username = '';
if (is_post()) {
    check_csrf();
    $username = strtolower(input('username', 40));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $key = 'login:' . ($_SERVER['REMOTE_ADDR'] ?? '') . ':' . $username;
    if (too_many($key, 5, 900)) {
        $error = 'Too many wrong tries. Please wait 15 minutes.';
    } else {
        $row = q('SELECT id, password_hash FROM users WHERE username = ?', [$username])->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            login_as((int) $row['id'], $row['password_hash']);
            redirect('index.php');
        }
        hit($key);
        $error = 'Wrong username or password.';
    }
}
page_start('Log in', 'narrow');
?>
<form method="post" class="card stack18">
  <?= csrf_field() ?>
  <h1>Log in</h1>
  <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <div class="stack6"><label for="le">Username</label><input class="field" id="le" name="username" required autocomplete="username" placeholder="Your username" value="<?= e($username) ?>"></div>
  <div class="stack6"><label for="lp">Password</label><input class="field" id="lp" type="password" name="password" required placeholder="Your password" autocomplete="current-password"></div>
  <button class="btn primary">Log in</button>
  <p><a href="forgot.php">Forgot password?</a></p>
  <p>New here? <a href="signup.php">Create an account</a></p>
</form>
<?php page_end();
