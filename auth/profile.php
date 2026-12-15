<?php
// auth/profile.php — My Profile: edit personal details + change password (any logged-in user).
// Two separate forms on one page, told apart by a hidden "action" field.
require_once __DIR__ . '/_bootstrap.php';
requireLogin();

$userId = (int)currentUser()['user_id'];

/** Load the latest account (and shop, for sellers) from the database. */
function load_account(PDO $pdo, int $userId): array
{
    $st = $pdo->prepare(
        'SELECT u.full_name, u.user_email, u.user_phone, u.user_address, u.address_postcode,
                u.address_city, u.address_state, u.user_role, u.account_created, u.password_hash,
                s.shop_name, s.verification_status
           FROM users u
           LEFT JOIN seller_profiles s ON s.user_id = u.user_id
          WHERE u.user_id = ?'
    );
    $st->execute([$userId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: [];
}

$acc = load_account($pdo, $userId);

// Form values shown in "Personal details" (DB column -> form field name)
$old = [
    'name'     => $acc['full_name'],
    'phone'    => $acc['user_phone'],
    'address'  => $acc['user_address'],
    'postcode' => $acc['address_postcode'],
    'city'     => $acc['address_city'],
    'state'    => $acc['address_state'] ?: 'Sarawak',
];
$detailErrors = [];
$pwErrors = [];
$notice = $_GET['saved'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (!csrf_check()) {
        if ($action === 'password') {
            $pwErrors['form'] = 'Your session expired. Please try again.';
        } else {
            $detailErrors['form'] = 'Your session expired. Please try again.';
        }

    } elseif ($action === 'details') {
        [$data, $detailErrors] = validate_profile_fields($_POST);   // same rules as registration
        $old = $data;
        if (!$detailErrors) {
            $pdo->prepare(
                'UPDATE users
                    SET full_name = ?, user_phone = ?, user_address = ?,
                        address_postcode = ?, address_city = ?, address_state = ?
                  WHERE user_id = ?'
            )->execute([
                $data['name'], $data['phone'], $data['address'],
                $data['postcode'], $data['city'], $data['state'], $userId,
            ]);
            $_SESSION['user']['full_name'] = $data['name'];
            header('Location: profile.php?saved=details');    // "Post/Redirect/Get": refresh won't resubmit
            exit;
        }

    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $acc['password_hash'])) {
            $pwErrors['current_password'] = 'Your current password is incorrect.';
        } elseif ($err = password_error($new, $confirm)) {
            $pwErrors[str_contains($err, 'match') ? 'confirm_password' : 'new_password'] = $err;
        } elseif (password_verify($new, $acc['password_hash'])) {
            $pwErrors['new_password'] = 'New password must be different from your current password.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);
            header('Location: profile.php?saved=password');
            exit;
        }
    }
}

$roleLabel = ['buyer' => 'Buyer', 'seller' => 'Seller', 'admin' => 'Admin'][$acc['user_role']] ?? $acc['user_role'];
$pageTitle = 'My profile';
require __DIR__ . '/_layout_top.php';
?>
<!-- Picture background behind the card (see auth.css) -->
<div class="auth-bg">
<main class="auth-page auth-profile container py-4 py-md-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h1 class="text-brand mb-1">My profile</h1>
      <p class="text-muted mb-0">
        <span class="badge role-badge"><?= e($roleLabel) ?></span>
        Member since <?= e(date('j M Y', strtotime($acc['account_created']))) ?>
      </p>
    </div>
    <a class="btn btn-outline-primary" href="<?= e(app_url('orders/index.php')) ?>">My orders →</a>
  </div>

  <?php if ($notice === 'details'): ?>
    <div class="alert alert-success">Your details have been updated.</div>
  <?php elseif ($notice === 'password'): ?>
    <div class="alert alert-success">Your password has been changed.</div>
  <?php endif; ?>

  <div class="row g-4 align-items-start">
    <!-- Personal details -->
    <div class="col-12 col-lg-7">
      <div class="card shadow-sm">
        <div class="card-body p-3 p-sm-4">
          <h2 class="h5 text-brand mb-3">Personal details</h2>
          <?php if (isset($detailErrors['form'])): ?>
            <div class="alert alert-danger"><?= e($detailErrors['form']) ?></div>
          <?php elseif ($detailErrors): ?>
            <div class="alert alert-danger">Please fix the highlighted fields.</div>
          <?php endif; ?>

          <form method="post" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="details">
            <?php $errors = $detailErrors; ?>
            <div class="row g-3">
              <?php [$c, $m] = field_err($errors, 'name'); ?>
              <div class="col-12">
                <label class="form-label" for="name">Full name</label>
                <input class="form-control<?= $c ?>" id="name" name="name" required minlength="3" maxlength="100"
                       autocomplete="name" value="<?= e($old['name'] ?? '') ?>"><?= $m ?>
              </div>
              <div class="col-12 col-md-6">
                <label class="form-label" for="email">Email</label>
                <input class="form-control" id="email" value="<?= e($acc['user_email']) ?>" readonly disabled>
                <div class="form-text">Email can't be changed.</div>
              </div>
              <?php [$c, $m] = field_err($errors, 'phone'); ?>
              <div class="col-12 col-md-6">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control<?= $c ?>" type="tel" id="phone" name="phone" required autocomplete="tel"
                       inputmode="tel" placeholder="e.g. 012-345 6789" value="<?= e($old['phone'] ?? '') ?>"><?= $m ?>
                <?php if (!$c): ?><div class="form-text">Malaysian mobile number.</div><?php endif; ?>
              </div>
              <?php [$c, $m] = field_err($errors, 'address'); ?>
              <div class="col-12">
                <label class="form-label" for="address"><?= $acc['user_role'] === 'seller' ? 'Pickup / delivery address' : 'Delivery address' ?></label>
                <textarea class="form-control<?= $c ?>" id="address" name="address" rows="2" required minlength="10" maxlength="200"
                          autocomplete="street-address"><?= e($old['address'] ?? '') ?></textarea><?= $m ?>
              </div>
              <?php [$c, $m] = field_err($errors, 'postcode'); ?>
              <div class="col-5 col-md-3">
                <label class="form-label" for="postcode">Postcode</label>
                <input class="form-control<?= $c ?>" id="postcode" name="postcode" required inputmode="numeric"
                       maxlength="5" autocomplete="postal-code" value="<?= e($old['postcode'] ?? '') ?>"><?= $m ?>
              </div>
              <?php [$c, $m] = field_err($errors, 'city'); ?>
              <div class="col-7 col-md-4">
                <label class="form-label" for="city">City</label>
                <input class="form-control<?= $c ?>" id="city" name="city" required maxlength="60"
                       autocomplete="address-level2" value="<?= e($old['city'] ?? '') ?>"><?= $m ?>
              </div>
              <?php [$c, $m] = field_err($errors, 'state'); ?>
              <div class="col-12 col-md-5">
                <label class="form-label" for="state">State</label>
                <select class="form-select<?= $c ?>" id="state" name="state" required autocomplete="address-level1">
                  <option value="">-- Choose --</option>
                  <?php foreach (MY_STATES as $s): ?>
                    <option <?= ($old['state'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                  <?php endforeach; ?>
                </select><?= $m ?>
              </div>
            </div>
            <button class="btn btn-primary mt-4 px-4">Save changes</button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-5 d-grid gap-4">
      <!-- Change password -->
      <div class="card shadow-sm">
        <div class="card-body p-3 p-sm-4">
          <h2 class="h5 text-brand mb-3">Change password</h2>
          <?php if (isset($pwErrors['form'])): ?>
            <div class="alert alert-danger"><?= e($pwErrors['form']) ?></div>
          <?php endif; ?>
          <form method="post" novalidate>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="password">
            <?php $errors = $pwErrors; ?>
            <?php [$c, $m] = field_err($errors, 'current_password'); ?>
            <div class="mb-3">
              <label class="form-label" for="current_password">Current password</label>
              <input class="form-control<?= $c ?>" type="password" id="current_password" name="current_password"
                     required autocomplete="current-password"><?= $m ?>
            </div>
            <?php [$c, $m] = field_err($errors, 'new_password'); ?>
            <div class="mb-3">
              <label class="form-label" for="new_password">New password</label>
              <input class="form-control<?= $c ?>" type="password" id="new_password" name="new_password"
                     required minlength="10" maxlength="64" autocomplete="new-password"><?= $m ?>
              <?php if (!$c): ?>
                <div class="form-text">10–64 characters with an uppercase letter, a lowercase letter, a number and a symbol.</div>
              <?php endif; ?>
            </div>
            <?php [$c, $m] = field_err($errors, 'confirm_password'); ?>
            <div class="mb-4">
              <label class="form-label" for="confirm_password">Confirm new password</label>
              <input class="form-control<?= $c ?>" type="password" id="confirm_password" name="confirm_password"
                     required autocomplete="new-password"><?= $m ?>
            </div>
            <button class="btn btn-primary w-100">Update password</button>
          </form>
        </div>
      </div>

      <!-- Shop / become a seller -->
      <?php if ($acc['user_role'] === 'seller'): ?>
        <div class="card shadow-sm">
          <div class="card-body p-3 p-sm-4">
            <h2 class="h5 text-brand mb-2">My shop</h2>
            <p class="mb-0 fw-semibold"><?= e($acc['shop_name'] ?? '—') ?></p>
            <p class="small text-muted mb-2"><?= e($acc['address_city'] ?? '') ?></p>
            <?php $vs = $acc['verification_status'] ?? ''; ?>
            <span class="badge <?= ['approved' => 'text-bg-success', 'pending' => 'text-bg-warning', 'rejected' => 'text-bg-danger'][$vs] ?? 'text-bg-secondary' ?>">
              <?= e(['approved' => 'Approved', 'pending' => 'Pending review', 'rejected' => 'Not approved'][$vs] ?? 'Unknown') ?>
            </span>
            <div class="mt-3">
              <a class="btn btn-outline-primary w-100" href="<?= e($vs === 'approved' ? app_url('seller/index.php') : 'seller_status.php') ?>">
                <?= $vs === 'approved' ? 'Go to Seller Centre' : 'View application' ?>
              </a>
            </div>
          </div>
        </div>
      <?php elseif ($acc['user_role'] === 'buyer'): ?>
        <div class="card shadow-sm become-card">
          <div class="card-body p-3 p-sm-4">
            <h2 class="h5 text-brand mb-2">Sell on Sarawakian Roots</h2>
            <p class="small text-muted mb-3">Make or grow something local? Open a shop with this account.</p>
            <a class="btn btn-outline-primary w-100" href="become-seller.php">Become a seller</a>
          </div>
        </div>
      <?php endif; ?>

      <form method="post" action="logout.php">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-link text-danger w-100">Log out</button>
      </form>
    </div>
  </div>
</main>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
