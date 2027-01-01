# MOdred

A website to publish and read stories, articles and novels. PHP + MySQL.

## Run it with XAMPP
1. Install XAMPP (PHP 8 or newer). Open the XAMPP Control Panel.
2. Start **Apache** and **MySQL**.
3. Unzip, and copy the `modred` folder into `C:\xampp\htdocs\`.
4. Open http://localhost/phpmyadmin , click **Import**, choose `modred/sql/modred.sql`, click **Import** (or **Go**).
5. Optional sample stories: import `modred/sql/sample-data.sql` the same way.
6. Open http://localhost/modred and click **Sign up**.

If you imported `modred.sql` before the update with selected-word comments, also import `sql/update-comments.sql`.

XAMPP's default database user (root, no password) works as it is.
If your MySQL has a password, create `config.local.php` next to `config.php`:

    <?php return ['db_pass' => 'your password'];

## Manage reports (in phpMyAdmin)
- New reports are in the `reports` table.
- Hide a comment: in `comments`, set `hidden` to 1.
- Remove a story: in `works`, set `status` to `removed`.
- Remove one chapter: in `chapters`, set `status` to `removed`.
- Set the report's `status` to `closed` when done.

## Before putting it on the internet
- Set a MySQL password and use HTTPS. Keep phpMyAdmin off the public internet.
- Add email confirmation and password reset (needs an email service). Not built yet.
- Finish the Terms, Privacy and Copyright pages and add your contact email.
- Delete the sample writers if you imported them.
