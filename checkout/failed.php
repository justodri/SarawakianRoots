<?php
// checkout/failed.php?id=123  (M5) – shown after a failed (simulated) payment.
// The checkout transaction was rolled back: no order items were saved and stock is unchanged.
// The attempt is kept as an order with status Failed (no items) so it shows in the order history.

declare(strict_types=1);
require_once __DIR__ . '/_checkout.php';

$user    = requireShopper();
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order   = $orderId ? getReceipt($pdo, $orderId) : null;

if (!$order || (int)$order['user_id'] !== (int)$user['user_id'] || $order['order_status'] !== 'failed') {
    http_response_code(404);
    exit('404 – Order not found.');
}
$payment = $order['payment'];

$basePath  = '..';
$pageTitle = 'Payment failed | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
?>
<link href="assets/checkout.css" rel="stylesheet">

<main id="main-content" class="sr-checkout">
  <div class="container">
    <?= str_replace('sr-steps', 'sr-steps centered', checkoutSteps(2, true)) ?>

    <div class="sr-narrow">
      <div class="sr-card text-center">
        <div class="sr-icon-circle fail" aria-hidden="true">!</div>
        <h1 class="h3 sr-failed-title">Payment failed</h1>
        <p class="sr-subtitle">
          Your payment didn't go through, so nothing was charged and no items were taken from stock.
          Your items are still in your cart.
        </p>

        <div class="sr-detail-box text-start">
          <div class="sr-sum-row"><span>Amount</span><strong><?= money($order['total']) ?></strong></div>
          <div class="sr-sum-row"><span>Payment method</span><strong><?= e(paymentMethodLabel($payment['method'] ?? '')) ?></strong></div>
          <div class="sr-sum-row"><span>Reason</span><strong>Declined (simulated failure)</strong></div>
          <div class="sr-sum-row"><span>Reference</span><strong>Order #<?= (int)$order['order_id'] ?> · <?= e($payment['transaction_ref'] ?? '') ?></strong></div>
        </div>

        <div class="row g-2">
          <div class="col-sm-6"><a class="btn btn-sr w-100" href="payment.php">Try again</a></div>
          <div class="col-sm-6"><a class="btn btn-sr-outline w-100" href="../cart/">Back to cart</a></div>
        </div>
        <p class="sr-small mt-3 mb-0">Still having trouble? <a class="sr-link" href="index.php">Try another payment method.</a></p>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
