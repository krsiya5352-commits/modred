<?php
require __DIR__ . '/includes/init.php';

if (user()) {
    redirect('index.php');
}
$error = null;
$name = $email = '';
if (is_post()) {
    check_csrf();
    $name = input('pen_name', 60);
    $email = strtolower(input('email', 190));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if ($name === '') {
        $error = 'Please enter a name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a real email address.';
    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = 'The password must be 8 to 72 characters.';
    } elseif (too_many("signup:$ip", 5, 3600)) {
        $error = 'Too many new accounts from here. Please try again later.';
    } elseif (q('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
        $error = 'This email already has an account. Please log in.';
    } else {
        q('INSERT INTO users (email, password_hash, pen_name) VALUES (?, ?, ?)', [$email, password_hash($password, PASSWORD_DEFAULT), $name]);
        $newId = (int) db()->lastInsertId(); // read before anything else is inserted
        hit("signup:$ip");
        session_regenerate_id(true);
        $_SESSION = ['uid' => $newId];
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
  <div class="stack6"><label for="n">Name</label><input class="field" id="n" name="pen_name" maxlength="60" required placeholder="Your pen name" value="<?= e($name) ?>"></div>
  <div class="stack6"><label for="e">Email</label><input class="field" id="e" type="email" name="email" maxlength="190" required placeholder="you@example.com" value="<?= e($email) ?>"></div>
  <div class="stack6"><label for="pw">Password</label><input class="field" id="pw" type="password" name="password" minlength="8" maxlength="72" required placeholder="At least 8 characters" autocomplete="new-password"></div>
  <button class="btn primary">Sign up</button>
  <p>Already have an account? <a href="login.php">Log in</a></p>
</form>
<?php page_end();
