<?php
require __DIR__ . '/includes/init.php';

$sent = false;
if (is_post() && mail_on()) {
    check_csrf();
    $email = strtolower(input('email', 190));
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!too_many("forgot:$ip", 5, 3600) && !too_many("forgot:$email", 3, 3600)) {
        hit("forgot:$ip");
        hit("forgot:$email");
        $row = q('SELECT id, username FROM users WHERE email = ?', [$email])->fetch();
        if ($row) {
            $link = site_link('reset.php?token=' . new_token((int) $row['id'], 'reset', 3600));
            send_mail($email, 'Reset your MOdred password', "Your username is: {$row['username']}\n\nOpen this link to choose a new password:\n\n$link\n\nIt works once, for 1 hour.\nIf you did not ask for this, ignore this email.\n");
        }
    }
    $sent = true; // the same answer whether or not the address has an account
}
page_start('Forgot password', 'narrow');
?>
<div class="card stack18">
  <h1>Forgot password</h1>
  <?php if (!mail_on()): ?>
    <p>Password reset is not set up on this site yet. Please contact the site owner.</p>
  <?php elseif ($sent): ?>
    <p>If that email has an account, we sent a link to it.</p>
  <?php else: ?>
    <form method="post" class="stack10"><?= csrf_field() ?>
      <label for="fe">Email</label><input class="field" id="fe" type="email" name="email" maxlength="190" required>
      <button class="btn primary">Send link</button>
    </form>
  <?php endif; ?>
</div>
<?php page_end();
