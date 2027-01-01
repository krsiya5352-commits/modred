<?php
// XAMPP default database settings. To use a password, create config.local.php
// (it is not uploaded to GitHub) and return the changed values there.
$config = [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'modred',
    'db_user' => 'root',
    'db_pass' => '',
];
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}
return $config;
