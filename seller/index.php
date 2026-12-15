<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/orders.php';
require_once __DIR__ . '/../includes/audit.php';

const LOW_STOCK_THRESHOLD = 10;

// -------------------------------------------------------------------------
// 1. AJAX JSON Endpoint: Handle [Restock] POST requests without extra files
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    if (!isLoggedIn() || !isSeller()) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Seller authentication required.']);
        exit;
    }

    $pdo      = db();
    $user     = currentUser();
    $userId   = (int)($user['user_id'] ?? 0);
    $sellerId = (int)($user['seller_id'] ?? 0);

    // Re-verify approved seller status directly in the database
    $sellerCheck = $pdo->prepare(
        'SELECT seller_id, verification_status FROM seller_profiles WHERE user_id = ? LIMIT 1'
    );
    $sellerCheck->execute([$userId]);
    $sellerRow = $sellerCheck->fetch();

    if (!$sellerRow || $sellerRow['verification_status'] !== 'approved' || (int)$sellerRow['seller_id'] !== $sellerId) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Your seller account is not approved.']);
        exit;
    }

    $rawBody = file_get_contents('php://input');
    $payload = json_decode($rawBody ?: '', true);

    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid JSON request payload.']);
        exit;
    }

    if (!validateCSRFToken($payload['csrf'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid or expired security token. Please refresh the page.']);
        exit;
    }

    $productId = filter_var($payload['product_id'] ?? null, FILTER_VALIDATE_INT);
    $addQty    = filter_var($payload['add_qty'] ?? null, FILTER_VALIDATE_INT);

    if ($productId === false || $productId <= 0) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Invalid product selected.']);
        exit;
    }

    if ($addQty === false || $addQty < 1 || $addQty > 9999) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Restock quantity must be a whole number between 1 and 9,999.']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Lock product row and enforce strict seller_id ownership
        $stmt = $pdo->prepare(
            'SELECT product_id, product_name, product_stock
             FROM products
             WHERE product_id = :product_id AND seller_id = :seller_id
             FOR UPDATE'
        );
        $stmt->execute([
            ':product_id' => $productId,
            ':seller_id'  => $sellerId,
        ]);
        $product = $stmt->fetch();

        if (!$product) {
            $pdo->rollBack();
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Product not found or does not belong to your shop.']);
            exit;
        }

        $oldStock = (int)$product['product_stock'];
        $newStock = $oldStock + $addQty;

        // Enforce Section 5 rule: whole number stock 0-9,999
        if ($newStock > 9999) {
            $pdo->rollBack();
            http_response_code(422);
            echo json_encode([
                'ok'    => false,
                'error' => "Total stock cannot exceed 9,999 units (current stock: {$oldStock}).",
            ]);
            exit;
        }

        $update = $pdo->prepare(
            'UPDATE products
             SET product_stock = :new_stock
             WHERE product_id = :product_id AND seller_id = :seller_id'
        );
        $update->execute([
            ':new_stock'  => $newStock,
            ':product_id' => $productId,
            ':seller_id'  => $sellerId,
        ]);

        // Record stock change in audit_logs (M6 & Rubric A2 requirement)
        logAudit(
            $pdo,
            $userId,
            'product',
            $productId,
            'product_stock',
            (string)$oldStock,
            (string)$newStock
        );

        // Recalculate updated low-stock count for KPI card
        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM products WHERE seller_id = :seller_id AND product_stock <= :threshold'
        );
        $countStmt->execute([
            ':seller_id' => $sellerId,
            ':threshold' => LOW_STOCK_THRESHOLD,
        ]);
        $lowStockCount = (int)$countStmt->fetchColumn();

        $pdo->commit();

        echo json_encode([
            'ok'              => true,
            'product_id'      => $productId,
            'product_name'    => $product['product_name'],
            'old_stock'       => $oldStock,
            'new_stock'       => $newStock,
            'low_stock_count' => $lowStockCount,
            'message'         => sprintf(
                'Restocked "%s" from %d to %d units (logged in audit trail).',
                $product['product_name'],
                $oldStock,
                $newStock
            ),
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[SarawakianRoots][seller/index:restock] ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'A server error occurred while updating stock.']);
    }
    exit;
}

// -------------------------------------------------------------------------
// 2. Standard GET Request: Render Seller Dashboard
// -------------------------------------------------------------------------
requireSeller();

$pdo      = db();
$user     = currentUser();
$sellerId = (int)($user['seller_id'] ?? 0);

if ($sellerId <= 0) {
    denyAccess();
}

// Fetch seller shop profile, verification status & verification fee (Business Rule #2)
$shopStmt = $pdo->prepare(
    'SELECT seller_id, shop_name, verification_status, verification_fee, shop_verified
     FROM seller_profiles
     WHERE seller_id = :seller_id
     LIMIT 1'
);
$shopStmt->execute([':seller_id' => $sellerId]);
$shop = $shopStmt->fetch() ?: [
    'shop_name'           => $user['shop_name'] ?? 'My Shop',
    'verification_status' => $user['seller_status'] ?? 'pending',
    'verification_fee'    => 0.00,
    'shop_verified'       => 0,
];

// Product counts by status + low-stock count (filtered by logged-in seller_id)
$prodStatsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_products,
        COALESCE(SUM(product_status = 'approved'), 0) AS approved_count,
        COALESCE(SUM(product_status = 'pending'), 0)  AS pending_count,
        COALESCE(SUM(product_status = 'rejected'), 0) AS rejected_count,
        COALESCE(SUM(product_stock <= :threshold), 0) AS low_stock_count
     FROM products
     WHERE seller_id = :seller_id"
);
$prodStatsStmt->execute([
    ':threshold' => LOW_STOCK_THRESHOLD,
    ':seller_id' => $sellerId,
]);
$prodStats = $prodStatsStmt->fetch() ?: [
    'total_products'  => 0,
    'approved_count'  => 0,
    'pending_count'   => 0,
    'rejected_count'  => 0,
    'low_stock_count' => 0,
];

// Total sales & net earnings after stored per-item commission (Business Rule #1)
$salesStmt = $pdo->prepare(
    "SELECT
        COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS total_sales,
        COALESCE(SUM(oi.seller_earning), 0)           AS net_earnings
     FROM order_items oi
     INNER JOIN orders o ON o.order_id = oi.order_id
     WHERE oi.seller_id = :seller_id
       AND o.order_status IN ('confirmed', 'processing', 'completed')"
);
$salesStmt->execute([':seller_id' => $sellerId]);
$salesStats = $salesStmt->fetch() ?: [
    'total_sales'  => 0,
    'net_earnings' => 0,
];

// Low-stock products list for this seller
$lowStockStmt = $pdo->prepare(
    "SELECT product_id, product_name, product_stock, product_status, product_available
     FROM products
     WHERE seller_id = :seller_id
       AND product_stock <= :threshold
     ORDER BY product_stock ASC, product_name ASC"
);
$lowStockStmt->execute([
    ':seller_id' => $sellerId,
    ':threshold' => LOW_STOCK_THRESHOLD,
]);
$lowStockItems = $lowStockStmt->fetchAll();

// Recent orders containing this seller's products
$ordersStmt = $pdo->prepare(
    "SELECT
        o.order_id,
        DATE(o.order_created) AS order_date,
        o.order_status,
        GROUP_CONCAT(
            CONCAT(p.product_name, ' x', oi.quantity)
            ORDER BY oi.order_item_id ASC
            SEPARATOR ', '
        ) AS items_summary
     FROM orders o
     INNER JOIN order_items oi ON oi.order_id = o.order_id
     INNER JOIN products p     ON p.product_id = oi.product_id
     WHERE oi.seller_id = :seller_id
     GROUP BY o.order_id, o.order_created, o.order_status
     ORDER BY o.order_created DESC
     LIMIT 8"
);
$ordersStmt->execute([':seller_id' => $sellerId]);
$recentOrders = $ordersStmt->fetchAll();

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

function productStatusBadgeClass(string $status): string
{
    return match ($status) {
        'approved' => 'bg-success-subtle text-success border border-success-subtle',
        'pending'  => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'rejected' => 'bg-danger-subtle text-danger border border-danger-subtle',
        default    => 'bg-light text-dark border',
    };
}

$basePath  = '..';
$pageTitle = 'Seller Dashboard | Sarawakian Roots';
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
    .verify-banner {
        border: 2px dashed #c27a43;
        background: #fff8f1;
        border-radius: .9rem;
        color: #7c4418;
    }
    .kpi-card {
        border: 1px solid var(--line);
        border-radius: 1rem;
        background: #fff;
        padding: 1.25rem;
        height: 100%;
    }
    .kpi-label {
        font-size: .75rem;
        text-transform: uppercase;
        letter-spacing: .08em;
        font-weight: 700;
        color: var(--muted);
        margin-bottom: .45rem;
    }
    .kpi-value {
        font-size: 1.55rem;
        font-weight: 750;
        letter-spacing: -.03em;
        color: var(--ink);
    }
    .kpi-card.kpi-accent {
        background: var(--cream);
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
    }
    .seller-table td {
        padding: .85rem 1rem;
        vertical-align: middle;
        border-color: var(--line);
    }
    .btn-forest {
        background: var(--forest);
        border-color: var(--forest);
        color: #fff;
    }
    .btn-forest:hover {
        background: var(--forest-dark);
        border-color: var(--forest-dark);
        color: #fff;
    }
    .btn-outline-forest {
        border-color: var(--forest);
        color: var(--forest);
    }
    .btn-outline-forest:hover {
        background: var(--forest);
        color: #fff;
    }
</style>

<!-- Seller Centre Sub-Navigation (matches README.md 4-file structure) -->
<div class="seller-subnav">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-2">
        <nav aria-label="Seller Centre navigation" class="d-flex align-items-center gap-1">
            <a class="seller-tab active" href="index.php" aria-current="page">Dashboard</a>
            <a class="seller-tab" href="products.php">My Products</a>
            <a class="seller-tab" href="orders.php">Seller Orders</a>
        </nav>
        <div class="d-flex align-items-center gap-2 py-2">
            <span class="small text-muted d-none d-sm-inline">
                Shop: <strong class="text-dark"><?= e($shop['shop_name']) ?></strong>
            </span>
            <?php if ((int)$shop['shop_verified'] === 1): ?>
                <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Verified Shop</span>
            <?php endif; ?>
            <a href="product-form.php" class="btn btn-forest btn-sm">+ Add New Product</a>
        </div>
    </div>
</div>

<main id="main-content" class="container py-4">
    <!-- AJAX Feedback Region -->
    <div id="ajax-alert-region" aria-live="polite"></div>

    <!-- Account Verification Notice (Business Rule #2) -->
    <?php if ((int)$shop['shop_verified'] !== 1): ?>
        <div class="verify-banner p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert">
            <div>
                <strong>Verify your account!!</strong>
                <span class="small ms-1">
                    Shop verification is pending admin review (Verification fee: RM <?= number_format((float)$shop['verification_fee'], 2) ?>). Approved products appear in the store once verified.
                </span>
            </div>
            <a href="<?= e(auth_url('seller_status.php')) ?>" class="btn btn-sm btn-outline-dark">Check status</a>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="section-heading">
        <div>
            <p class="eyebrow mb-1">Seller Centre</p>
            <h1 class="h3 fw-bold mb-0">Dashboard</h1>
        </div>
        <span class="small text-muted">Low-stock alert threshold: &le; <?= LOW_STOCK_THRESHOLD ?> units</span>
    </div>

    <!-- 4 KPI Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="kpi-label">Total Sales</div>
                <div class="kpi-value">RM <?= number_format((float)$salesStats['total_sales'], 2) ?></div>
                <div class="small text-muted mt-1">Gross paid order items</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card kpi-accent">
                <div class="kpi-label">Net Earnings</div>
                <div class="kpi-value text-success">RM <?= number_format((float)$salesStats['net_earnings'], 2) ?></div>
                <div class="small text-muted mt-1">After platform commission</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="kpi-label">Low Stock</div>
                <div class="kpi-value" id="kpi-low-stock-count">
                    <?= (int)$prodStats['low_stock_count'] ?> <?= (int)$prodStats['low_stock_count'] === 1 ? 'item' : 'items' ?>
                </div>
                <div class="small text-muted mt-1">Needs restocking (&le; <?= LOW_STOCK_THRESHOLD ?>)</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="kpi-card">
                <div class="kpi-label">MyProduct</div>
                <div class="kpi-value"><?= (int)$prodStats['total_products'] ?></div>
                <div class="d-flex flex-wrap gap-1 mt-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?= (int)$prodStats['approved_count'] ?> Approved</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><?= (int)$prodStats['pending_count'] ?> Pending</span>
                    <?php if ((int)$prodStats['rejected_count'] > 0): ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= (int)$prodStats['rejected_count'] ?> Rejected</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Low-Stock!! Section -->
    <section class="mb-4" aria-labelledby="low-stock-heading">
        <div class="alert alert-warning rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3"
             style="border-left: 4px solid #d97706;"
             role="alert">
            <div class="d-flex align-items-start gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="text-warning-emphasis flex-shrink-0 mt-1" viewBox="0 0 16 16" aria-hidden="true">
                    <path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>
                </svg>
                <div>
                    <h2 id="low-stock-heading" class="h6 fw-bold text-warning-emphasis mb-1">
                        Low-Stock Warning (<span id="low-stock-banner-count"><?= count($lowStockItems) ?> <?= count($lowStockItems) === 1 ? 'item' : 'items' ?></span>)
                    </h2>
                    <p class="small mb-0 text-warning-emphasis">
                        Stock has dropped to &le; <?= LOW_STOCK_THRESHOLD ?> units. Restock these items soon to avoid running out of stock.
                    </p>
                </div>
            </div>
            <a href="products.php" class="btn btn-sm btn-warning fw-semibold">Manage all products &rarr;</a>
        </div>

        <div class="seller-card">
            <div class="table-responsive">
                <table class="table seller-table mb-0" id="low-stock-table">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Stock</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody id="low-stock-tbody">
                        <?php if (empty($lowStockItems)): ?>
                            <tr id="low-stock-empty-row">
                                <td colspan="4" class="text-center text-muted py-4">
                                    All your products currently have more than <?= LOW_STOCK_THRESHOLD ?> units in stock.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($lowStockItems as $item): ?>
                                <?php
                                    $pid    = (int)$item['product_id'];
                                    $stock  = (int)$item['product_stock'];
                                    $status = (string)$item['product_status'];
                                ?>
                                <tr id="low-stock-row-<?= $pid ?>">
                                    <td class="fw-semibold"><?= e($item['product_name']) ?></td>
                                    <td>
                                        <span class="badge rounded-pill <?= $stock === 0 ? 'bg-danger text-white' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' ?>"
                                              id="stock-badge-<?= $pid ?>">
                                            <?= $stock ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill <?= productStatusBadgeClass($status) ?>">
                                            <?= e(ucfirst($status)) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button"
                                                class="btn btn-outline-forest btn-sm js-open-restock"
                                                data-product-id="<?= $pid ?>"
                                                data-product-name="<?= e($item['product_name']) ?>"
                                                data-current-stock="<?= $stock ?>">
                                            Restock
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Orders Section -->
    <section aria-labelledby="recent-orders-heading">
        <div class="section-heading">
            <div>
                <h2 id="recent-orders-heading" class="h5 fw-bold mb-0">Orders</h2>
                <p class="small text-muted mb-0">Recent customer orders containing your products.</p>
            </div>
            <a href="orders.php" class="text-link">View all seller orders &rarr;</a>
        </div>

        <div class="seller-card">
            <div class="table-responsive">
                <table class="table seller-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Order #</th>
                            <th scope="col">Date</th>
                            <th scope="col">Product | Qty</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    No orders received for your products yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentOrders as $order): ?>
                                <?php $oStatus = (string)$order['order_status']; ?>
                                <tr>
                                    <td class="fw-semibold">#<?= (int)$order['order_id'] ?></td>
                                    <td class="text-muted"><?= e($order['order_date']) ?></td>
                                    <td><?= e($order['items_summary']) ?></td>
                                    <td>
                                        <span class="badge rounded-pill <?= sellerOrderBadgeClass($oStatus) ?>">
                                            <?= e(orderStatusLabel($oStatus)) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<!-- Restock Modal (posts JSON directly to index.php) -->
<div class="modal fade" id="restockModal" tabindex="-1" aria-labelledby="restockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="restockForm" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold" id="restockModalLabel">Restock Product</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="restock-csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" id="restock-product-id" value="">

                <p class="mb-2">Product: <strong id="restock-product-name"></strong></p>
                <p class="small text-muted mb-3">Current stock: <strong id="restock-current-stock">0</strong> units (max total: 9,999)</p>

                <label for="restock-add-qty" class="form-label fw-semibold">Quantity to Add *</label>
                <input type="number"
                       class="form-control"
                       id="restock-add-qty"
                       min="1"
                       max="9999"
                       step="1"
                       value="10"
                       required>
                <div class="invalid-feedback" id="restock-error-text">
                    Please enter a whole number between 1 and 9,999.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-forest" id="restockSubmitBtn">Confirm Restock</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const LOW_STOCK_LIMIT = <?= LOW_STOCK_THRESHOLD ?>;
    const modalEl         = document.getElementById('restockModal');
    const restockModal    = modalEl ? new bootstrap.Modal(modalEl) : null;
    const restockForm     = document.getElementById('restockForm');
    const alertRegion     = document.getElementById('ajax-alert-region');
    const productIdInput  = document.getElementById('restock-product-id');
    const productNameEl   = document.getElementById('restock-product-name');
    const currentStockEl  = document.getElementById('restock-current-stock');
    const addQtyInput     = document.getElementById('restock-add-qty');
    const errorTextEl     = document.getElementById('restock-error-text');
    const submitBtn       = document.getElementById('restockSubmitBtn');
    const csrfInput       = document.getElementById('restock-csrf');

    function showBanner(type, message) {
        const wrapper = document.createElement('div');
        wrapper.className = `alert alert-${type} alert-dismissible fade show`;
        wrapper.setAttribute('role', 'alert');
        wrapper.textContent = message;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn-close';
        closeBtn.setAttribute('data-bs-dismiss', 'alert');
        closeBtn.setAttribute('aria-label', 'Close');
        wrapper.appendChild(closeBtn);

        alertRegion.innerHTML = '';
        alertRegion.appendChild(wrapper);
    }

    document.querySelectorAll('.js-open-restock').forEach((btn) => {
        btn.addEventListener('click', () => {
            addQtyInput.classList.remove('is-invalid');
            productIdInput.value       = btn.dataset.productId;
            productNameEl.textContent  = btn.dataset.productName;
            currentStockEl.textContent = btn.dataset.currentStock;
            addQtyInput.value          = '10';
            restockModal?.show();
        });
    });

    restockForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        addQtyInput.classList.remove('is-invalid');

        const productId    = Number.parseInt(productIdInput.value, 10);
        const addQty       = Number(addQtyInput.value);
        const currentStock = Number.parseInt(currentStockEl.textContent, 10) || 0;

        if (!Number.isInteger(addQty) || addQty < 1 || currentStock + addQty > 9999) {
            errorTextEl.textContent = `Enter a whole number >= 1 so total stock does not exceed 9,999 (current: ${currentStock}).`;
            addQtyInput.classList.add('is-invalid');
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Updating...';

        try {
            const response = await fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    csrf: csrfInput.value,
                    product_id: productId,
                    add_qty: addQty
                })
            });

            const data = await response.json();

            if (!response.ok || !data.ok) {
                throw new Error(data.error || 'Unable to restock product.');
            }

            // Update DOM without reloading
            const row = document.getElementById(`low-stock-row-${productId}`);
            if (row) {
                if (data.new_stock > LOW_STOCK_LIMIT) {
                    row.remove();
                    const tbody = document.getElementById('low-stock-tbody');
                    if (tbody && tbody.children.length === 0) {
                        const emptyTr = document.createElement('tr');
                        emptyTr.id = 'low-stock-empty-row';
                        emptyTr.innerHTML = `<td colspan="4" class="text-center text-muted py-4">All your products currently have more than ${LOW_STOCK_LIMIT} units in stock.</td>`;
                        tbody.appendChild(emptyTr);
                    }
                } else {
                    const badge = document.getElementById(`stock-badge-${productId}`);
                    const btn   = row.querySelector('.js-open-restock');
                    if (badge) {
                        badge.textContent = String(data.new_stock);
                        badge.className   = 'badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle';
                    }
                    if (btn) {
                        btn.dataset.currentStock = String(data.new_stock);
                    }
                }
            }

            const kpiCountEl    = document.getElementById('kpi-low-stock-count');
            const bannerCountEl = document.getElementById('low-stock-banner-count');
            if (typeof data.low_stock_count === 'number') {
                const label = `${data.low_stock_count} ${data.low_stock_count === 1 ? 'item' : 'items'}`;
                if (kpiCountEl) kpiCountEl.textContent = label;
                if (bannerCountEl) bannerCountEl.textContent = label;
            }

            restockModal?.hide();
            showBanner('success', data.message);
        } catch (err) {
            errorTextEl.textContent = err.message || 'Network or server error occurred.';
            addQtyInput.classList.add('is-invalid');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Confirm Restock';
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>