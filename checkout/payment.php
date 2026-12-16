<?php
// checkout/payment.php  (M5) – Step 2: dummy payment.
// No order exists yet. "Pay" or "Simulate failed payment" posts to process.php,
// which runs the checkout transaction.

declare(strict_types=1);
require_once __DIR__ . '/_checkout.php';

$user   = requireShopper();
$userId = (int)$user['user_id'];

$checkout = $_SESSION['checkout'] ?? null;
if (!$checkout || empty($checkout['ready']) || $checkout['method'] === 'cod') {
    header('Location: index.php');
    exit;
}

// If the cart changed (stock dropped, product removed), go back to step 1 to show why
$notices = tidyCart($pdo, $userId);
$lines   = loadCart($pdo, $userId);
if ($notices || !$lines) {
    foreach ($notices as $n) {
        setFlash('danger', $n);
    }
    header('Location: ' . ($lines ? 'index.php' : '../cart/'));
    exit;
}

$voucher = null;
if (!empty($checkout['voucher_code'])) {
    [$voucher] = findVoucher($pdo, $checkout['voucher_code'], $userId, calculateTotals($pdo, $lines, null)['subtotal']);
}
$totals = calculateTotals($pdo, $lines, $voucher);
$ship   = $checkout['shipping'];
$flash  = takeFlash();

$basePath  = '..';
$pageTitle = 'Payment | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
?>
<link href="assets/checkout.css" rel="stylesheet">

<main id="main-content" class="sr-checkout">
  <div class="container">
    <?= str_replace('sr-steps', 'sr-steps centered', checkoutSteps(2)) ?>

    <div class="sr-narrow">
      <?php foreach ($flash as $f): ?>
        <div class="sr-alert sr-alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
      <?php endforeach; ?>

      <div class="sr-card text-center">
        <div class="sr-icon-circle" aria-hidden="true">RM</div>
        <h1 class="h3">Complete your payment</h1>
        <p class="sr-subtitle">
          <?= e($ship['name']) ?> · <?= $totals['item_count'] ?> item<?= $totals['item_count'] === 1 ? '' : 's' ?>
          from <?= $totals['seller_count'] ?> seller<?= $totals['seller_count'] === 1 ? '' : 's' ?>
        </p>

        <div class="sr-alert sr-alert-warning text-start mt-3 mb-0">
          Demo payment. No real money is charged and no card details are collected.
        </div>

        <div class="sr-detail-box text-start">
          <div class="sr-sum-row align-items-center"><span>Payment method</span><strong class="sr-pay-method"><?= paymentMethodIcon($checkout['method'], 'sr-method-icon sm') ?><?= e(paymentMethodLabel($checkout['method'])) ?></strong></div>
          <div class="sr-sum-row"><span>Deliver to</span><strong><?= e($ship['city']) ?>, <?= e($ship['state']) ?></strong></div>
          <div class="sr-total-row mb-0 pb-0"><span class="fs-6">Amount to pay</span><span class="sr-amount"><?= money($totals['total']) ?></span></div>
        </div>

        <form method="post" action="process.php" id="pay-form">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-sr w-100 mb-3" type="submit" name="action" value="pay">Pay <?= money($totals['total']) ?></button>
          <button class="btn btn-sr-outline w-100" type="submit" name="action" value="fail">Simulate failed payment</button>
        </form>

        <div class="sr-divider"></div>
        <a class="sr-link" href="index.php">&larr; Back to checkout</a>
      </div>
    </div>
  </div>
</main>

<script src="assets/checkout.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
