<?php
// includes/auth.php
// Login and role checks (M2). Include this at the top of any page that needs it.
//
// How to use it in your page (example: seller/index.php):
//   require_once __DIR__ . '/../includes/db.php';    // requireSeller() needs the database
//   require_once __DIR__ . '/../includes/auth.php';
//
// Pick the check that fits your page:
//   requireLogin()   any logged-in user, e.g. cart, checkout, my orders
//   requireSeller()  only sellers whose shop has been approved by admin
//   requireAdmin()   only admins
//
// Getting the user's info:
//   currentUser() gives null if nobody is logged in. Otherwise it returns
//   user_id, full_name, user_role, seller_id, shop_name and seller_status.
//   isLoggedIn(), isSeller() and isAdmin() just return true or false.
//
// If the check fails:
//   not logged in      -> goes to the login page, then back here after logging in
//   wrong role         -> 403 error page
//   seller not approved yet -> goes to auth/seller_status.php

// Notes for each member:
//   M3 (header)   - use isLoggedIn() to show "Hi, name" + Log out instead of "Sign in".
//                   Buyers can get a "Become a seller" link: auth/become-seller.php
//                   Profile page: auth/profile.php
//   M4 (cart)     - use requireLogin(), NOT a buyer-only check, because sellers can buy too.
//                   Get the cart owner with currentUser()['user_id'].
//   M5 (checkout) - same as cart: requireLogin() and currentUser()['user_id'].
//   M6 (seller)   - put requireSeller() at the top of every page in seller/.
//                   Use currentUser()['seller_id'] when saving products (products.seller_id).
//   M7 (admin)    - put requireAdmin() at the top of every page in admin/.
//                   When approving a seller, update BOTH verification_status = 'approved'
//                   AND shop_verified = 1 in seller_profiles.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** URL path of the project root, e.g. "/SarawakianRoots" on XAMPP or "" on InfinityFree. */
function app_base(): string
{
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $dir  = realpath(dirname(__DIR__)) ?: dirname(__DIR__);   // project root = folder above includes/
    if ($root !== '' && str_starts_with($dir, $root)) {
        return rtrim(str_replace('\\', '/', substr($dir, strlen($root))), '/');
    }
    return '';
}

/** URL of a page relative to the project root, e.g. app_url('seller/index.php'). */
function app_url(string $path = ''): string
{
    return app_base() . '/' . ltrim($path, '/');
}

/** URL of a page inside auth/, e.g. auth_url('login.php'). */
function auth_url(string $page): string
{
    return app_url('auth/' . ltrim($page, '/'));
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isSeller(): bool
{
    return (currentUser()['user_role'] ?? '') === 'seller';
}

function isAdmin(): bool
{
    return (currentUser()['user_role'] ?? '') === 'admin';
}

/** Where each role lands after login. */
function homeFor(array $user): string
{
    switch ($user['user_role']) {
        case 'admin':
            return app_url('admin/index.php');
        case 'seller':
            return ($user['seller_status'] ?? '') === 'approved'
                ? app_url('seller/index.php')
                : auth_url('seller_status.php');
        default:
            return app_url('index.php');
    }
}

/** Stop the page with a 403. */
function denyAccess(): void
{
    http_response_code(403);
    exit('403 – You do not have permission to view this page.');
}

/** Any logged-in user. */
function requireLogin(): void
{
    if (!currentUser()) {
        header('Location: ' . auth_url('login.php') . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }
}

/** Admins only. */
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        denyAccess();
    }
}

/**
 * Approved sellers only. Re-checks the database, so an admin's approval
 * (or suspension of the shop) takes effect without logging in again.
 */
function requireSeller(): void
{
    global $pdo;
    requireLogin();
    if (!isSeller()) {
        denyAccess();
    }
    if ($pdo instanceof PDO) {
        $st = $pdo->prepare('SELECT seller_id, shop_name, verification_status FROM seller_profiles WHERE user_id = ?');
        $st->execute([currentUser()['user_id']]);
        if ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $_SESSION['user']['seller_id']     = (int)$row['seller_id'];
            $_SESSION['user']['shop_name']     = $row['shop_name'];
            $_SESSION['user']['seller_status'] = $row['verification_status'];
        }
    }
    if ((currentUser()['seller_status'] ?? '') !== 'approved') {
        header('Location: ' . auth_url('seller_status.php'));
        exit;
    }
}

// ---------------------------------------------------------------------------
// Older snake_case names, kept so nothing that already uses them breaks.
// ---------------------------------------------------------------------------
function current_user(): ?array            { return currentUser(); }
function home_for(array $user): string     { return homeFor($user); }
function require_login(): void             { requireLogin(); }
function require_approved_seller(): void   { requireSeller(); }

/** require_role('admin'), require_role('buyer','seller'), ... */
function require_role(string ...$roles): void
{
    requireLogin();
    if (!in_array(currentUser()['user_role'], $roles, true)) {
        denyAccess();
    }
}
