<?php
// auth/register_seller.php — SELLER registration.
// Creates a users row (user_role = 'seller') AND a seller_profiles row (verification_status = 'pending')
// in ONE transaction, so we never end up with a seller account that has no shop.
require_once __DIR__ . '/_bootstrap.php';

if ($u = current_user()) {
    header('Location: ' . home_for($u));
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

                // verification_status defaults to 'pending'; shop_verified to 0; verification_fee to DB default.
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
<main class="auth-page container py-5" style="max-width: 640px">
  <div class="card shadow-sm">
    <div class="card-body p-4 p-md-5">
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
        <?php $addressLabel = 'Pickup / business address'; require __DIR__ . '/_account_fields.php'; ?>

        <h2 class="h6 text-uppercase text-muted mt-4 mb-3">2. Your shop</h2>

        <?php [$c, $m] = field_err($errors, 'shop_name'); ?>
        <div class="mb-3">
          <label class="form-label" for="shop_name">Shop name</label>
          <input class="form-control<?= $c ?>" id="shop_name" name="shop_name" required minlength="3" maxlength="100"
                 placeholder="e.g. Kek Lapis Mak Nab" value="<?= e($old['shop_name'] ?? '') ?>"><?= $m ?>
        </div>

        <?php [$c, $m] = field_err($errors, 'shop_description'); ?>
        <div class="mb-3">
          <label class="form-label" for="shop_description">Shop description</label>
          <textarea class="form-control<?= $c ?>" id="shop_description" name="shop_description" rows="3" required
                    minlength="20" maxlength="1000"
                    placeholder="What do you sell? Where in Sarawak is it made?"><?= e($old['shop_description'] ?? '') ?></textarea><?= $m ?>
        </div>

        <div class="alert alert-light border small">
          New shops are reviewed by our admin before you can list products. You can log in straight away
          and check your application status.
        </div>

        <?php [$c, $m] = field_err($errors, 'agree_terms'); ?>
        <div class="form-check mb-3">
          <input class="form-check-input<?= $c ?>" type="checkbox" id="agree_terms" name="agree_terms" value="1"
                 <?= !empty($old['agree_terms']) ? 'checked' : '' ?>>
          <label class="form-check-label" for="agree_terms">
            I confirm my products are genuine Sarawak products and I agree to the seller terms.
          </label><?= $m ?>
        </div>

        <button class="btn btn-primary w-100">Submit seller application</button>
      </form>

      <p class="text-center mt-3 mb-0">Already have an account? <a href="login.php">Log in</a></p>
    </div>
  </div>
</main>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
