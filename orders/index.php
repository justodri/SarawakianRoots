<?php
// orders/index.php  (M2)
// My orders: the logged-in user's order history, newest first.
// Filter by status with the tabs, 10 orders per page. Click an order to see its details.
require_once __DIR__ . '/_orders.php';

$userId = (int)currentUser()['user_id'];

// Status filter from the tabs ('' = all). Only known statuses are allowed.
$status = (string)($_GET['status'] ?? '');
if (!array_key_exists($status, ORDER_STATUSES)) {
    $status = '';
}
$page = max(1, (int)($_GET['page'] ?? 1));

// How many orders in each status (for the numbers on the tabs)
$st = $pdo->prepare('SELECT order_status, COUNT(*) AS n FROM orders WHERE user_id = ? GROUP BY order_status');
$st->execute([$userId]);
$counts = array_fill_keys(array_keys(ORDER_STATUSES), 0);
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $counts[$row['order_status']] = (int)$row['n'];
}
$totalAll = array_sum($counts);
$total    = $status === '' ? $totalAll : $counts[$status];
$pages    = max(1, (int)ceil($total / ORDERS_PER_PAGE));
$page     = min($page, $pages);

// This page of orders, with the first item's name and how many items in total
$where  = 'o.user_id = ?' . ($status !== '' ? ' AND o.order_status = ?' : '');
$params = $status !== '' ? [$userId, $status] : [$userId];
$st = $pdo->prepare(
    "SELECT o.order_id, o.order_status, o.total, o.order_created,
            COALESCE(SUM(oi.quantity), 0) AS item_count,
            (SELECT p.product_name
               FROM order_items oi2 JOIN products p ON p.product_id = oi2.product_id
              WHERE oi2.order_id = o.order_id
              ORDER BY oi2.order_item_id LIMIT 1) AS first_item,
            COUNT(oi.order_item_id) AS line_count
       FROM orders o
       LEFT JOIN order_items oi ON oi.order_id = o.order_id
      WHERE $where
      GROUP BY o.order_id, o.order_status, o.total, o.order_created
      ORDER BY o.order_created DESC, o.order_id DESC
      LIMIT " . ORDERS_PER_PAGE . ' OFFSET ' . (($page - 1) * ORDERS_PER_PAGE)
);
$st->execute($params);
$orders = $st->fetchAll(PDO::FETCH_ASSOC);

/** Link to another tab / page, keeping the other filter. */
function ordersUrl(string $status, int $page = 1): string
{
    $q = array_filter(['status' => $status, 'page' => $page > 1 ? $page : null]);
    return 'index.php' . ($q ? '?' . http_build_query($q) : '');
}

$pageTitle = 'My orders';
require __DIR__ . '/../auth/_layout_top.php';
?>
<link rel="stylesheet" href="<?= e(app_url('checkout/assets/checkout.css')) ?>">
<main id="main-content" class="auth-page orders-page container py-4 py-md-5">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div>
      <h1 class="text-brand mb-1">My orders</h1>
      <p class="text-muted mb-0"><?= $totalAll ?> order<?= $totalAll === 1 ? '' : 's' ?> in total</p>
    </div>
    <a class="btn btn-outline-primary" href="<?= e(auth_url('profile.php')) ?>">My profile</a>
  </div>

  <!-- Status tabs -->
  <nav class="orders-tabs mb-3" aria-label="Filter orders by status">
    <a class="orders-tab<?= $status === '' ? ' active' : '' ?>" href="<?= e(ordersUrl('')) ?>"
       <?= $status === '' ? 'aria-current="page"' : '' ?>>All <span><?= $totalAll ?></span></a>
    <?php foreach (ORDER_STATUSES as $key => $label): ?>
      <a class="orders-tab<?= $status === $key ? ' active' : '' ?>" href="<?= e(ordersUrl($key)) ?>"
         <?= $status === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?> <span><?= $counts[$key] ?></span></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$orders): ?>
    <div class="card shadow-sm">
      <div class="card-body p-4 p-md-5 text-center">
        <h2 class="h5 text-brand">
          <?= $status === '' ? "You haven't placed any orders yet" : 'No ' . e(strtolower(orderStatusLabel($status))) . ' orders' ?>
        </h2>
        <p class="text-muted mb-4">Discover local food, crafts and products from across Sarawak.</p>
        <a class="btn btn-primary" href="<?= e(app_url('catalog/')) ?>">Start shopping</a>
      </div>
    </div>
  <?php else: ?>
    <div class="d-grid gap-3">
      <?php foreach ($orders as $o): ?>
        <?php
          $more = (int)$o['line_count'] - 1;
          $url  = 'order.php?id=' . (int)$o['order_id'];
        ?>
        <a class="card shadow-sm order-card text-reset text-decoration-none" href="<?= e($url) ?>">
          <div class="card-body p-3 p-sm-4">
            <div class="row g-2 align-items-center">
              <div class="col-12 col-md-5">
                <div class="fw-semibold">Order #<?= (int)$o['order_id'] ?></div>
                <div class="small text-muted"><?= e(orderDate($o['order_created'])) ?></div>
              </div>
              <div class="col-12 col-md-4 small">
                <?php if ($o['first_item'] !== null): ?>
                  <?= e($o['first_item']) ?><?= $more > 0 ? ' <span class="text-muted">+ ' . $more . ' more</span>' : '' ?>
                  <div class="text-muted"><?= (int)$o['item_count'] ?> item<?= (int)$o['item_count'] === 1 ? '' : 's' ?></div>
                <?php else: ?>
                  <span class="text-muted">No items</span>
                <?php endif; ?>
              </div>
              <div class="col-6 col-md-2 fw-semibold"><?= e(rm($o['total'])) ?></div>
              <div class="col-6 col-md-1 text-end text-md-start">
                <span class="<?= e(orderStatusBadgeClass($o['order_status'])) ?>"><?= e(orderStatusLabel($o['order_status'])) ?></span>
              </div>
            </div>
          </div>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
      <nav class="mt-4" aria-label="Order pages">
        <ul class="pagination justify-content-center flex-wrap">
          <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
            <a class="page-link" href="<?= e(ordersUrl($status, $page - 1)) ?>">‹ Prev</a>
          </li>
          <?php for ($n = 1; $n <= $pages; $n++): ?>
            <li class="page-item<?= $n === $page ? ' active' : '' ?>">
              <a class="page-link" href="<?= e(ordersUrl($status, $n)) ?>"><?= $n ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item<?= $page >= $pages ? ' disabled' : '' ?>">
            <a class="page-link" href="<?= e(ordersUrl($status, $page + 1)) ?>">Next ›</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/../auth/_layout_bottom.php'; ?>
