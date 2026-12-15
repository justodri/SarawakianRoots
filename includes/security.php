<?php

require_once __DIR__ . '/session.php';

// Escape HTML output to prevent XSS
function escapeOutput($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Generate CSRF token
function generateCSRFToken() {
    startSecureSession();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Validate CSRF token
function validateCSRFToken($token) {
    startSecureSession();


    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Compatibility functions for Member 2 authentication

function csrf_token(): string {
    return generateCSRFToken();
}

function csrf_check(): bool {
    return validateCSRFToken($_POST['csrf'] ?? null);
}

function e($value): string {
    return escapeOutput($value);
}

