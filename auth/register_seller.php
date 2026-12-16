<?php
// auth/register_seller.php
// Sign-up page for NEW sellers (for those people without an account yet).
// Saves the account and the shop together, so a seller can't end up without a shop.
require_once __DIR__ . '/_bootstrap.php';

if ($u = current_user()) {
    // Logged-in buyers use Become a seller instead, so they don't make a second account.
    header('Location: ' . ($u['user_role'] === 'buyer' ? 'become-seller.php' : home_for($u)));
    exit;
}

$old = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } else {
        [$acc, $accErrors]   = validate_registration($_POST, $pdo);
        [$shop, $shopErrors] = validate_seller_fields($_POST, $pdo);
        $old    = $acc + $shop + ['agree_terms' => !empty($_POST['agree_terms'])];
        $errors = $accErrors + $shopErrors;

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                $st = $pdo->prepare(
                    "INSERT INTO users (full_name, user_email, user_phone, user_address,
                                        address_postcode, address_city, address_state,
                                        password_hash, user_role, user_status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'seller', 'active')"
                );
                $st->execute([
                    $acc['name'], $acc['email'], $acc['phone'], $acc['address'],
                    $acc['postcode'], $acc['city'], $acc['state'],
                    password_hash($acc['password'], PASSWORD_DEFAULT),
                ]);
                $userId = (int)$pdo->lastInsertId();

                // New shops start as 'pending' until an admin approves them.
                $st = $pdo->prepare(
                    "INSERT INTO seller_profiles (user_id, shop_name, description, verification_status)
                     VALUES (?, ?, ?, 'pending')"
                );
                $st->execute([$userId, $shop['shop_name'], $shop['shop_description']]);

                $pdo->commit();
                header('Location: login.php?registered=seller');
                exit;
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($ex->getCode() === '23000') {
                    $errors['email'] = 'This email is already registered.';
                } else {
                    $errors['form'] = 'Something went wrong. Please try again.';
                }
            }
        }
    }
    unset($old['password']);
}

$pageTitle = 'Register as Seller';
$activeTab = 'seller';
require __DIR__ . '/_layout_top.php';
?>
<!-- Picture background behind the card (see auth.css) -->
<div class="auth-bg">
<main class="auth-page auth-wide container py-4 py-md-5">
  <div class="card shadow-sm">
    <div class="card-body p-3 p-sm-4 p-lg-5">
      <img src="<?= e(auth_url('assets/logo.png')) ?>" alt="Sarawakian Roots" class="auth-logo">
      <h1 class="h3 mb-1 text-center text-brand">Open your shop</h1>
      <p class="text-center text-muted mb-4">Sell your Sarawak products to customers across Malaysia.</p>
      <?php require __DIR__ . '/_register_tabs.php'; ?>

      <?php if (isset($errors['form'])): ?>
        <div class="alert alert-danger"><?= e($errors['form']) ?></div>
      <?php elseif ($errors): ?>
        <div class="alert alert-danger">Please fix the highlighted fields.</div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <h2 class="h6 text-uppercase text-muted mb-3">1. Your account</h2>
        <?php $addressLabel = 'Pickup / business address'; $cityLabel = 'Town'; require __DIR__ . '/_account_fields.php'; ?>

        <h2 class="h6 text-uppercase text-muted mt-5 mb-3">2. Your shop</h2>

        <?php require __DIR__ . '/_shop_fields.php'; ?>

        <button class="btn btn-primary btn-lg w-100">Submit seller application</button>
      </form>

      <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Log in</a></p>
    </div>
  </div>
</main>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>