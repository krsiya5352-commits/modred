<?php
require __DIR__ . '/includes/init.php';

if (user()) {
    redirect('index.php');
}
$error = null;
$name = $email = '';
if (is_post()) {
    check_csrf();
    $name = input('username', 40);
    $email = strtolower(input('email', 190));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $username = strtolower($name);
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) {
        $error = 'The username must be 3 to 30 letters, numbers or _ (no spaces).';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a real email address.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'The password must be 8 to 72 characters.';
    } elseif (too_many("signup:$ip", 5, 3600)) {
        $error = 'Too many new accounts from here. Please try again later.';
    } elseif (q('SELECT 1 FROM users WHERE username = ?', [$username])->fetch()) {
        $error = 'This username is taken. Please choose another.';
    } elseif (q('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
        $error = 'This email already has an account. Please log in.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        q('INSERT INTO users (email, password_hash, username, pen_name) VALUES (?, ?, ?, ?)', [$email, $hash, $username, $name]);
        $newId = (int) db()->lastInsertId(); // read before anything else is inserted
        hit("signup:$ip");
        login_as($newId, $hash);
        if (mail_on()) {
            flash(send_verification($newId, $email) ? 'Welcome! We sent you an email to verify your address.' : 'Welcome! The email could not be sent. Try "Send again".');
            redirect('verify.php');
        }
        flash('Welcome to MOdred!');
        redirect('index.php');
    }
}
page_start('Sign up', 'narrow');
?>
<form method="post" class="card stack18">
  <?= csrf_field() ?>
  <h1>Create account</h1>
  <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
  <div class="stack6"><label for="n">Username</label><input class="field" id="n" name="username" minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+" title="Letters, numbers and _ only" required autocomplete="username" placeholder="Letters, numbers and _" value="<?= e($name) ?>"></div>
  <div class="stack6"><label for="e">Email</label><input class="field" id="e" type="email" name="email" maxlength="190" required placeholder="you@example.com" value="<?= e($email) ?>"></div>
  <div class="stack6"><label for="pw">Password</label><input class="field" id="pw" type="password" name="password" minlength="8" maxlength="72" required placeholder="At least 8 characters" autocomplete="new-password"></div>
  <button class="btn primary">Sign up</button>
  <p>Already have an account? <a href="login.php">Log in</a></p>
</form>
<?php page_end();
