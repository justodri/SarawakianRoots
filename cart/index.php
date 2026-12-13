<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireLogin();

$user_id = (int)currentUser()['user_id'];

$sql = "SELECT ci.cart_item_id, ci.quantity,
               p.product_id, p.product_name, p.product_price, p.product_stock, p.product_available,
               s.shop_name
        FROM carts c
        JOIN cart_items ci ON ci.cart_id = c.cart_id
        JOIN products p ON p.product_id = ci.product_id
        JOIN seller_profiles s ON s.seller_id = p.seller_id
        WHERE c.user_id = ?
        ORDER BY s.shop_name ASC, ci.cart_item_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$subtotal    = 0.0;
$total_items = 0;
$has_invalid = false;

$basePath  = '..';
$pageTitle = 'Shopping Cart | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
?>

<main id="main-content" class="container py-4 py-lg-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Shopping Cart</h1>
        <a href="../catalog/" class="btn btn-outline-dark btn-sm">Continue Shopping</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Item added to your cart.</div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Cart updated.</div>
    <?php elseif (isset($_GET['err'])): ?>
        <div class="alert alert-danger">
            <?php
            if ($_GET['err'] === 'own_product') {
                echo "You cannot add your own product to your cart.";
            } elseif ($_GET['err'] === 'out_of_stock') {
                echo "Sorry, this product is out of stock.";
            } elseif ($_GET['err'] === 'unavailable') {
                echo "This product is no longer available.";
            } else {
                echo "Could not update your cart. Please try again.";
            }
            ?>
        </div>
    <?php endif; ?>

    <?php if ($result->num_rows === 0): ?>
        <div class="card shadow-sm text-center p-5">
            <h2 class="h5 mb-2">Your cart is empty</h2>
            <p class="text-muted mb-4">Explore local crafts, pepper, kek lapis, and Sarawak produce.</p>
            <div>
                <a href="../catalog/" class="btn btn-dark">Browse Products</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-end">Price</th>
                                    <th style="width: 150px;">Quantity</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <?php
                                    $price      = (float)$row['product_price'];
                                    $qty        = (int)$row['quantity'];
                                    $stock      = (int)$row['product_stock'];
                                    $line_total = $price * $qty;

                                    $out_of_stock = ($row['product_available'] == 0 || $stock < $qty);
                                    if ($out_of_stock) {
                                        $has_invalid = true;
                                    }

                                    $subtotal    += $line_total;
                                    $total_items += $qty;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= e($row['product_name']) ?></div>
                                            <div class="small text-muted">Shop: <?= e($row['shop_name']) ?></div>
                                            <?php if ($out_of_stock): ?>
                                                <span class="badge text-bg-danger mt-1">Insufficient stock (<?= $stock ?> left)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">RM <?= number_format($price, 2) ?></td>
                                        <td>
                                            <form method="post" action="cart-action.php" class="d-flex gap-1">
                                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="cart_item_id" value="<?= (int)$row['cart_item_id'] ?>">
                                                <input type="number" name="quantity" class="form-control form-control-sm"
                                                       min="1" max="<?= max(1, $stock) ?>" value="<?= $qty ?>">
                                                <button type="submit" name="action" value="update" class="btn btn-outline-secondary btn-sm">Set</button>
                                            </form>
                                        </td>
                                        <td class="text-end fw-semibold">RM <?= number_format($line_total, 2) ?></td>
                                        <td class="text-end">
                                            <form method="post" action="cart-action.php">
                                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="cart_item_id" value="<?= (int)$row['cart_item_id'] ?>">
                                                <button type="submit" name="action" value="remove" class="btn btn-link text-danger btn-sm p-0">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Order Summary</h2>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Items (<?= $total_items ?>)</span>
                            <span>RM <?= number_format($subtotal, 2) ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                            <span>Subtotal</span>
                            <span>RM <?= number_format($subtotal, 2) ?></span>
                        </div>
                        <?php if ($has_invalid): ?>
                            <button class="btn btn-secondary w-100" disabled>Fix stock issues to checkout</button>
                        <?php else: ?>
                            <a href="../checkout/" class="btn btn-dark w-100">Proceed to Checkout</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php
$stmt->close();
require __DIR__ . '/../includes/footer.php';
?>