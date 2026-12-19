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

    // ---- Receipt email (M5, checkout/_mailer.php) via PHPMailer + Gmail SMTP ----
    // Leave smtp_user / smtp_pass empty to switch email off (orders still go through).
    // smtp_pass is a Gmail APP PASSWORD (Google Account > Security > 2-Step Verification
    // > App passwords), NOT your normal Gmail password. Put it only in config.php.
    'smtp_host'      => 'smtp.gmail.com',
    'smtp_port'      => 587,               // 587 = STARTTLS, 465 = SSL
    'smtp_user'      => '',                // e.g. yourshop@gmail.com
    'smtp_pass'      => '',                // 16-character Gmail app password
    'mail_from'      => '',                // usually the same as smtp_user
    'mail_from_name' => 'Sarawakian Roots',

    // ---- Overselling test only (M5) ----
    // Seconds the checkout holds its stock locks so a 2nd browser can try to buy
    // the same last unit. Keep 0 normally (and always 0 on the live site).
    'checkout_lock_delay' => 0,
];