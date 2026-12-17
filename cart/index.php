<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/guest_cart.php';

$isGuest = !isLoggedIn();
if (!$isGuest) {
    requireLogin();
}
$user_id = $isGuest ? 0 : (int)currentUser()['user_id'];

if ($isGuest) {
    $items = guestCartItems();
} else {
    $pdo  = db();
    $stmt = $pdo->prepare(
        "SELECT ci.cart_item_id, ci.quantity,
                p.product_id, p.product_name, p.product_price, p.product_stock,
                p.product_available, p.product_status,
                s.shop_name, s.verification_status
         FROM carts c
         JOIN cart_items ci ON ci.cart_id = c.cart_id
         JOIN products p ON p.product_id = ci.product_id
         JOIN seller_profiles s ON s.seller_id = p.seller_id
         WHERE c.user_id = ?
         ORDER BY s.shop_name ASC, ci.cart_item_id DESC"
    );
    $stmt->execute([$user_id]);
    $items = $stmt->fetchAll();
}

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

    <?php if ($isGuest && !empty($items)): ?>
        <div class="alert alert-info">You're shopping as a guest. Log in at checkout and your cart comes with you.</div>
    <?php endif; ?>

    <div id="cart-feedback">
        <?php if (!empty($_SESSION['cart_merged'])): ?>
            <div class="alert alert-success">
                <?= (int)$_SESSION['cart_merged'] ?> item(s) from your guest cart were moved to your account.
            </div>
            <?php unset($_SESSION['cart_merged']); ?>
        <?php endif; ?>

        <?php if (isset($_GET['added'])): ?>
            <div class="alert alert-success">Item added to your cart.</div>
        <?php elseif (isset($_GET['updated'])): ?>
            <div class="alert alert-success">Cart updated.</div>
        <?php elseif (isset($_GET['removed'])): ?>
            <div class="alert alert-success">Item removed from your cart.</div>
        <?php elseif (isset($_GET['err'])): ?>
            <div class="alert alert-danger">
                <?php
                $err = $_GET['err'];
                if ($err === 'own_product') {
                    echo 'You cannot add your own product to your cart.';
                } elseif ($err === 'out_of_stock') {
                    echo 'Sorry, this product is out of stock.';
                } elseif ($err === 'exceeds_stock') {
                    $max = (int)($_GET['max'] ?? 0);
                    echo $max > 0
                        ? "Requested quantity exceeds available stock ({$max} left)."
                        : 'Requested quantity exceeds available stock.';
                } elseif ($err === 'invalid_qty') {
                    echo 'Quantity must be at least 1.';
                } elseif ($err === 'unavailable') {
                    echo 'This product is unavailable or pending admin approval.';
                } else {
                    echo 'Could not update your cart. Please try again.';
                }
                ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="cart-empty-state" class="card shadow-sm text-center p-5 <?= empty($items) ? '' : 'd-none' ?>">
        <h2 class="h5 mb-2">Your cart is empty</h2>
        <p class="text-muted mb-4">Explore local crafts, pepper, kek lapis, and Sarawak produce.</p>
        <div>
            <a href="../catalog/" class="btn btn-dark">Browse Products</a>
        </div>
    </div>

    <?php if (!empty($items)): ?>
        <div id="cart-content" class="row g-4"
             data-guest="<?= $isGuest ? '1' : '0' ?>"
             data-csrf="<?= e(csrf_token()) ?>"
             data-api="<?= e(app_url('api/cart.php')) ?>">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-end">Price</th>
                                    <th style="width: 170px;">Quantity</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="cart-items-body">
                                <?php foreach ($items as $row): ?>
                                    <?php
                                    $item_id    = (int)$row['cart_item_id'];
                                    $price      = (float)$row['product_price'];
                                    $qty        = (int)$row['quantity'];
                                    $stock      = (int)$row['product_stock'];
                                    $line_total = $price * $qty;

                                    $is_unapproved = ((int)$row['product_available'] !== 1)
                                        || (isset($row['product_status']) && $row['product_status'] !== 'approved')
                                        || (isset($row['verification_status']) && $row['verification_status'] !== 'approved');
                                    $stock_issue   = (!$is_unapproved && $stock < $qty);

                                    if ($is_unapproved || $stock_issue) {
                                        $has_invalid = true;
                                    }

                                    $subtotal    += $line_total;
                                    $total_items += $qty;
                                    ?>
                                    <tr data-item-id="<?= $item_id ?>">
                                        <td>
                                            <a href="<?= e(app_url('catalog/product.php?id=' . (int)$row['product_id'])) ?>" class="fw-semibold text-decoration-none text-dark">
                                                <?= e($row['product_name']) ?>
                                            </a>
                                            <div class="small text-muted">Shop: <?= e($row['shop_name']) ?></div>
                                            <?php if ($is_unapproved): ?>
                                                <span class="badge text-bg-danger mt-1">Product unavailable</span>
                                            <?php elseif ($stock_issue): ?>
                                                <span class="badge text-bg-danger mt-1">Insufficient stock (<?= $stock ?> left)</span>
                                            <?php else: ?>
                                                <div class="small text-muted"><?= $stock ?> in stock</div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">RM <?= number_format($price, 2) ?></td>
                                        <td>
                                            <form method="post" action="cart-action.php" class="d-flex gap-1 js-cart-update-form">
                                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="cart_item_id" value="<?= $item_id ?>">
                                                <input type="hidden" name="product_id" value="<?= (int)$row['product_id'] ?>">
                                                <input type="number" name="quantity" class="form-control form-control-sm js-qty-input"
                                                       min="1" max="<?= max(1, $stock) ?>" value="<?= $qty ?>" required>
                                                <button type="submit" name="action" value="update" class="btn btn-outline-secondary btn-sm">Set</button>
                                            </form>
                                        </td>
                                        <td class="text-end fw-semibold js-line-total">RM <?= number_format($line_total, 2) ?></td>
                                        <td class="text-end">
                                            <form method="post" action="cart-action.php" class="js-cart-remove-form">
                                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                                <input type="hidden" name="cart_item_id" value="<?= $item_id ?>">
                                                <input type="hidden" name="product_id" value="<?= (int)$row['product_id'] ?>">
                                                <button type="submit" name="action" value="remove" class="btn btn-link text-danger btn-sm p-0">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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
                            <span class="text-muted">Items (<span id="summary-total-items"><?= $total_items ?></span>)</span>
                            <span id="summary-items-subtotal">RM <?= number_format($subtotal, 2) ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
                            <span>Subtotal</span>
                            <span id="summary-subtotal">RM <?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div id="checkout-cta">
                            <?php if ($has_invalid): ?>
                                <button class="btn btn-secondary w-100" disabled>Fix item issues to checkout</button>
                            <?php elseif ($isGuest): ?>
                                <a href="<?= e(auth_url('login.php') . '?redirect=' . rawurlencode(app_url('checkout/'))) ?>" class="btn btn-dark w-100">Log in to checkout</a>
                                <p class="small text-muted text-center mt-2 mb-0">New here? <a href="<?= e(auth_url('register.php')) ?>">Create an account</a></p>
                            <?php else: ?>
                                <a href="../checkout/" class="btn btn-dark w-100">Proceed to Checkout</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<script>
(() => {
    const container = document.getElementById('cart-content');
    if (!container) return;

    const isGuest  = container.dataset.guest === '1';
    const apiUrl   = container.dataset.api;
    const csrf     = container.dataset.csrf;
    const feedback = document.getElementById('cart-feedback');

    // Custom tooltip bubble text when quantity < 1 or empty
    container.addEventListener('invalid', (event) => {
        const input = event.target.closest('.js-qty-input');
        if (!input) return;
        if (input.validity.rangeUnderflow || input.validity.valueMissing) {
            input.setCustomValidity('Quantity must be at least 1.');
        }
    }, true);

    container.addEventListener('input', (event) => {
        const input = event.target.closest('.js-qty-input');
        if (input) input.setCustomValidity('');
    });

    if (isGuest) return;

    function showFeedback(message, type = 'success') {
        feedback.innerHTML = '';
        const div = document.createElement('div');
        div.className = `alert alert-${type}`;
        div.textContent = message;
        feedback.appendChild(div);
    }

    function formatRM(value) {
        return 'RM ' + Number(value).toFixed(2);
    }

    function updateSummary(data) {
        if (data.item_count === 0) {
            container.classList.add('d-none');
            document.getElementById('cart-empty-state').classList.remove('d-none');
            return;
        }
        document.getElementById('summary-total-items').textContent = data.total_items;
        document.getElementById('summary-items-subtotal').textContent = formatRM(data.subtotal);
        document.getElementById('summary-subtotal').textContent = formatRM(data.subtotal);

        const cta = document.getElementById('checkout-cta');
        if (data.has_invalid) {
            cta.innerHTML = '<button class="btn btn-secondary w-100" disabled>Fix item issues to checkout</button>';
        } else {
            cta.innerHTML = '<a href="../checkout/" class="btn btn-dark w-100">Proceed to Checkout</a>';
        }
    }

    async function callCartApi(payload) {
        const res = await fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': csrf
            },
            body: JSON.stringify(Object.assign({ csrf }, payload))
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            throw new Error(data.error || 'Could not update cart.');
        }
        return data;
    }

    container.addEventListener('submit', async (event) => {
        const updateForm = event.target.closest('.js-cart-update-form');
        const removeForm = event.target.closest('.js-cart-remove-form');
        if (!updateForm && !removeForm) return;

        event.preventDefault();

        if (updateForm) {
            const itemId   = Number(updateForm.querySelector('[name="cart_item_id"]').value);
            const qtyInput = updateForm.querySelector('.js-qty-input');
            const quantity = Number(qtyInput.value);

            if (!Number.isInteger(quantity) || quantity < 1) {
                showFeedback('Quantity must be at least 1.', 'danger');
                return;
            }

            try {
                const data = await callCartApi({ action: 'update', cart_item_id: itemId, quantity });
                const row = container.querySelector(`tr[data-item-id="${itemId}"]`);
                if (row && data.line_total !== undefined) {
                    row.querySelector('.js-line-total').textContent = formatRM(data.line_total);
                }
                updateSummary(data);
                showFeedback(data.message || 'Cart updated.', 'success');
            } catch (err) {
                showFeedback(err.message, 'danger');
            }
        }

        if (removeForm) {
            const itemId = Number(removeForm.querySelector('[name="cart_item_id"]').value);
            try {
                const data = await callCartApi({ action: 'remove', cart_item_id: itemId });
                const row = container.querySelector(`tr[data-item-id="${itemId}"]`);
                if (row) row.remove();
                updateSummary(data);
                showFeedback(data.message || 'Item removed.', 'success');
            } catch (err) {
                showFeedback(err.message, 'danger');
            }
        }
    });
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>