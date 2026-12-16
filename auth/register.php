<?php
// auth/register.php — BUYER registration. Creates users row with user_role = 'buyer'.
require_once __DIR__ . '/_bootstrap.php';

if ($u = current_user()) {                // already logged in
    header('Location: ' . home_for($u));
    exit;
}

$old = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } else {
        [$old, $errors] = validate_registration($_POST, $pdo);
        if (!$errors) {
            try {
                $st = $pdo->prepare(
                    "INSERT INTO users (full_name, user_email, user_phone, user_address,
                                        address_postcode, address_city, address_state,
                                        password_hash, user_role, user_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'buyer', 'active')"
                );
                $st->execute([
                    $old['name'], $old['email'], $old['phone'], $old['address'],
                    $old['postcode'], $old['city'], $old['state'],
                    password_hash($old['password'], PASSWORD_DEFAULT),
                ]);
                header('Location: login.php?registered=buyer');
                exit;
            } catch (PDOException $ex) {
                // 23000 = duplicate email (someone registered it a moment ago)
                if ($ex->getCode() === '23000') {
                    $errors['email'] = 'This email is already registered.';
                } else {
                    $errors['form'] = 'Something went wrong. Please try again.';
                }
            }
        }
    }
    unset($old['password']);              // never echo passwords back
}

$pageTitle = 'Register as Buyer';
$activeTab = 'buyer';
require __DIR__ . '/_layout_top.php';
?>
<!-- Picture background behind the card (see auth.css) -->
<div class="auth-bg">
<main class="auth-page container py-5" style="max-width: 640px">
  <div class="card shadow-sm">
    <div class="card-body p-4 p-md-5">
      <img src="<?= e(auth_url('assets/logo.png')) ?>" alt="Sarawakian Roots" class="auth-logo">
      <h1 class="h3 mb-1 text-center text-brand">Create your account</h1>
      <p class="text-center text-muted mb-4">Shop authentic local products from across Sarawak.</p>
      <?php require __DIR__ . '/_register_tabs.php'; ?>

      <?php if (isset($errors['form'])): ?>
        <div class="alert alert-danger"><?= e($errors['form']) ?></div>
      <?php elseif ($errors): ?>
        <div class="alert alert-danger">Please fix the highlighted fields.</div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <?php $addressLabel = 'Delivery address'; require __DIR__ . '/_account_fields.php'; ?>
        <button class="btn btn-primary w-100 mt-2">Create buyer account</button>
      </form>

      <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Log in</a></p>
    </div>
  </div>
</main>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
