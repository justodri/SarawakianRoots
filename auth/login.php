<?php
// auth/login.php
// One login page for everyone. After logging in:
//   - if they were sent here from a page (e.g. cart, seller page, admin page),
//     they go back to that page (for any role; that page still checks their role)
//   - otherwise their role decides:
//       admin  -> admin/index.php
//       seller -> Seller Centre if approved, otherwise the status page
//       buyer  -> the home page
require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../includes/guest_cart.php';   // guest cart (M3)

// Lock the login for 5 minutes after 5 wrong passwords
const MAX_ATTEMPTS = 5;
const LOCK_SECONDS = 300;

// Already logged in? Don't show the form, just send them to their page
if ($u = current_user()) {
    header('Location: ' . home_for($u));
    exit;
}

$errors   = [];
$email    = '';
// Page to go back to after login (only pages on our own site are allowed)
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
        // Find the user by email, and also get their shop info if they're a seller
        // (buyers and admins don't have a shop, so those columns will be empty)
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
            // Don't say which one was wrong, so nobody can guess which emails exist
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
            // Login OK: clear the failed attempts
            unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
            // New session id after login, so an old stolen session id is useless
            session_regenerate_id(true);

            // If PHP's password hashing got stronger, re-save the password with the new method
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
            }

            // Save who is logged in, so currentUser() can read it on other pages
            $_SESSION['user'] = [
                'user_id'       => (int)$user['user_id'],
                'full_name'     => $user['full_name'],
                'user_role'     => $user['user_role'],
                'seller_id'     => $user['seller_id'] !== null ? (int)$user['seller_id'] : null,
                'shop_name'     => $user['shop_name'],
                'seller_status' => $user['verification_status'],
            ];

            // Merge any guest cart items into this user's database cart
            $merged = mergeGuestCartIntoUser((int)$user['user_id']);
            if ($merged > 0) {
                $_SESSION['cart_merged'] = $merged;
            }

            // Back to the page they came from (any role), otherwise their own home page
            $dest = $redirect ?: home_for($_SESSION['user']);
            header('Location: ' . $dest);
            exit;
        }
    }
}

// Green messages shown after registering
$notices = [
    'buyer'  => 'Account created! Please log in.',
    'seller' => 'Seller account created! Log in to check your shop application status.',
];
$pageTitle = 'Log in';
require __DIR__ . '/_layout_top.php';
?>
<!-- Background picture behind the login card (changes for phone, tablet and PC, see auth.css) -->
<div class="login-bg">
<main class="auth-page auth-narrow container py-4 py-md-5">
  <div class="card shadow-sm">
    <div class="card-body p-3 p-sm-4 p-lg-5">
      <img src="<?= e(auth_url('assets/logo.png')) ?>" alt="Sarawakian Roots" class="auth-logo">
      <h1 class="h3 mb-1 text-center text-brand">Welcome back</h1>
      <p class="text-center text-muted mb-4">Log in as a buyer, seller or admin.</p>

      <?php if (isset($notices[$_GET['registered'] ?? ''])): ?>
        <div class="alert alert-success"><?= e($notices[$_GET['registered']]) ?></div>
      <?php elseif (isset($_GET['logged_out'])): ?>
        <div class="alert alert-success">You have been logged out.</div>
      <?php elseif (isset($_GET['suspended'])): ?>
        <div class="alert alert-danger">Your account is suspended. Please contact support.</div>
      <?php elseif (!empty($_SESSION['timed_out'])): ?>
        <?php unset($_SESSION['timed_out']); ?>
        <div class="alert alert-warning">You were logged out after 30 minutes of inactivity. Please log in again.</div>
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
          <input class="form-control input-icon icon-mail" type="email" id="email" name="email" required autocomplete="email"
                 value="<?= e($email) ?>" autofocus>
        </div>
        <div class="mb-4">
          <label class="form-label" for="password">Password</label>
          <input class="form-control input-icon icon-lock" type="password" id="password" name="password" required
                 autocomplete="current-password">
        </div>
        <button class="btn btn-primary btn-lg w-100">Log in</button>
      </form>

      <hr class="my-4">
      <p class="text-center mb-2 text-muted">New to Sarawakian Roots?</p>
      <div class="d-grid gap-2 d-sm-flex">
        <a class="btn btn-outline-primary flex-sm-fill" href="register.php">Register as buyer</a>
        <a class="btn btn-outline-primary flex-sm-fill" href="register_seller.php">Register as seller</a>
      </div>
    </div>
  </div>
</main>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>