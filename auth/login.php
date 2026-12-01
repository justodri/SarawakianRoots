<?php
// auth/login.php — ONE login page for buyer, seller and admin.
// The system reads user_role from the database and sends each user to the right place:
//   admin  -> admin/index.php
//   seller -> seller/dashboard.php (approved) or auth/seller_status.php (pending / rejected)
//   buyer  -> ?redirect page (e.g. back to cart) or index.php
require_once __DIR__ . '/_bootstrap.php';

const MAX_ATTEMPTS = 5;
const LOCK_SECONDS = 300; // 5 minutes

if ($u = current_user()) {
    header('Location: ' . home_for($u));
    exit;
}

$errors   = [];
$email    = '';
$redirect = safe_redirect($_POST['redirect'] ?? $_GET['redirect'] ?? null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lockedUntil = $_SESSION['login_lock_until'] ?? 0;
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!csrf_check()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } elseif (time() < $lockedUntil) {
        $mins = (int)ceil(($lockedUntil - time()) / 60);
        $errors['form'] = "Too many failed attempts. Try again in $mins minute(s).";
    } elseif ($email === '' || $password === '') {
        $errors['form'] = 'Please enter your email and password.';
    } else {
        // LEFT JOIN: buyers/admins have no seller_profiles row, sellers do.
        $st = $pdo->prepare(
            'SELECT u.user_id, u.full_name, u.password_hash, u.user_role, u.user_status,
                    s.seller_id, s.shop_name, s.verification_status
               FROM users u
               LEFT JOIN seller_profiles s ON s.user_id = u.user_id
              WHERE u.user_email = ?'
        );
        $st->execute([$email]);
        $user = $st->fetch(PDO::FETCH_ASSOC);

        if (!$user || $user['user_status'] === 'deleted' || !password_verify($password, $user['password_hash'])) {
            // Same message whether the email or the password is wrong.
            $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
            if ($_SESSION['login_fails'] >= MAX_ATTEMPTS) {
                $_SESSION['login_lock_until'] = time() + LOCK_SECONDS;
                $_SESSION['login_fails'] = 0;
                $errors['form'] = 'Too many failed attempts. Try again in 5 minute(s).';
            } else {
                $errors['form'] = 'Invalid email or password.';
            }
        } elseif ($user['user_status'] === 'suspended') {
            $errors['form'] = 'Your account is suspended. Please contact support.';
        } else {
            // Success
            unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
            session_regenerate_id(true);   // prevent session fixation

            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
            }

            $_SESSION['user'] = [
                'user_id'       => (int)$user['user_id'],
                'full_name'     => $user['full_name'],
                'user_role'     => $user['user_role'],
                'seller_id'     => $user['seller_id'] !== null ? (int)$user['seller_id'] : null,
                'shop_name'     => $user['shop_name'],
                'seller_status' => $user['verification_status'],
            ];

            $dest = ($user['user_role'] === 'buyer' && $redirect) ? $redirect : home_for($_SESSION['user']);
            header('Location: ' . $dest);
            exit;
        }
    }
}

$notices = [
    'buyer'  => 'Account created! Please log in.',
    'seller' => 'Seller account created! Log in to check your shop application status.',
];
$pageTitle = 'Log in';
require __DIR__ . '/_layout_top.php';
?>
<main class="auth-page container py-5" style="max-width: 460px">
  <div class="card shadow-sm">
    <div class="card-body p-4 p-md-5">
      <img src="<?= e(auth_url('assets/logo.png')) ?>" alt="Sarawakian Roots" class="auth-logo">
      <h1 class="h3 mb-1 text-center text-brand">Welcome back</h1>
      <p class="text-center text-muted mb-4">Log in as a buyer, seller or admin.</p>

      <?php if (isset($notices[$_GET['registered'] ?? ''])): ?>
        <div class="alert alert-success"><?= e($notices[$_GET['registered']]) ?></div>
      <?php elseif (isset($_GET['logged_out'])): ?>
        <div class="alert alert-success">You have been logged out.</div>
      <?php endif; ?>

      <?php if (isset($errors['form'])): ?>
        <div class="alert alert-danger"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?php if ($redirect): ?>
          <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
        <?php endif; ?>
        <div class="mb-3">
          <label class="form-label" for="email">Email</label>
          <input class="form-control" type="email" id="email" name="email" required autocomplete="email"
                 value="<?= e($email) ?>" autofocus>
        </div>
        <div class="mb-4">
          <label class="form-label" for="password">Password</label>
          <input class="form-control" type="password" id="password" name="password" required
                 autocomplete="current-password">
        </div>
        <button class="btn btn-primary w-100">Log in</button>
      </form>

      <hr class="my-4">
      <p class="text-center mb-2 text-muted">New to Sarawakian Roots?</p>
      <div class="d-flex gap-2">
        <a class="btn btn-outline-primary w-50" href="register.php">Register as buyer</a>
        <a class="btn btn-outline-primary w-50" href="register_seller.php">Register as seller</a>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
