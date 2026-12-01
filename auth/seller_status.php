<?php
// auth/seller_status.php — what a seller sees while their shop is pending or rejected.
// Approved sellers are sent straight to the seller dashboard.
require_once __DIR__ . '/_bootstrap.php';
require_role('seller');

$st = $pdo->prepare('SELECT seller_id, shop_name, verification_status FROM seller_profiles WHERE user_id = ?');
$st->execute([current_user()['user_id']]);
$shop = $st->fetch(PDO::FETCH_ASSOC);

if ($shop) {
    $_SESSION['user']['seller_id'] = (int)$shop['seller_id'];
    $_SESSION['user']['seller_status'] = $shop['verification_status'];
    if ($shop['verification_status'] === 'approved') {
        header('Location: ' . app_url('seller/dashboard.php'));
        exit;
    }
}

$status = $shop['verification_status'] ?? 'missing';
$pageTitle = 'Shop application';
require __DIR__ . '/_layout_top.php';
?>
<main class="auth-page container py-5" style="max-width: 560px">
  <div class="card shadow-sm">
    <div class="card-body p-4 p-md-5 text-center">
      <img src="<?= e(auth_url('assets/logo.png')) ?>" alt="Sarawakian Roots" class="auth-logo">
      <h1 class="h4 text-brand mb-3"><?= e($shop['shop_name'] ?? 'Your shop') ?></h1>

      <?php if ($status === 'pending'): ?>
        <span class="badge text-bg-warning mb-3">Pending review</span>
        <p>Thanks, <?= e(current_user()['full_name']) ?>! Our admin is reviewing your shop application.
           You'll be able to add products as soon as it is approved.</p>
      <?php elseif ($status === 'rejected'): ?>
        <span class="badge text-bg-danger mb-3">Not approved</span>
        <p>Sorry, your shop application was not approved. Please contact support for more details.</p>
      <?php else: ?>
        <span class="badge text-bg-secondary mb-3">No application found</span>
        <p>We couldn't find a shop for this account. Please contact support.</p>
      <?php endif; ?>

      <div class="d-flex gap-2 justify-content-center mt-4">
        <a class="btn btn-outline-primary" href="seller_status.php">Refresh status</a>
        <form method="post" action="logout.php">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-primary">Log out</button>
        </form>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
