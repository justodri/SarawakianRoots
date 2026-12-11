<?php
// checkout/receipt.php?id=123  (M5) – Step 3: the receipt.
// A buyer can only open their own receipt; admins can open any. Everyone else gets 404.

declare(strict_types=1);
require_once __DIR__ . '/_checkout.php';

requireLogin();
$viewer  = currentUser();
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$order   = $orderId ? getReceipt($pdo, $orderId) : null;

if (!$order || ((int)$order['user_id'] !== (int)$viewer['user_id'] && !isAdmin())) {
    http_response_code(404);
    exit('404 – Order not found.');
}
if ($order['order_status'] === 'failed' && !isAdmin()) {
    header('Location: failed.php?id=' . (int)$order['order_id']);
    exit;
}

$isOwner   = (int)$order['user_id'] === (int)$viewer['user_id'];
$canCancel = $isOwner && canChangeOrderStatus($order['order_status'], 'cancelled');
$payment   = $order['payment'];
$flash     = takeFlash();

$basePath  = '..';
$pageTitle = 'Receipt #' . (int)$order['order_id'] . ' | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
?>
<link href="assets/checkout.css" rel="stylesheet">

<main id="main-content" class="sr-checkout">
  <div class="container sr-container">
    <?php foreach ($flash as $f): ?>
      <div class="sr-alert sr-alert-<?= e($f['type']) ?> sr-no-print" role="alert"><?= e($f['message']) ?></div>
    <?php endforeach; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <h1>Receipt</h1>
      <div class="d-flex gap-2 sr-no-print">
        <button class="btn btn-sr-outline" type="button" id="print-receipt">Print receipt</button>
        <?php if (isAdmin()): ?>
          <a class="btn btn-sr" href="../admin/orders.php">Back to orders</a>
        <?php else: ?>
          <a class="btn btn-sr" href="<?= e(app_url('orders/index.php')) ?>">My orders</a>
        <?php endif; ?>
      </div>
    </div>

    <article class="sr-card">
      <div class="d-flex justify-content-between align-items-start gap-3 mb-4">
        <div>
          <h2 class="mb-1">Order #<?= (int)$order['order_id'] ?></h2>
          <div class="sr-subtitle">Placed <?= e(niceDate($order['order_created'])) ?></div>
        </div>
        <span class="<?= e(orderStatusBadgeClass($order['order_status'])) ?>"><?= e(orderStatusLabel($order['order_status'])) ?></span>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="sr-info-tile"><small>Payment method</small><strong><?= e(paymentMethodLabel($payment['method'] ?? '')) ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="sr-info-tile"><small>Payment status</small><strong><?= e($payment['payment_status'] ?? '–') ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="sr-info-tile"><small>Transaction ref</small><strong><?= e($payment['transaction_ref'] ?? '–') ?></strong></div></div>
        <div class="col-6 col-md-3"><div class="sr-info-tile"><small>Paid at</small><strong><?= e(niceDate($payment['paid_at'] ?? null)) ?></strong></div></div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <span class="sr-label">Ship to</span>
          <?= e($order['shipping_name']) ?> · <?= e($order['shipping_phone']) ?><br>
          <?= e($order['shipping_address']) ?><br>
          <?= e($order['shipping_postcode']) ?> <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?>
        </div>
        <div class="col-md-6">
          <span class="sr-label">Receipt sent to</span>
          <?= e($order['user_email']) ?>
        </div>
      </div>

      <div class="table-responsive">
        <table class="sr-table">
          <thead>
            <tr><th>Product</th><th class="d-none d-sm-table-cell">Seller</th><th class="text-end">Qty</th><th class="text-end d-none d-sm-table-cell">Unit price</th><th class="text-end">Total</th></tr>
          </thead>
          <tbody>
            <?php foreach ($order['items'] as $item): ?>
              <tr>
                <td>
                  <span class="fw-semibold"><?= e($item['product_name']) ?></span>
                  <div class="sr-item-meta d-sm-none"><?= e($item['shop_name']) ?> · <?= money($item['unit_price']) ?> each</div>
                </td>
                <td class="d-none d-sm-table-cell"><?= e($item['shop_name']) ?></td>
                <td class="text-end"><?= (int)$item['quantity'] ?></td>
                <td class="text-end d-none d-sm-table-cell"><?= money($item['unit_price']) ?></td>
                <td class="text-end fw-semibold"><?= money($item['line_total']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="sr-totals">
        <div class="sr-sum-row"><span>Subtotal</span><strong><?= money($order['subtotal']) ?></strong></div>
        <div class="sr-sum-row"><span>Delivery fee</span><strong><?= money($order['delivery_fee']) ?></strong></div>
        <div class="sr-sum-row"><span>Service fee</span><strong><?= money($order['service_fee']) ?></strong></div>
        <?php if ((float)$order['discount_amount'] > 0): ?>
          <div class="sr-sum-row discount"><span>Discount<?= $order['voucher_code'] ? ' (' . e($order['voucher_code']) . ')' : '' ?></span><strong>−<?= money($order['discount_amount']) ?></strong></div>
        <?php endif; ?>
        <div class="sr-total-row mb-0">
          <span><?= ($payment['payment_status'] ?? '') === 'success' ? 'Total paid' : 'Total' ?></span>
          <strong><?= money($order['total']) ?></strong>
        </div>
      </div>

      <p class="sr-subtitle mt-4 mb-0">Thank you for supporting local Sarawak makers.</p>
    </article>

    <?php if ($canCancel): ?>
      <div class="sr-card sr-no-print d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <strong>Changed your mind?</strong>
          <div class="sr-small">You can cancel until the seller starts processing your order. Any payment is refunded and the items go back into stock.</div>
        </div>
        <form method="post" action="cancel.php" data-confirm="Cancel order #<?= (int)$order['order_id'] ?>? This cannot be undone.">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
          <button class="btn btn-sr-outline" type="submit">Cancel order</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</main>

<script src="assets/checkout.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
