<?php
// auth/become-seller.php — "Become a seller": a logged-in BUYER turns their account into a seller account.
//
// Flow:
//   buyer submits shop details
//   -> seller_profiles row (verification_status = 'pending')   [re-apply: row is updated back to 'pending']
//   -> users.user_role = 'seller'
//   -> seller_status.php shows "Pending review" until M6 approves (verification_status = 'approved')
//
// Sellers can still buy (cart/checkout should use requireLogin(), not a buyer-only check).
require_once __DIR__ . '/_bootstrap.php';
requireLogin();

$u = current_user();
if ($u['user_role'] === 'admin') {
    header('Location: ' . home_for($u));     // admins don't open shops
    exit;
}

// Already applied? (pending/approved -> status page; rejected -> may re-apply here)
$st = $pdo->prepare('SELECT seller_id, shop_name, description, verification_status FROM seller_profiles WHERE user_id = ?');
$st->execute([$u['user_id']]);
$shop = $st->fetch(PDO::FETCH_ASSOC) ?: null;
if ($shop && $shop['verification_status'] !== 'rejected') {
    header('Location: seller_status.php');
    exit;
}

// The seller's pickup details come from their account
$st = $pdo->prepare('SELECT full_name, user_email, user_phone, user_address, address_postcode, address_city, address_state
                       FROM users WHERE user_id = ?');
$st->execute([$u['user_id']]);
$acc = $st->fetch(PDO::FETCH_ASSOC);

$errors = [];
// Re-apply: show their old shop details. Town = their account city (they can change it here).
$old = ['shop_town' => $acc['address_city'] ?? ''];
if ($shop) {
    $old += ['shop_name' => $shop['shop_name'], 'shop_description' => $shop['description']];
}
$askTown = true;   // show the Town field in _shop_fields.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } else {
        [$data, $errors] = validate_seller_fields($_POST, $pdo, (int)$u['user_id'], true);
        $old = $data + ['agree_terms' => !empty($_POST['agree_terms'])];

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                if ($shop) {   // re-apply after rejection
                    $pdo->prepare("UPDATE seller_profiles
                                      SET shop_name = ?, description = ?, verification_status = 'pending', shop_verified = 0
                                    WHERE user_id = ?")
                        ->execute([$data['shop_name'], $data['shop_description'], $u['user_id']]);
                    $sellerId = (int)$shop['seller_id'];
                } else {       // first application
                    $pdo->prepare("INSERT INTO seller_profiles (user_id, shop_name, description, verification_status)
                                   VALUES (?, ?, ?, 'pending')")
                        ->execute([$u['user_id'], $data['shop_name'], $data['shop_description']]);
                    $sellerId = (int)$pdo->lastInsertId();
                }

                $pdo->prepare("UPDATE users SET user_role = 'seller' WHERE user_id = ? AND user_role = 'buyer'")
                    ->execute([$u['user_id']]);
                // The shop's town is kept as the account's city (no extra database column needed)
                $pdo->prepare('UPDATE users SET address_city = ? WHERE user_id = ?')
                    ->execute([$data['shop_town'], $u['user_id']]);

                $pdo->commit();

                // Role changed -> new session id + refresh what we keep in the session
                session_regenerate_id(true);
                $_SESSION['user']['user_role']     = 'seller';
                $_SESSION['user']['seller_id']     = $sellerId;
                $_SESSION['user']['shop_name']     = $data['shop_name'];
                $_SESSION['user']['seller_status'] = 'pending';

                header('Location: seller_status.php?applied=1');
                exit;
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors['form'] = 'Something went wrong. Please try again.';
            }
        }
    }
}

$pageTitle = 'Become a seller';
require __DIR__ . '/_layout_top.php';
?>
<!-- Picture background behind the card (see auth.css) -->
<div class="auth-bg">
<main class="auth-page auth-wide container py-4 py-md-5">
  <div class="card shadow-sm">
    <div class="card-body p-3 p-sm-4 p-lg-5">
      <img src="<?= e(auth_url('assets/logo.png')) ?>" alt="Sarawakian Roots" class="auth-logo">
      <h1 class="h3 mb-1 text-center text-brand">Become a seller</h1>
      <p class="text-center text-muted mb-4">
        Hi, <?= e($acc['full_name']) ?>! Open your shop using your existing account.
      </p>

      <?php if ($shop): ?>
        <div class="alert alert-warning">
          Your previous application was not approved. Update your shop details and submit again.
        </div>
      <?php endif; ?>

      <ol class="seller-steps list-unstyled d-grid gap-2 gap-md-3 mb-4">
        <li><span>1</span> Tell us about your shop</li>
        <li><span>2</span> Our admin reviews it</li>
        <li><span>3</span> Start listing your products</li>
      </ol>

      <?php if (isset($errors['form'])): ?>
        <div class="alert alert-danger"><?= e($errors['form']) ?></div>
      <?php elseif ($errors): ?>
        <div class="alert alert-danger">Please fix the highlighted fields.</div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <h2 class="h6 text-uppercase text-muted mb-3">1. Your details</h2>
        <div class="account-summary border rounded p-3 mb-2">
          <div class="row g-2 small">
            <div class="col-sm-6"><span class="text-muted d-block">Name</span><?= e($acc['full_name']) ?></div>
            <div class="col-sm-6"><span class="text-muted d-block">Email</span><?= e($acc['user_email']) ?></div>
            <div class="col-sm-6"><span class="text-muted d-block">Phone</span><?= e($acc['user_phone'] ?? '—') ?></div>
            <div class="col-sm-6"><span class="text-muted d-block">Pickup address</span>
              <?= e(trim(($acc['user_address'] ?? '') . ', ' . ($acc['address_postcode'] ?? '') . ' '
                  . ($acc['address_city'] ?? '') . ', ' . ($acc['address_state'] ?? ''), ' ,')) ?: '—' ?>
            </div>
          </div>
        </div>
        <p class="form-text mt-0 mb-4">These come from your account. Couriers will collect orders from this address.</p>

        <h2 class="h6 text-uppercase text-muted mb-3">2. Your shop</h2>
        <?php require __DIR__ . '/_shop_fields.php'; ?>

        <button class="btn btn-primary btn-lg w-100">Submit seller application</button>
      </form>

      <p class="text-center mt-3 mb-0"><a href="<?= e(app_url('index.php')) ?>">Not now, keep shopping</a></p>
    </div>
  </div>
</main>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
