<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/audit.php';

// M6 access control: only approved sellers may access /seller/*
requireSeller();

$pdo      = db();
$user     = currentUser();
$userId   = (int)($user['user_id'] ?? 0);
$sellerId = (int)($user['seller_id'] ?? 0);

if ($sellerId <= 0) {
    denyAccess();
}

const PRODUCTS_PER_PAGE   = 8;
const LOW_STOCK_THRESHOLD = 10;

// -------------------------------------------------------------------------
// 1. Handle POST Actions (Deactivate/Reactivate & Delete) with PRG Pattern
// -------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $_SESSION['seller_flash'] = [
            'type'    => 'danger',
            'message' => 'Invalid or expired security token. Please try again.',
        ];
        header('Location: products.php');
        exit;
    }

    $action    = (string)($_POST['action'] ?? '');
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);

    if ($productId === false || $productId <= 0) {
        $_SESSION['seller_flash'] = [
            'type'    => 'danger',
            'message' => 'Invalid product selected.',
        ];
        header('Location: products.php');
        exit;
    }

    // Strict ownership check: product must belong to the logged-in seller_id
    $ownerStmt = $pdo->prepare(
        'SELECT product_id, product_name, product_available, image
         FROM products
         WHERE product_id = ? AND seller_id = ?
         LIMIT 1'
    );
    $ownerStmt->execute([$productId, $sellerId]);
    $targetProduct = $ownerStmt->fetch();

    if (!$targetProduct) {
        $_SESSION['seller_flash'] = [
            'type'    => 'danger',
            'message' => 'Access denied: product not found in your shop.',
        ];
        header('Location: products.php');
        exit;
    }

    if ($action === 'toggle_availability') {
        $oldAvail = (int)$targetProduct['product_available'];
        $newAvail = $oldAvail === 1 ? 0 : 1;

        try {
            $pdo->beginTransaction();

            $updStmt = $pdo->prepare(
                'UPDATE products
                 SET product_available = ?
                 WHERE product_id = ? AND seller_id = ?'
            );
            $updStmt->execute([$newAvail, $productId, $sellerId]);

            logAudit(
                $pdo,
                $userId,
                'product',
                $productId,
                'product_available',
                (string)$oldAvail,
                (string)$newAvail
            );

            $pdo->commit();

            $stateLabel = $newAvail === 1 ? 'reactivated' : 'deactivated';
            $_SESSION['seller_flash'] = [
                'type'    => 'success',
                'message' => sprintf('Product "%s" has been %s.', $targetProduct['product_name'], $stateLabel),
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[SarawakianRoots][seller/products:toggle] ' . $e->getMessage());
            $_SESSION['seller_flash'] = [
                'type'    => 'danger',
                'message' => 'Unable to update product availability right now.',
            ];
        }

        header('Location: products.php');
        exit;
    }

    if ($action === 'delete_product') {
        // Server-side business rule: product with past orders can only be deactivated
        $orderCountStmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
        $orderCountStmt->execute([$productId]);
        $pastOrders = (int)$orderCountStmt->fetchColumn();

        if ($pastOrders > 0) {
            $_SESSION['seller_flash'] = [
                'type'    => 'warning',
                'message' => sprintf(
                    'Cannot delete "%s" because it has %d past order item(s). Use Deactivate instead.',
                    $targetProduct['product_name'],
                    $pastOrders
                ),
            ];
            header('Location: products.php');
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Remove unpurchased items from active carts so FK constraint allows deletion
            $pdo->prepare('DELETE FROM cart_items WHERE product_id = ?')->execute([$productId]);

            $delStmt = $pdo->prepare('DELETE FROM products WHERE product_id = ? AND seller_id = ?');
            $delStmt->execute([$productId, $sellerId]);

            logAudit(
                $pdo,
                $userId,
                'product',
                $productId,
                'deleted',
                $targetProduct['product_name'],
                null
            );

            $pdo->commit();

            // Remove uploaded image file if stored locally in /uploads
            if (!empty($targetProduct['image'])) {
                $safeFile   = basename((string)$targetProduct['image']);
                $uploadPath = dirname(__DIR__) . '/uploads/' . $safeFile;
                if (is_file($uploadPath)) {
                    @unlink($uploadPath);
                }
            }

            $_SESSION['seller_flash'] = [
                'type'    => 'success',
                'message' => sprintf('Product "%s" has been permanently deleted.', $targetProduct['product_name']),
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[SarawakianRoots][seller/products:delete] ' . $e->getMessage());
            $_SESSION['seller_flash'] = [
                'type'    => 'danger',
                'message' => 'Unable to delete product. Please try deactivating it instead.',
            ];
        }

        header('Location: products.php');
        exit;
    }

    header('Location: products.php');
    exit;
}

// -------------------------------------------------------------------------
// 2. GET Request: Read Filters, Pagination & Query Seller's Products
// -------------------------------------------------------------------------
$flash = $_SESSION['seller_flash'] ?? null;
unset($_SESSION['seller_flash']);

// Fetch shop info for sub-nav consistency
$shopStmt = $pdo->prepare(
    'SELECT shop_name, shop_verified FROM seller_profiles WHERE seller_id = ? LIMIT 1'
);
$shopStmt->execute([$sellerId]);
$shop = $shopStmt->fetch() ?: [
    'shop_name'     => $user['shop_name'] ?? 'My Shop',
    'shop_verified' => 0,
];

// Sanitize filter inputs
$search       = trim((string)($_GET['q'] ?? ''));
$approval     = (string)($_GET['approval'] ?? 'all');
$availability = (string)($_GET['availability'] ?? 'all');
$page         = max(1, (int)($_GET['page'] ?? 1));

$allowedApprovals     = ['all', 'approved', 'pending', 'rejected'];
$allowedAvailabilities = ['all', 'active', 'inactive'];

if (!in_array($approval, $allowedApprovals, true)) {
    $approval = 'all';
}
if (!in_array($availability, $allowedAvailabilities, true)) {
    $availability = 'all';
}

// Build dynamic WHERE clause (positional ? placeholders for EMULATE_PREPARES=false compatibility)
$whereClauses = ['p.seller_id = ?'];
$params       = [$sellerId];

if ($search !== '') {
    $whereClauses[] = 'p.product_name LIKE ?';
    $params[]       = '%' . $search . '%';
}

if ($approval !== 'all') {
    $whereClauses[] = 'p.product_status = ?';
    $params[]       = $approval;
}

if ($availability === 'active') {
    $whereClauses[] = 'p.product_available = 1';
} elseif ($availability === 'inactive') {
    $whereClauses[] = 'p.product_available = 0';
}

$whereSql = implode(' AND ', $whereClauses);

// Total matching products count for pagination
$countSql  = "SELECT COUNT(*) FROM products p WHERE {$whereSql}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalMatching = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalMatching / PRODUCTS_PER_PAGE));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * PRODUCTS_PER_PAGE;

// Fetch paginated products with category name and past order_items count
$listSql = "
    SELECT
        p.product_id,
        p.product_name,
        p.product_price,
        p.product_stock,
        p.image,
        p.product_available,
        p.product_status,
        p.posted_at,
        c.name AS category_name,
        COUNT(oi.order_item_id) AS order_count
    FROM products p
    INNER JOIN categories c ON c.category_id = p.category_id
    LEFT JOIN order_items oi ON oi.product_id = p.product_id
    WHERE {$whereSql}
    GROUP BY
        p.product_id,
        p.product_name,
        p.product_price,
        p.product_stock,
        p.image,
        p.product_available,
        p.product_status,
        p.posted_at,
        c.name
    ORDER BY p.posted_at DESC, p.product_id DESC
    LIMIT ? OFFSET ?
";

$listStmt = $pdo->prepare($listSql);
$idx = 1;
foreach ($params as $val) {
    $listStmt->bindValue($idx++, $val);
}
$listStmt->bindValue($idx++, PRODUCTS_PER_PAGE, PDO::PARAM_INT);
$listStmt->bindValue($idx++, $offset, PDO::PARAM_INT);
$listStmt->execute();
$products = $listStmt->fetchAll();

// Helper to build pagination URLs preserving active search/filter query params
function productsPageUrl(int $targetPage, string $search, string $approval, string $availability): string
{
    $query = ['page' => $targetPage];
    if ($search !== '') {
        $query['q'] = $search;
    }
    if ($approval !== 'all') {
        $query['approval'] = $approval;
    }
    if ($availability !== 'all') {
        $query['availability'] = $availability;
    }
    return 'products.php?' . http_build_query($query);
}

function approvalBadgeClass(string $status): string
{
    return match ($status) {
        'approved' => 'bg-success-subtle text-success border border-success-subtle',
        'pending'  => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'rejected' => 'bg-danger-subtle text-danger border border-danger-subtle',
        default    => 'bg-light text-dark border',
    };
}

$hasActiveFilters = ($search !== '' || $approval !== 'all' || $availability !== 'all');

$basePath  = '..';
$pageTitle = 'My Products | Sarawakian Roots';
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
    .filter-bar {
        border: 1px solid var(--line);
        border-radius: 1rem;
        background: var(--cream);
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
        padding: .85rem 1rem;
        vertical-align: middle;
        border-color: var(--line);
    }
    .prod-thumb {
        width: 52px;
        height: 52px;
        border-radius: .65rem;
        object-fit: cover;
        border: 1px solid var(--line);
        background: var(--cream);
    }
    .prod-thumb-fallback {
        width: 52px;
        height: 52px;
        border-radius: .65rem;
        border: 1px solid var(--line);
        background: linear-gradient(140deg, #f6e1d1, #e0ebd9);
        color: var(--forest);
        font-size: .72rem;
        font-weight: 700;
        display: grid;
        place-items: center;
        text-transform: uppercase;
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
            <a class="seller-tab active" href="products.php" aria-current="page">My Products</a>
            <a class="seller-tab" href="orders.php">Seller Orders</a>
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
    <!-- Flash Message -->
    <?php if (is_array($flash) && !empty($flash['message'])): ?>
        <div class="alert alert-<?= e($flash['type'] ?? 'info') ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Heading + Add New Product Button (matches wireframe) -->
    <div class="section-heading">
        <div>
            <p class="eyebrow mb-1">Seller Centre</p>
            <h1 class="h3 fw-bold mb-0">My Products</h1>
        </div>
        <a href="product-form.php" class="btn btn-forest">+ Add New Product</a>
    </div>

    <!-- Search & Filter Bar (matches wireframe: Search product name... | Approval | Availability | Filter) -->
    <form method="get" action="products.php" class="filter-bar mb-4" role="search">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label for="filter-q" class="form-label small fw-semibold mb-1">Product Name</label>
                <input type="search"
                       class="form-control"
                       id="filter-q"
                       name="q"
                       value="<?= e($search) ?>"
                       placeholder="Search product name...">
            </div>
            <div class="col-6 col-md-3">
                <label for="filter-approval" class="form-label small fw-semibold mb-1">Approval</label>
                <select class="form-select" id="filter-approval" name="approval">
                    <option value="all" <?= $approval === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="approved" <?= $approval === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="pending" <?= $approval === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="rejected" <?= $approval === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filter-availability" class="form-label small fw-semibold mb-1">Availability</label>
                <select class="form-select" id="filter-availability" name="availability">
                    <option value="all" <?= $availability === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="active" <?= $availability === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $availability === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark w-100">Filter</button>
                <?php if ($hasActiveFilters): ?>
                    <a href="products.php" class="btn btn-outline-secondary" title="Clear filters">Reset</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- Results Summary -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <p class="small text-muted mb-0">
            Showing <strong><?= count($products) ?></strong> of <strong><?= $totalMatching ?></strong> product(s)
            (Page <?= $page ?> of <?= $totalPages ?>)
        </p>
    </div>

    <!-- Products Table (Img | Product | Price (RM) | Stock | Approval | Avail | Actions) -->
    <div class="seller-card mb-3">
        <div class="table-responsive">
            <table class="table seller-table mb-0">
                <thead>
                    <tr>
                        <th scope="col">Img</th>
                        <th scope="col">Product</th>
                        <th scope="col">Price (RM)</th>
                        <th scope="col">Stock</th>
                        <th scope="col">Approval</th>
                        <th scope="col">Avail</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <?php if ($hasActiveFilters): ?>
                                    No products matched your current search or filter criteria.
                                    <div class="mt-2">
                                        <a href="products.php" class="btn btn-sm btn-outline-dark">Clear filters</a>
                                    </div>
                                <?php else: ?>
                                    You have not listed any products yet.
                                    <div class="mt-2">
                                        <a href="product-form.php" class="btn btn-sm btn-forest">+ Add your first product</a>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $prod): ?>
                            <?php
                                $pid        = (int)$prod['product_id'];
                                $stock      = (int)$prod['product_stock'];
                                $isAvail    = (int)$prod['product_available'] === 1;
                                $status     = (string)$prod['product_status'];
                                $orderCount = (int)$prod['order_count'];
                                $imgFile    = !empty($prod['image']) ? basename((string)$prod['image']) : '';
                                $imgDisk    = $imgFile !== '' ? dirname(__DIR__) . '/uploads/' . $imgFile : '';
                                $hasImage   = $imgFile !== '' && is_file($imgDisk);
                            ?>
                            <tr>
                                <td>
                                    <?php if ($hasImage): ?>
                                        <img src="../uploads/<?= e($imgFile) ?>"
                                             alt="<?= e($prod['product_name']) ?>"
                                             class="prod-thumb">
                                    <?php else: ?>
                                        <div class="prod-thumb-fallback" aria-label="No image uploaded">IMG</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($prod['product_name']) ?></div>
                                    <div class="small text-muted"><?= e($prod['category_name']) ?></div>
                                </td>
                                <td class="fw-semibold">
                                    <?= number_format((float)$prod['product_price'], 2) ?>
                                </td>
                                <td>
                                    <?php if ($stock === 0): ?>
                                        <span class="badge rounded-pill bg-danger text-white">0</span>
                                    <?php elseif ($stock <= LOW_STOCK_THRESHOLD): ?>
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            <?= $stock ?>
                                        </span>
                                    <?php else: ?>
                                        <span><?= $stock ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge rounded-pill <?= approvalBadgeClass($status) ?>">
                                        <?= e(ucfirst($status)) ?>
                                    </span>
                                    <?php if ($status === 'rejected'): ?>
                                        <div class="small text-danger mt-1">Rejected by admin</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isAvail): ?>
                                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        <!-- Edit -->
                                        <a href="product-form.php?id=<?= $pid ?>"
                                           class="btn btn-outline-forest btn-sm">
                                            Edit
                                        </a>

                                        <!-- Deactivate / Reactivate -->
                                        <form method="post" action="products.php" class="m-0">
                                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="toggle_availability">
                                            <input type="hidden" name="product_id" value="<?= $pid ?>">
                                            <?php if ($isAvail): ?>
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                    Deactivate
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-outline-success btn-sm">
                                                    Reactivate
                                                </button>
                                            <?php endif; ?>
                                        </form>

                                        <!-- Delete (ONLY shown if 0 past order_items per M6 rule) -->
                                        <?php if ($orderCount === 0): ?>
                                            <form method="post"
                                                  action="products.php"
                                                  class="m-0"
                                                  onsubmit="return confirm('Permanently delete &quot;<?= e($prod['product_name']) ?>&quot;? This action cannot be undone.');">
                                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                    Delete
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Wireframe Business Rule Footnote -->
    <p class="small text-muted mb-4">
        *Note: &ldquo;Delete&rdquo; only appears if a product has 0 past order items; products with past orders only allow &ldquo;Deactivate / Reactivate&rdquo;.
    </p>

    <!-- Pagination (< Prev | 1 | 2 | Next >) -->
    <?php if ($totalPages > 1): ?>
        <nav aria-label="My Products pagination" class="d-flex justify-content-end">
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link"
                       href="<?= $page > 1 ? e(productsPageUrl($page - 1, $search, $approval, $availability)) : '#' ?>"
                       aria-label="Previous page">&lsaquo; Prev</a>
                </li>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>>
                        <a class="page-link" href="<?= e(productsPageUrl($p, $search, $approval, $availability)) ?>">
                            <?= $p ?>
                        </a>
                    </li>
                <?php endfor; ?>

                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link"
                       href="<?= $page < $totalPages ? e(productsPageUrl($page + 1, $search, $approval, $availability)) : '#' ?>"
                       aria-label="Next page">Next &rsaquo;</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>