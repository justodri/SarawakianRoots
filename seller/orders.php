<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/orders.php';

// M6 access control: only approved sellers may access /seller/*
requireSeller();

$pdo      = db();
$user     = currentUser();
$sellerId = (int)($user['seller_id'] ?? 0);

if ($sellerId <= 0) {
    denyAccess();
}

const ORDERS_PER_PAGE = 8;

// Fetch shop profile for sub-navigation consistency
$shopStmt = $pdo->prepare(
    'SELECT shop_name, shop_verified FROM seller_profiles WHERE seller_id = ? LIMIT 1'
);
$shopStmt->execute([$sellerId]);
$shop = $shopStmt->fetch() ?: [
    'shop_name'     => $user['shop_name'] ?? 'My Shop',
    'shop_verified' => 0,
];

// -------------------------------------------------------------------------
// 1. Read & Validate Filter Inputs (Status, Date Range, Search, Page)
// -------------------------------------------------------------------------
$statusFilter = trim((string)($_GET['status'] ?? 'all'));
$fromDateRaw  = trim((string)($_GET['from'] ?? ''));
$toDateRaw    = trim((string)($_GET['to'] ?? ''));
$search       = trim((string)($_GET['q'] ?? ''));
$page         = max(1, (int)($_GET['page'] ?? 1));

$filterWarning = null;

// Validate status against ORDER_STATUSES defined in includes/orders.php
if ($statusFilter !== 'all' && !array_key_exists($statusFilter, ORDER_STATUSES)) {
    $statusFilter = 'all';
}

// Validate YYYY-MM-DD dates safely
function parseValidDate(string $value): ?string
{
    if ($value === '') {
        return null;
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $value);
    if (!$dt || $dt->format('Y-m-d') !== $value) {
        return null;
    }
    return $value;
}

$fromDate = parseValidDate($fromDateRaw);
$toDate   = parseValidDate($toDateRaw);

if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
    [$fromDate, $toDate] = [$toDate, $fromDate];
    $filterWarning = 'Start date was after end date, so the date range was automatically swapped.';
}

// Build dynamic WHERE clauses (positional ? placeholders for EMULATE_PREPARES=false)
$whereClauses = ['oi.seller_id = ?'];
$params       = [$sellerId];

if ($statusFilter !== 'all') {
    $whereClauses[] = 'o.order_status = ?';
    $params[]       = $statusFilter;
}

if ($fromDate !== null) {
    $whereClauses[] = 'DATE(o.order_created) >= ?';
    $params[]       = $fromDate;
}

if ($toDate !== null) {
    $whereClauses[] = 'DATE(o.order_created) <= ?';
    $params[]       = $toDate;
}

if ($search !== '') {
    $cleanOrderSearch = ltrim($search, '#');
    $likeTerm         = '%' . $search . '%';
    if (ctype_digit($cleanOrderSearch)) {
        $whereClauses[] = '(o.order_id = ? OR o.shipping_name LIKE ? OR p.product_name LIKE ?)';
        $params[]       = (int)$cleanOrderSearch;
        $params[]       = $likeTerm;
        $params[]       = $likeTerm;
    } else {
        $whereClauses[] = '(o.shipping_name LIKE ? OR p.product_name LIKE ?)';
        $params[]       = $likeTerm;
        $params[]       = $likeTerm;
    }
}

$whereSql = implode(' AND ', $whereClauses);

// -------------------------------------------------------------------------
// 2. Earnings Summary Totals (Gross Sales, Commission, Net Earnings)
// -------------------------------------------------------------------------
// When Status = All, exclude cancelled/failed/unpaid orders from revenue totals.
// When a specific status is filtered, show totals for that filtered status.
$summaryWhere  = $whereClauses;
$summaryParams = $params;

if ($statusFilter === 'all') {
    $summaryWhere[] = "o.order_status IN ('confirmed', 'processing', 'completed')";
}

$summarySql = "
    SELECT
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS gross_sales,
        COALESCE(SUM(oi.commission_amount), 0)        AS total_commission,
        COALESCE(SUM(oi.seller_earning), 0)           AS net_earnings
    FROM order_items oi
    INNER JOIN orders o   ON o.order_id = oi.order_id
    INNER JOIN products p ON p.product_id = oi.product_id
    WHERE " . implode(' AND ', $summaryWhere);

$summaryStmt = $pdo->prepare($summarySql);
$summaryStmt->execute($summaryParams);
$earningsSummary = $summaryStmt->fetch() ?: [
    'gross_sales'      => 0,
    'total_commission' => 0,
    'net_earnings'     => 0,
];

// -------------------------------------------------------------------------
// 3. Count Distinct Matching Orders & Fetch Paginated Order Headers
// -------------------------------------------------------------------------
$countSql = "
    SELECT COUNT(DISTINCT o.order_id)
    FROM orders o
    INNER JOIN order_items oi ON oi.order_id = o.order_id
    INNER JOIN products p     ON p.product_id = oi.product_id
    WHERE {$whereSql}
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalOrders = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalOrders / ORDERS_PER_PAGE));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * ORDERS_PER_PAGE;

$ordersSql = "
    SELECT
        o.order_id,
        o.order_status,
        o.order_created,
        o.shipping_name,
        o.shipping_phone,
        o.shipping_address,
        o.shipping_postcode,
        o.shipping_city,
        o.shipping_state,
        d.courier_type,
        d.tracking_number,
        d.delivery_status,
        SUM(oi.quantity * oi.unit_price) AS order_gross,
        SUM(oi.commission_amount)        AS order_commission,
        SUM(oi.seller_earning)           AS order_net
    FROM orders o
    INNER JOIN order_items oi ON oi.order_id = o.order_id
    INNER JOIN products p     ON p.product_id = oi.product_id
    LEFT JOIN deliveries d    ON d.order_id = o.order_id AND d.seller_id = ?
    WHERE {$whereSql}
    GROUP BY
        o.order_id,
        o.order_status,
        o.order_created,
        o.shipping_name,
        o.shipping_phone,
        o.shipping_address,
        o.shipping_postcode,
        o.shipping_city,
        o.shipping_state,
        d.courier_type,
        d.tracking_number,
        d.delivery_status
    ORDER BY o.order_created DESC, o.order_id DESC
    LIMIT ? OFFSET ?
";

$ordersStmt = $pdo->prepare($ordersSql);
$idx = 1;
$ordersStmt->bindValue($idx++, $sellerId, PDO::PARAM_INT);
foreach ($params as $val) {
    $ordersStmt->bindValue($idx++, $val);
}
$ordersStmt->bindValue($idx++, ORDERS_PER_PAGE, PDO::PARAM_INT);
$ordersStmt->bindValue($idx++, $offset, PDO::PARAM_INT);
$ordersStmt->execute();
$orders = $ordersStmt->fetchAll();

// -------------------------------------------------------------------------
// 4. Fetch Line Items Belonging to This Seller for the Displayed Orders
// -------------------------------------------------------------------------
$itemsByOrder = [];
if (!empty($orders)) {
    $orderIds     = array_map(static fn(array $row): int => (int)$row['order_id'], $orders);
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemsSql = "
        SELECT
            oi.order_id,
            oi.quantity,
            oi.unit_price,
            oi.commission_rate,
            oi.commission_amount,
            oi.seller_earning,
            p.product_name
        FROM order_items oi
        INNER JOIN products p ON p.product_id = oi.product_id
        WHERE oi.seller_id = ?
          AND oi.order_id IN ({$placeholders})
        ORDER BY oi.order_item_id ASC
    ";

    $itemsStmt = $pdo->prepare($itemsSql);
    $itemsStmt->execute(array_merge([$sellerId], $orderIds));

    foreach ($itemsStmt->fetchAll() as $itemRow) {
        $oid = (int)$itemRow['order_id'];
        $itemsByOrder[$oid][] = $itemRow;
    }
}

function ordersPageUrl(int $targetPage, string $status, ?string $from, ?string $to, string $search): string
{
    $query = ['page' => $targetPage];
    if ($status !== 'all') {
        $query['status'] = $status;
    }
    if ($from !== null) {
        $query['from'] = $from;
    }
    if ($to !== null) {
        $query['to'] = $to;
    }
    if ($search !== '') {
        $query['q'] = $search;
    }
    return 'orders.php?' . http_build_query($query);
}

function sellerOrderBadgeClass(string $status): string
{
    return match ($status) {
        'completed'       => 'bg-success-subtle text-success border border-success-subtle',
        'processing'      => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'confirmed'       => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
        'pending_payment' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        'cancelled',
        'failed'          => 'bg-danger-subtle text-danger border border-danger-subtle',
        default           => 'bg-light text-dark border',
    };
}

$hasActiveFilters = ($statusFilter !== 'all' || $fromDate !== null || $toDate !== null || $search !== '');

$basePath  = '..';
$pageTitle = 'Orders & Earnings | Sarawakian Roots';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
    .seller-subnav {
        background: var(--cream);
        border-bottom: 1px solid var(--line);
    }
    .seller-tab {
        display: inline-block;
        padding: .85rem 1rem;
        font-weight: 600;
        font-size: .92rem;
        color: var(--muted);
        text-decoration: none;
        border-bottom: 3px solid transparent;
        transition: color .15s ease, border-color .15s ease;
    }
    .seller-tab:hover {
        color: var(--forest);
    }
    .seller-tab.active {
        color: var(--forest);
        border-bottom-color: var(--forest);
    }
    .earnings-strip {
        border: 1px solid var(--line);
        border-radius: 1rem;
        background: var(--cream);
        padding: 1rem 1.25rem;
    }
    .filter-bar {
        border: 1px solid var(--line);
        border-radius: 1rem;
        background: #fff;
        padding: 1rem 1.15rem;
    }
    .seller-card {
        border: 1px solid var(--line);
        border-radius: 1rem;
        background: #fff;
        overflow: hidden;
    }
    .seller-table th {
        font-size: .75rem;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: var(--muted);
        background: #fafaf8;
        border-bottom: 1px solid var(--line);
        padding: .8rem 1rem;
        white-space: nowrap;
    }
    .seller-table td {
        padding: .9rem 1rem;
        vertical-align: top;
        border-color: var(--line);
    }
    .earnings-breakdown {
        font-size: .84rem;
        line-height: 1.45;
        white-space: nowrap;
    }
    .pagination .page-link {
        color: var(--forest);
        border-color: var(--line);
    }
    .pagination .page-item.active .page-link {
        background-color: var(--forest);
        border-color: var(--forest);
        color: #fff;
    }
</style>

<!-- Seller Centre Sub-Navigation -->
<div class="seller-subnav">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
        <nav aria-label="Seller Centre navigation" class="d-flex align-items-center gap-1">
            <a class="seller-tab" href="index.php">Dashboard</a>
            <a class="seller-tab" href="products.php">My Products</a>
            <a class="seller-tab active" href="orders.php" aria-current="page">Seller Orders</a>
        </nav>
        <div class="d-flex align-items-center gap-2 py-2">
            <span class="small text-muted d-none d-sm-inline">
                Shop: <strong class="text-dark"><?= e($shop['shop_name']) ?></strong>
            </span>
            <?php if ((int)$shop['shop_verified'] === 1): ?>
                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Verified Shop</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<main id="main-content" class="container py-4">
    <?php if ($filterWarning !== null): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <?= e($filterWarning) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Heading -->
    <div class="section-heading mb-3">
        <div>
            <p class="eyebrow mb-1">Seller Centre</p>
            <h1 class="h3 fw-bold mb-0">Orders &amp; Earnings</h1>
        </div>
        <span class="small text-muted">Order status updates are managed by platform administrators.</span>
    </div>

    <!-- Wireframe Summary Strip: Gross Sales | Commission | Net Earnings -->
    <div class="earnings-strip mb-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-center gap-3 gap-md-4">
                <div>
                    <span class="small text-muted d-block">Gross Sales</span>
                    <strong class="fs-5 text-dark">RM <?= number_format((float)$earningsSummary['gross_sales'], 2) ?></strong>
                </div>
                <span class="text-muted d-none d-sm-inline">|</span>
                <div>
                    <span class="small text-muted d-block">Commission</span>
                    <strong class="fs-5 text-danger">-RM <?= number_format((float)$earningsSummary['total_commission'], 2) ?></strong>
                </div>
                <span class="text-muted d-none d-sm-inline">|</span>
                <div>
                    <span class="small text-muted d-block">Net Earnings</span>
                    <strong class="fs-5 text-success">RM <?= number_format((float)$earningsSummary['net_earnings'], 2) ?></strong>
                </div>
            </div>
            <span class="small text-muted">
                <?= $statusFilter === 'all'
                    ? 'Calculated from confirmed, processing & completed orders'
                    : 'Filtered by status: ' . e(orderStatusLabel($statusFilter)) ?>
            </span>
        </div>
    </div>

    <!-- Filter Bar (Status | From Date | To Date | Search Or... | Filter) -->
    <form method="get" action="orders.php" class="filter-bar mb-4" role="search">
        <div class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label for="filter-status" class="form-label small fw-semibold mb-1">Status</label>
                <select class="form-select" id="filter-status" name="status">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                    <?php foreach (ORDER_STATUSES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter-from" class="form-label small fw-semibold mb-1">From Date</label>
                <input type="date"
                       class="form-control"
                       id="filter-from"
                       name="from"
                       value="<?= e($fromDate ?? '') ?>">
            </div>
            <div class="col-6 col-md-2">
                <label for="filter-to" class="form-label small fw-semibold mb-1">To Date</label>
                <input type="date"
                       class="form-control"
                       id="filter-to"
                       name="to"
                       value="<?= e($toDate ?? '') ?>">
            </div>
            <div class="col-6 col-md-4">
                <label for="filter-q" class="form-label small fw-semibold mb-1">Search Order / Buyer / Product</label>
                <input type="search"
                       class="form-control"
                       id="filter-q"
                       name="q"
                       value="<?= e($search) ?>"
                       placeholder="Search Order #, buyer or product...">
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100">Filter</button>
                <?php if ($hasActiveFilters): ?>
                    <a href="orders.php" class="btn btn-outline-secondary" title="Reset filters">Reset</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- Results Count -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <p class="small text-muted mb-0">
            Showing <strong><?= count($orders) ?></strong> of <strong><?= $totalOrders ?></strong> order(s)
            (Page <?= $page ?> of <?= $totalPages ?>)
        </p>
    </div>

    <!-- Orders & Earnings Table (Order # | Date | Buyer & Address | Item & Qty | Status | Earnings (RM)) -->
    <div class="seller-card mb-3">
        <div class="table-responsive">
            <table class="table seller-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Order #</th>
                        <th scope="col">Date</th>
                        <th scope="col">Buyer &amp; Address</th>
                        <th scope="col">Item &amp; Qty</th>
                        <th scope="col">Status</th>
                        <th scope="col">Earnings (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <?php if ($hasActiveFilters): ?>
                                    No orders matched your selected filters.
                                    <div class="mt-2">
                                        <a href="orders.php" class="btn btn-sm btn-outline-dark">Clear filters</a>
                                    </div>
                                <?php else: ?>
                                    No customer orders containing your products yet.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                            <?php
                                $oid      = (int)$order['order_id'];
                                $oStatus  = (string)$order['order_status'];
                                $dateOnly = substr((string)$order['order_created'], 0, 10);
                                $myItems  = $itemsByOrder[$oid] ?? [];
                            ?>
                            <tr>
                                <td class="fw-semibold">#<?= $oid ?></td>
                                <td class="text-muted text-nowrap"><?= e($dateOnly) ?></td>
                                <td style="min-width: 190px;">
                                    <div class="fw-semibold text-dark"><?= e($order['shipping_name']) ?></div>
                                    <div class="small text-muted">
                                        <?= e($order['shipping_address']) ?>,<br>
                                        <?= e($order['shipping_postcode']) ?> <?= e($order['shipping_city']) ?>,
                                        <?= e($order['shipping_state']) ?>
                                    </div>
                                </td>
                                <td style="min-width: 210px;">
                                    <?php foreach ($myItems as $item): ?>
                                        <div class="mb-1">
                                            <span class="fw-medium"><?= e($item['product_name']) ?></span>
                                            <span class="text-muted">
                                                x<?= (int)$item['quantity'] ?> @<?= number_format((float)$item['unit_price'], 2) ?>
                                            </span>
                                            <div class="small text-muted">
                                                Comm (<?= number_format((float)$item['commission_rate'], 0) ?>%):
                                                -RM <?= number_format((float)$item['commission_amount'], 2) ?>
                                                &bull; Net: RM <?= number_format((float)$item['seller_earning'], 2) ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <span class="badge rounded-pill <?= sellerOrderBadgeClass($oStatus) ?>">
                                        <?= e(orderStatusLabel($oStatus)) ?>
                                    </span>
                                    <?php if (!empty($order['delivery_status'])): ?>
                                        <div class="small text-muted mt-1">
                                            Delivery: <?= e(ucfirst((string)$order['delivery_status'])) ?>
                                            <?php if (!empty($order['tracking_number'])): ?>
                                                <br><span class="font-monospace"><?= e($order['tracking_number']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="earnings-breakdown">
                                    <div>Gross: <span class="fw-semibold"><?= number_format((float)$order['order_gross'], 2) ?></span></div>
                                    <div class="text-danger">Comm: -<?= number_format((float)$order['order_commission'], 2) ?></div>
                                    <div class="text-success fw-bold">Net: <?= number_format((float)$order['order_net'], 2) ?></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav aria-label="Seller Orders pagination" class="d-flex justify-content-end">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link"
                       href="<?= $page > 1 ? e(ordersPageUrl($page - 1, $statusFilter, $fromDate, $toDate, $search)) : '#' ?>"
                       aria-label="Previous page">&lsaquo; Prev</a>
                </li>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>>
                        <a class="page-link" href="<?= e(ordersPageUrl($p, $statusFilter, $fromDate, $toDate, $search)) ?>">
                            <?= $p ?>
                        </a>
                    </li>
                <?php endfor; ?>

                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link"
                       href="<?= $page < $totalPages ? e(ordersPageUrl($page + 1, $statusFilter, $fromDate, $toDate, $search)) : '#' ?>"
                       aria-label="Next page">Next &rsaquo;</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>