<?php
// auth/guard.php — login/role helpers that every module can use.
//
//   require_once __DIR__ . '/../auth/guard.php';
//   require_login();                 // any logged-in user
//   require_role('admin');           // admin pages (M6, M7)
//   require_role('buyer');           // cart / checkout (M4, M5)
//   require_approved_seller();       // seller pages (add products etc.)
//   $u = current_user();             // ['user_id','full_name','user_role','seller_id','seller_status']

require_once __DIR__ . '/../includes/session.php';

startSecureSession();

/** URL path of the /auth folder, e.g. "/sarawakian-roots/auth". Works on XAMPP and InfinityFree. */
function auth_base(): string
{
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $dir  = realpath(__DIR__) ?: __DIR__;
    if ($root !== '' && str_starts_with($dir, $root)) {
        return rtrim(str_replace('\\', '/', substr($dir, strlen($root))), '/');
    }
    return '/auth';
}

/** URL of a page inside /auth, e.g. auth_url('login.php'). */
function auth_url(string $page): string
{
    return auth_base() . '/' . ltrim($page, '/');
}

/** URL of a page relative to the project root, e.g. app_url('seller/dashboard.php'). */
function app_url(string $path = ''): string
{
    return rtrim(dirname(auth_base()), '/') . '/' . ltrim($path, '/');
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Where each role lands after login. */
function home_for(array $user): string
{
    switch ($user['user_role']) {
        case 'admin':
            return app_url('admin/index.php');
        case 'seller':
            return ($user['seller_status'] ?? '') === 'approved'
                ? app_url('seller/dashboard.php')
                : auth_url('seller_status.php');
        default:
            return app_url('index.php');
    }
}

function require_login(): void
{
   global $pdo;

    if (!current_user()) {
        header('Location: ' . auth_url('login.php')
            . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
        exit;
    }

    require_once __DIR__ . '/../includes/db.php';

    $stmt = $pdo->prepare(
        'SELECT user_role, user_status FROM users WHERE user_id = ?'
    );

    $stmt->execute([current_user()['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['user_status'] !== 'active') {
        $_SESSION = [];
        session_destroy();

        header('Location: ' . auth_url('login.php'));
        exit;
    }

    $_SESSION['user']['user_role'] = $user['user_role'];
 
}

/** Allow only the given roles, e.g. require_role('admin') or require_role('buyer', 'seller'). */
function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(current_user()['user_role'], $roles, true)) {
        http_response_code(403);
        exit('403 – You do not have permission to view this page.');
    }
}

/** Seller pages: must be a seller AND approved by admin. Re-checks the DB so approval takes effect immediately. */
function require_approved_seller(): void
{
   global $pdo;

    require_role('seller');

    require_once __DIR__ . '/../includes/db.php';

    $stmt = $pdo->prepare(
        'SELECT seller_id, verification_status
         FROM seller_profiles
         WHERE user_id = ?'
    );

    $stmt->execute([current_user()['user_id']]);
    $seller = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$seller || $seller['verification_status'] !== 'approved') {
        $_SESSION['user']['seller_id'] =
            $seller ? (int)$seller['seller_id'] : null;

        $_SESSION['user']['seller_status'] =
            $seller['verification_status'] ?? 'pending';

        header('Location: ' . auth_url('seller_status.php'));
        exit;
    }

    $_SESSION['user']['seller_id'] = (int)$seller['seller_id'];
    $_SESSION['user']['seller_status'] = $seller['verification_status'];
}
