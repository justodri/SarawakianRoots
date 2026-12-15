<?php
// orders/order.php?id=123  (M2)
// Order details for the buyer who placed it: status + progress, items grouped by shop,
// delivery tracking per shop, payment, totals and the delivery address.
// Other people's orders are hidden (404). Cancelling uses M5's checkout/cancel.php.
require_once __DIR__ . '/_orders.php';

$userId  = (int)currentUser()['user_id'];
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

// Only the buyer's own order. Someone else's order looks exactly like a missing one.
$order = null;
if ($orderId) {
    $st = $pdo->prepare('SELECT * FROM orders WHERE order_id = ? AND user_id = ?');
    $st->execute([$orderId, $userId]);
    $order = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

if (!$order) {
    http_response_code(404);
    $pageTitle = 'Order not found';
    require __DIR__ . '/../auth/_layout_top.php';
    ?>
    <main id="main-content" class="auth-page auth-medium container py-5 text-center">
      <div class="card shadow-sm"><div class="card-body p-4 p-md-5">
        <h1 class="h4 text-brand">Order not found</h1>
        <p class="text-muted">We couldn't find this order in your account.</p>
        <a class="btn btn-primary" href="index.php">Back to my orders</a>
      </div></div>
    </main>
    <?php
    require __DIR__ . '/../auth/_layout_bottom.php';
    exit;
}

// Items, grouped by shop
$st = $pdo->prepare(
    'SELECT oi.order_item_id, oi.seller_id, oi.quantity, oi.unit_price,
            p.product_id, p.product_name, sp.shop_name
       FROM order_items oi
       JOIN products p         ON p.product_id = oi.product_id
       JOIN seller_profiles sp ON sp.seller_id = oi.seller_id
      WHERE oi.order_id = ?
      ORDER BY sp.shop_name, oi.order_item_id'
);
$st->execute([$orderId]);
$shops = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $item) {
    $sid = (int)$item['seller_id'];
    $shops[$sid]['shop_name'] ??= $item['shop_name'];
    $shops[$sid]['items'][] = $item;
}

// Delivery for each shop (couriers and tracking numbers come from the seller)
$st = $pdo->prepare('SELECT seller_id, courier_type, tracking_number, delivery_status, shipped_at, delivered_at
                       FROM deliveries WHERE order_id = ?');
$st->execute([$orderId]);
$deliveries = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $d) {
    $deliveries[(int)$d['seller_id']] = $d;
}

// Latest payment
$st = $pdo->prepare('SELECT method, payment_status, amount, transaction_ref, paid_at
                       FROM payments WHERE order_id = ? ORDER BY payment_id DESC LIMIT 1');
$st->execute([$orderId]);
$payment = $st->fetch(PDO::FETCH_ASSOC) ?: null;

// Status history, oldest first
$st = $pdo->prepare('SELECT old_status, new_status, changed_at FROM order_status_history
                      WHERE order_id = ? ORDER BY changed_at, history_id');
$st->execute([$orderId]);
$history = $st->fetchAll(PDO::FETCH_ASSOC);

// Progress steps for a normal order. Cancelled / failed orders show a message instead.
$steps   = ['pending_payment', 'confirmed', 'processing', 'completed'];
$status  = $order['order_status'];
$stepNow = array_search($status, $steps, true);   // false for cancelled / failed
$reached = [];                                     // when each step happened
foreach ($history as $h) {
    $reached[$h['new_status']] ??= $h['changed_at'];
}
$reached['pending_payment'] ??= $order['order_created'];

$canCancel = canChangeOrderStatus($status, 'cancelled');

const PAYMENT_METHODS  = ['card' => 'Card', 'fpx' => 'FPX online banking', 'ewallet' => 'E-wallet', 'cod' => 'Cash on delivery'];
const PAYMENT_STATUSES = ['pending' => 'Pending', 'success' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded'];
const DELIVERY_LABELS  = ['preparing' => 'Preparing', 'shipped' => 'Shipped', 'delivered' => 'Delivered', 'failed' => 'Delivery failed'];

$pageTitle = 'Order #' . (int)$order['order_id'];
require __DIR__ . '/../auth/_layout_top.php';
?>
<link rel="stylesheet" href="<?= e(app_url('checkout/assets/checkout.css')) ?>">
<main id="main-content" class="auth-page orders-page container py-4 py-md-5">
  <a class="small" href="index.php">‹ Back to my orders</a>

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 mb-3">
    <div>
      <h1 class="text-brand mb-1">Order #<?= (int)$order['order_id'] ?></h1>
      <p class="text-muted mb-0">Placed <?= e(orderDate($order['order_created'])) ?></p>
    </div>
    <span class="<?= e(orderStatusBadgeClass($status)) ?> fs-6"><?= e(orderStatusLabel($status)) ?></span>
  </div>

  <!-- Progress -->
  <div class="card shadow-sm mb-4">
    <div class="card-body p-3 p-sm-4">
      <?php if ($stepNow === false): ?>
        <div class="alert <?= $status === 'failed' ? 'alert-danger' : 'alert-secondary' ?> mb-0">
          <?php if ($status === 'cancelled'): ?>
            This order was cancelled<?= isset($reached['cancelled']) ? ' on ' . e(orderDate($reached['cancelled'])) : '' ?>.
            Any payment is refunded and the items went back into stock.
          <?php else: ?>
            The payment for this order failed, so the order was not placed. You can try again from your cart.
          <?php endif; ?>
        </div>
      <?php else: ?>
        <ol class="order-steps list-unstyled mb-0">
          <?php foreach ($steps as $i => $step): ?>
            <li class="<?= $i < $stepNow ? 'done' : ($i === $stepNow ? 'current' : '') ?>">
              <span class="dot"><?= $i < $stepNow ? '✓' : $i + 1 ?></span>
              <span class="label"><?= e(orderStatusLabel($step)) ?></span>
              <?php if ($i <= $stepNow && isset($reached[$step])): ?>
                <span class="when"><?= e(date('j M, g:i A', strtotime($reached[$step]))) ?></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div>
  </div>

  <div class="row g-4 align-items-start">
    <!-- Items, per shop -->
    <div class="col-12 col-lg-8 d-grid gap-4">
      <?php foreach ($shops as $sid => $shop): ?>
        <?php $d = $deliveries[$sid] ?? null; ?>
        <div class="card shadow-sm">
          <div class="card-body p-3 p-sm-4">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
              <h2 class="h6 text-brand mb-0"><?= e($shop['shop_name']) ?></h2>
              <?php if ($d): ?>
                <span class="small text-muted">
                  <?= e(DELIVERY_LABELS[$d['delivery_status']] ?? $d['delivery_status']) ?>
                  <?php if ($d['courier_type']): ?> · <?= e($d['courier_type']) ?><?php endif; ?>
                  <?php if ($d['tracking_number']): ?> · Tracking <strong><?= e($d['tracking_number']) ?></strong><?php endif; ?>
                </span>
              <?php endif; ?>
            </div>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead>
                  <tr><th>Item</th><th class="text-center">Qty</th><th class="text-end">Price</th><th class="text-end">Total</th></tr>
                </thead>
                <tbody>
                  <?php foreach ($shop['items'] as $it): ?>
                    <tr>
                      <td>
                        <a href="<?= e(app_url('catalog/product.php?id=' . (int)$it['product_id'])) ?>"><?= e($it['product_name']) ?></a>
                      </td>
                      <td class="text-center"><?= (int)$it['quantity'] ?></td>
                      <td class="text-end"><?= e(rm($it['unit_price'])) ?></td>
                      <td class="text-end"><?= e(rm($it['quantity'] * $it['unit_price'])) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <?php if ($history): ?>
        <div class="card shadow-sm">
          <div class="card-body p-3 p-sm-4">
            <h2 class="h6 text-brand mb-3">Status history</h2>
            <ul class="list-unstyled small mb-0 d-grid gap-1">
              <?php foreach ($history as $h): ?>
                <li>
                  <span class="text-muted"><?= e(orderDate($h['changed_at'])) ?></span> –
                  <?= $h['old_status'] ? e(orderStatusLabel($h['old_status'])) . ' → ' : '' ?>
                  <strong><?= e(orderStatusLabel($h['new_status'])) ?></strong>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Summary -->
    <div class="col-12 col-lg-4 d-grid gap-4">
      <div class="card shadow-sm">
        <div class="card-body p-3 p-sm-4">
          <h2 class="h6 text-brand mb-3">Payment summary</h2>
          <dl class="order-totals mb-0">
            <dt>Subtotal</dt><dd><?= e(rm($order['subtotal'])) ?></dd>
            <dt>Delivery fee</dt><dd><?= e(rm($order['delivery_fee'])) ?></dd>
            <dt>Service fee</dt><dd><?= e(rm($order['service_fee'])) ?></dd>
            <?php if ((float)$order['discount_amount'] > 0): ?>
              <dt>Discount</dt><dd class="text-success">− <?= e(rm($order['discount_amount'])) ?></dd>
            <?php endif; ?>
            <dt class="total">Total</dt><dd class="total"><?= e(rm($order['total'])) ?></dd>
          </dl>
          <?php if ($payment): ?>
            <hr>
            <div class="small">
              <?= e(PAYMENT_METHODS[$payment['method']] ?? $payment['method']) ?> ·
              <?= e(PAYMENT_STATUSES[$payment['payment_status']] ?? $payment['payment_status']) ?>
              <?php if ($payment['transaction_ref']): ?>
                <div class="text-muted">Ref: <?= e($payment['transaction_ref']) ?></div>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card shadow-sm">
        <div class="card-body p-3 p-sm-4 small">
          <h2 class="h6 text-brand mb-2">Delivery address</h2>
          <div class="fw-semibold"><?= e($order['shipping_name']) ?></div>
          <div><?= e($order['shipping_phone']) ?></div>
          <div><?= e($order['shipping_address']) ?></div>
          <div><?= e($order['shipping_postcode'] . ' ' . $order['shipping_city']) ?>, <?= e($order['shipping_state']) ?></div>
        </div>
      </div>

      <div class="d-grid gap-2">
        <a class="btn btn-outline-primary" href="<?= e(app_url('checkout/receipt.php?id=' . (int)$order['order_id'])) ?>">View receipt</a>
        <?php if ($canCancel): ?>
          <!-- M5's cancel page enforces the rule: only before the seller starts processing -->
          <form method="post" action="<?= e(app_url('checkout/cancel.php')) ?>"
                onsubmit="return confirm('Cancel order #<?= (int)$order['order_id'] ?>? This cannot be undone.');">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
            <button class="btn btn-link text-danger w-100">Cancel order</button>
          </form>
          <p class="small text-muted text-center mb-0">You can cancel until the seller starts processing your order.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>
<?php require __DIR__ . '/../auth/_layout_bottom.php'; ?>
