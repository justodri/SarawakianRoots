<?php
// auth/seller_status.php
// Shows a seller whether their shop is pending or rejected.
// Approved sellers skip this page and go to the Seller Centre (seller/index.php).
require_once __DIR__ . '/_bootstrap.php';
require_role('seller');

$st = $pdo->prepare('SELECT seller_id, shop_name, verification_status FROM seller_profiles WHERE user_id = ?');
$st->execute([current_user()['user_id']]);
$shop = $st->fetch(PDO::FETCH_ASSOC);

if ($shop) {
    $_SESSION['user']['seller_id'] = (int)$shop['seller_id'];
    $_SESSION['user']['seller_status'] = $shop['verification_status'];
    if ($shop['verification_status'] === 'approved') {
        header('Location: ' . app_url('seller/index.php'));
        exit;
    }
}

$status = $shop['verification_status'] ?? 'missing';
$pageTitle = 'Shop application';
require __DIR__ . '/_layout_top.php';
?>
<!-- Picture background behind the card (see auth.css) -->
<div class="auth-bg">
<main class="auth-page auth-medium container py-4 py-md-5">
  <div class="card shadow-sm">
    <div class="card-body p-3 p-sm-4 p-lg-5 text-center">
      <img src="<?= e(auth_url('assets/logo.png')) ?>" alt="Sarawakian Roots" class="auth-logo">
      <h1 class="h4 text-brand mb-3"><?= e($shop['shop_name'] ?? 'Your shop') ?></h1>

      <?php if (isset($_GET['applied']) && $status === 'pending'): ?>
        <div class="alert alert-success text-start">Application submitted! We'll review your shop soon.</div>
      <?php endif; ?>

      <?php if ($status === 'pending'): ?>
        <span class="badge text-bg-warning mb-3">Pending review</span>
        <p>Thanks, <?= e(current_user()['full_name']) ?>! Our admin is reviewing your shop application.
           You'll be able to add products as soon as it is approved.</p>
      <?php elseif ($status === 'rejected'): ?>
        <span class="badge text-bg-danger mb-3">Not approved</span>
        <p>Sorry, your shop application was not approved. You can update your shop details and apply again.</p>
        <a class="btn btn-primary mt-2" href="become-seller.php">Re-apply</a>
      <?php else: ?>
        <span class="badge text-bg-secondary mb-3">No application found</span>
        <p>We couldn't find a shop for this account. Please contact support.</p>
      <?php endif; ?>

      <div class="d-grid gap-2 d-sm-flex justify-content-sm-center mt-4">
        <a class="btn btn-outline-primary" href="seller_status.php">Refresh status</a>
        <a class="btn btn-outline-primary" href="<?= e(app_url('index.php')) ?>">Continue shopping</a>
        <form method="post" action="logout.php">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-primary">Log out</button>
        </form>
      </div>
    </div>
  </div>
</main>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
