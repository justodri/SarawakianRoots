<?php
/**
 * Copy this file to includes/config.php and fill in your own values.
 * includes/config.php is in .gitignore - NEVER commit it.
 * (On the live host you can instead put it ABOVE the web root at
 *  <account root>/sr-config/config.php - db.php looks there first.)
 */
return [
    'db_host'      => '127.0.0.1',
    'db_port'      => 3306,
    'db_name'      => 'sarawakian_roots',   // live host: the if0_... name from MySQL Databases
    'db_user'      => 'root',               // live host: your InfinityFree DB user
    'db_pass'      => '',                   // XAMPP root = empty. Live host: real password
    'db_charset'   => 'utf8mb4',
    'timezone'     => 'Asia/Kuala_Lumpur',  // PHP time zone
    'db_time_zone' => '+08:00',             // MySQL session time zone
    'log_file'     => null,                 // optional: path for the private DB error log
];