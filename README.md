# MOdred

A website to publish and read stories, articles and novels. PHP + MySQL.

## Run it with XAMPP
1. Install XAMPP (PHP 8 or newer). Open the XAMPP Control Panel.
2. Start **Apache** and **MySQL**.
3. Unzip, and copy the `modred` folder into `C:\xampp\htdocs\`.
4. Open http://localhost/phpmyadmin , click **Import**, choose `modred/sql/modred.sql`, click **Import** (or **Go**).
5. Optional sample stories: import `modred/sql/sample-data.sql` the same way.
6. Open http://localhost/modred and click **Sign up**.

## Update an existing copy
Start MySQL, then double-click `update.bat` (it runs `git pull` and the files `sql/update-*.sql`).

## Log in
People log in with a **username** and password. Accounts made before usernames got one from their name
(small letters, no spaces). To see them: `SELECT pen_name, username FROM users;`

## Email verification and "forgot password"
They are off until you give MOdred an email account. Create `config.local.php` next to `config.php`:

    <?php return [
        'mail_user' => 'yourname@gmail.com',
        'mail_pass' => 'your 16 letter Gmail app password',
        'site_url'  => 'http://localhost/modred',
    ];

The app password needs 2-Step Verification on that Google account. Never upload this file.

XAMPP's default database user (root, no password) works as it is.
If your MySQL has a password, add `'db_pass' => 'your password'` to `config.local.php`.

## Reports
Make yourself the owner in phpMyAdmin: `UPDATE users SET role='admin' WHERE username='yourname';`
Then a **Reports** link appears in the top bar.

## Before putting it on the internet
- Set a MySQL password and use HTTPS. Keep phpMyAdmin off the public internet.
- Set `site_url` to your real address.
- Finish the Terms, Privacy and Copyright pages and add your contact email.
- Delete the sample writers if you imported them.
