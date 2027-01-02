<?php
// XAMPP default database settings. To use a password, create config.local.php
// (it is not uploaded to GitHub) and return the changed values there.
$config = [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'modred',
    'db_user' => 'root',
    'db_pass' => '',
    // Email (needed for verification and "forgot password"). Put real values in config.local.php.
    'mail_user' => '',
    'mail_pass' => '',
    'mail_host' => 'smtp.gmail.com',
    'mail_port' => 465,
    'mail_secure' => 'ssl',
    // The address people open; links in emails start with it.
    'site_url' => 'http://localhost/modred',
];
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}
return $config;
