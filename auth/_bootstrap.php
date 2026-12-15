<?php
// auth/_bootstrap.php
// Loaded at the top of every M2 page (login, register, profile...).
// It brings in everything those pages need.
require_once __DIR__ . '/../includes/auth.php';      // login checks + starts the session (M2)
require_once __DIR__ . '/../includes/db.php';        // database connection (M1)
$pdo = authPdo();                                     // M1's db.php gives it through db()
require_once __DIR__ . '/../includes/security.php';  // e(), csrf_token(), csrf_check() (M8)
require_once __DIR__ . '/validation.php';            // The form rules

// Used by the forms to show errors.
// If a field has an error, it returns the red border class and the message to show under the field.
// If not, it returns empty strings, so nothing extra shows.
function field_err(array $errors, string $f): array
{
    return isset($errors[$f])
        ? [' is-invalid', '<div class="invalid-feedback">' . e($errors[$f]) . '</div>']
        : ['', ''];
}

// Used after login to send the user back to the page they came from.
// Only allows links inside our own site (must start with "/"),
// so nobody can trick the login into sending users to another website.
function safe_redirect(?string $to): ?string
{
    if (!$to || $to[0] !== '/' || str_starts_with($to, '//') || str_contains($to, '\\')) {
        return null;
    }
    return $to;
}