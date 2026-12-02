<?php
// auth/_bootstrap.php — loaded at the top of every M2 page.
require_once __DIR__ . '/guard.php';                 // starts the session
require_once __DIR__ . '/../includes/db.php';        // M1: $pdo
require_once __DIR__ . '/../includes/security.php';        // done swap for M8's includes/security.php
require_once __DIR__ . '/validation.php';

/** Bootstrap "is-invalid" class + error message for a field. */
function field_err(array $errors, string $f): array
{
    return isset($errors[$f])
        ? [' is-invalid', '<div class="invalid-feedback">' . e($errors[$f]) . '</div>']
        : ['', ''];
}

/** Only allow redirects to our own site (stops "open redirect" attacks). */
function safe_redirect(?string $to): ?string
{
    if (!$to || $to[0] !== '/' || str_starts_with($to, '//') || str_contains($to, '\\')) {
        return null;
    }
    return $to;
}
