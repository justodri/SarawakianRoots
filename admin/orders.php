<?php
// admin/orders.php  (M5) – admins view, filter and update order status.
// The status dropdown only lists the moves changeOrderStatus() allows (includes/orders.php).
// Each change writes order_status_history + audit_logs. Cancelling restores stock (rule 5).

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/orders.php';

requireAdmin();
$pdo   = db();   // the shared PDO connection from includes/db.php (M1)
$admin = currentUser();

const ORDERS_PER_PAGE = 10;
const METHOD_SHORT = ['card' => 'Card', 'fpx' => 'FPX', 'ewallet' => 'E-wallet', 'cod' => 'COD'];

/** Keep only the filter keys we know, so the "back" link can't be abused. */
function cleanFilterQuery(array $in): array
{
    $out = [];
    foreach (['q', 'status', 'from', 'to', 'page'] as $key) {
        if (isset($in[$key]) && is_string($in[$key]) && $in[$key] !== '') {
            $out[$key] = mb_substr($in[$key], 0, 100);
        }
    }
    return $out;
}

function validDate(string $value): ?string
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : null;
}

// ---------------------------------------------------------------------------
// POST: change one order's status
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    parse_str((string)($_POST['return'] ?? ''), $returnQuery);
    $back = 'orders.php' . (($q = http_build_query(cleanFilterQuery($returnQuery))) ? '?' . $q : '');

    $orderId   = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStatus = (string)($_POST['new_status'] ?? '');

    if (!csrf_check()) {
        $_SESSION['admin_orders_flash'] = ['danger', 'Your session expired. Please try again.'];
    } elseif (!$orderId || !array_key_exists($newStatus, ORDER_STATUSES)) {
        $_SESSION['admin_orders_flash'] = ['danger', 'Please choose a valid status.'];
    } else {
        try {
            $change = changeOrderStatus($pdo, $orderId, $newStatus, (int)$admin['user_id']);
            $_SESSION['admin_orders_flash'] = ['success', sprintf(
                'Order #%d updated: %s → %s.',
                $orderId,
                orderStatusLabel($change['old']),
                orderStatusLabel($change['new'])
            )];
        } catch (OrderStatusException $e) {
            $_SESSION['admin_orders_flash'] = ['danger', $e->getMessage()];
        } catch (Throwable $e) {
            error_log('Admin status change failed: ' . $e->getMessage());
            $_SESSION['admin_orders_flash'] = ['danger', 'Something went wrong. The status was not changed.'];
        }
    }
    header('Location: ' . $back);
    exit;
}

// ---------------------------------------------------------------------------
// GET: filters
// ---------------------------------------------------------------------------
$filters = cleanFilterQuery($_GET);
$search  = trim($filters['q'] ?? '');
$status  = array_key_exists($filters['status'] ?? '', ORDER_STATUSES) ? $filters['status'] : '';
$from    = validDate($filters['from'] ?? '');
$to      = validDate($filters['to'] ?? '');
$filterError = null;
if ($from && $to && $from > $to) {
    $filterError = '"From" date must be on or before the "To" date.';
    $to = null;
}

$where  = [];
$params = [];
if ($search !== '') {
    $digits = ltrim($search, '#');
    if (ctype_digit($digits)) {
        $where[]  = 'o.order_id = ?';
        $params[] = (int)$digits;
    } else {
        $where[]  = '(u.user_email LIKE ? OR u.full_name LIKE ?)';
        $like     = '%' . addcslashes($search, '%_\\') . '%';
        $params[] = $like;
        $params[] = $like;
    }
}
if ($status !== '') {
    $where[]  = 'o.order_status = ?';
    $params[] = $status;
}
if ($from) {
    $where[]  = 'o.order_created >= ?';
    $params[] = $from . ' 00:00:00';
}
if ($to) {
    $where[]  = 'o.order_created < DATE_ADD(?, INTERVAL 1 DAY)';
    $params[] = $to;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON u.user_id = o.user_id $whereSql");
$st->execute($params);
$totalRows  = (int)$st->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / ORDERS_PER_PAGE));
$page       = min(max(1, (int)($filters['page'] ?? 1)), $totalPages);
$offset     = ($page - 1) * ORDERS_PER_PAGE;

$st = $pdo->prepare(
    "SELECT o.order_id, o.order_created, o.order_status, o.total, u.user_email, u.full_name,
            (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.order_id) AS item_count,
            (SELECT p.method FROM payments p WHERE p.order_id = o.order_id ORDER BY p.payment_id DESC LIMIT 1) AS method
     FROM orders o
     JOIN users u ON u.user_id = o.user_id
     $whereSql
     ORDER BY o.order_created DESC, o.order_id DESC
     LIMIT ? OFFSET ?"
);
$i = 1;
foreach ($params as $p) {
    $st->bindValue($i++, $p, is_int($p) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$st->bindValue($i++, ORDERS_PER_PAGE, PDO::PARAM_INT);
$st->bindValue($i, $offset, PDO::PARAM_INT);
$st->execute();
$orders = $st->fetchAll();

$flash = $_SESSION['admin_orders_flash'] ?? null;
unset($_SESSION['admin_orders_flash']);

$currentQuery = http_build_query(array_filter([
    'q' => $search, 'status' => $status, 'from' => $from, 'to' => $to, 'page' => $page > 1 ? $page : null,
]));
function pageUrl(int $n, array $base): string
{
    return 'orders.php?' . http_build_query(array_filter($base + ['page' => $n]));
}
$baseQuery = array_filter(['q' => $search, 'status' => $status, 'from' => $from, 'to' => $to]);

// Which page numbers to show: 1, current-1..current+1, last (with "…" gaps)
$pageNumbers = array_unique(array_filter(
    [1, $page - 1, $page, $page + 1, $totalPages],
    fn($n) => $n >= 1 && $n <= $totalPages
));
sort($pageNumbers);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Orders | Sarawakian Roots Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link href="../checkout/assets/checkout.css" rel="stylesheet">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<nav class="navbar navbar-expand-lg bg-white border-bottom sr-admin-nav">
  <div class="container">
    <a class="navbar-brand fw-bold brand-mark" href="<?= e(app_url('admin/index.php')) ?>">Sarawakian<span>Roots</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav"
            aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="adminNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="<?= e(app_url('admin/dashboard/index.php')) ?>">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(app_url('admin/approve_products.php')) ?>">Approvals</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= e(app_url('admin/manage_products.php')) ?>">Products</a></li>
        <li class="nav-item"><a class="nav-link active" aria-current="page" href="orders.php">Orders</a></li>
      </ul>
      <div class="d-flex align-items-center gap-3">
        <span class="fw-semibold" style="color:var(--sr-green)"><?= e($admin['full_name'] ?? 'Admin') ?></span>
        <form method="post" action="<?= e(auth_url('logout.php')) ?>" class="m-0">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn btn-sr-outline btn-sm">Logout</button>
        </form>
      </div>
    </div>
  </div>
</nav>

<main id="main-content" class="sr-checkout">
  <div class="container sr-container">
    <h1>Orders</h1>
    <p class="sr-subtitle mb-4">View, filter and update order status.</p>

    <?php if ($flash): ?>
      <div class="sr-alert sr-alert-<?= e($flash[0]) ?>" role="alert"><?= e($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($filterError): ?>
      <div class="sr-alert sr-alert-danger" role="alert"><?= e($filterError) ?></div>
    <?php endif; ?>

    <!-- Filters -->
    <form class="sr-card sr-filter mb-4" method="get" action="orders.php">
      <div class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label" for="q">Search</label>
          <input class="form-control" id="q" name="q" maxlength="100" placeholder="Order # or buyer email / name" value="<?= e($search) ?>">
        </div>
        <div class="col-md-2 col-6">
          <label class="form-label" for="status">Status</label>
          <select class="form-select" id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach (ORDER_STATUSES as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 col-6">
          <label class="form-label" for="from">From</label>
          <input class="form-control" type="date" id="from" name="from" value="<?= e($from ?? '') ?>">
        </div>
        <div class="col-md-2 col-6">
          <label class="form-label" for="to">To</label>
          <input class="form-control" type="date" id="to" name="to" value="<?= e($to ?? '') ?>">
        </div>
        <div class="col-md-2 col-6 d-flex gap-2">
          <button class="btn btn-sr flex-fill" type="submit">Filter</button>
          <a class="btn btn-sr-outline flex-fill" href="orders.php">Reset</a>
        </div>
      </div>
    </form>

    <!-- Orders table -->
    <div class="sr-card">
      <?php if (!$orders): ?>
        <p class="text-center sr-subtitle my-4">No orders match these filters.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="sr-table">
            <thead>
              <tr>
                <th>Order #</th><th>Date</th><th>Buyer</th><th class="text-end">Items</th><th class="text-end">Total</th>
                <th>Payment</th><th>Status</th><th>Change status</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o): $next = allowedNextStatuses($o['order_status']); ?>
                <tr>
                  <td><a class="fw-bold text-decoration-none" style="color:var(--sr-green)"
                         href="../checkout/receipt.php?id=<?= (int)$o['order_id'] ?>">#<?= (int)$o['order_id'] ?></a></td>
                  <td class="text-nowrap"><?= e(date('j M Y', strtotime($o['order_created']))) ?></td>
                  <td><?= e($o['user_email']) ?></td>
                  <td class="text-end"><?= (int)$o['item_count'] ?></td>
                  <td class="text-end text-nowrap">RM <?= number_format((float)$o['total'], 2) ?></td>
                  <td><?= e(METHOD_SHORT[$o['method']] ?? '–') ?></td>
                  <td><span class="<?= e(orderStatusBadgeClass($o['order_status'])) ?>"><?= e(orderStatusLabel($o['order_status'])) ?></span></td>
                  <td>
                    <?php if ($next): ?>
                      <form method="post" action="orders.php" class="sr-status-form">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                        <input type="hidden" name="return" value="<?= e($currentQuery) ?>">
                        <label class="visually-hidden" for="ns-<?= (int)$o['order_id'] ?>">New status for order <?= (int)$o['order_id'] ?></label>
                        <select class="form-select form-select-sm" id="ns-<?= (int)$o['order_id'] ?>" name="new_status">
                          <?php foreach ($next as $n): ?>
                            <option value="<?= e($n) ?>"><?= e(orderStatusLabel($n)) ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button class="btn btn-sr btn-sm" type="submit">Save</button>
                      </form>
                    <?php else: ?>
                      <span class="sr-small">Final status</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span class="sr-small">
          <?php if ($totalRows): ?>
            Showing <?= $offset + 1 ?>–<?= $offset + count($orders) ?> of <?= $totalRows ?> orders
          <?php else: ?>
            0 orders
          <?php endif; ?>
        </span>
        <?php if ($totalPages > 1): ?>
          <nav aria-label="Orders pages">
            <ul class="pagination sr-pagination mb-0">
              <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl(max(1, $page - 1), $baseQuery)) ?>">‹ Prev</a></li>
              <?php $prev = 0; foreach ($pageNumbers as $n): ?>
                <?php if ($n - $prev > 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                <li class="page-item <?= $n === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(pageUrl($n, $baseQuery)) ?>"><?= $n ?></a></li>
              <?php $prev = $n; endforeach; ?>
              <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(pageUrl(min($totalPages, $page + 1), $baseQuery)) ?>">Next ›</a></li>
            </ul>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>

<footer class="sr-admin-footer">&copy; <?= date('Y') ?> Sarawakian Roots · Local Sarawak products</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
