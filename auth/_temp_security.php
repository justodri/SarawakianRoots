<?php
// auth/_temp_security.php — TEMPORARY helpers until M8 pushes includes/security.php.
// Once M8's file exists, replace the require of this file with M8's and delete this file.

if (!function_exists('e')) {
    function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }
}
if (!function_exists('csrf_check')) {
    function csrf_check(): bool {
        return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    }
}
