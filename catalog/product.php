<?php
require_once __DIR__ . '/_data.php';
$basePath = '..';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$product = $id ? catalogueProduct($id) : null;
if (!$product) {
    http_response_code(404);
}
$pageTitle = ($product ? $product['product_name'] : 'Product not found') . ' | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
?>
<main id="main-content" class="container py-4 py-lg-5">
    <?php if (!$product): ?>
        <div class="empty-state"><h1 class="h4">Product not found</h1><p class="text-secondary">This product is unavailable.</p><a class="btn btn-dark" href="./">Back to shop</a></div>
    <?php else:
        $image = catalogueImage($product['image']);
        $stock = (int)$product['product_stock'];
        $ownProduct = (int)(currentUser()['user_id'] ?? 0) === (int)$product['seller_user_id'];
    ?>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb small"><li class="breadcrumb-item"><a href="../">Home</a></li><li class="breadcrumb-item"><a href="./">Shop</a></li><li class="breadcrumb-item active"><?= e($product['product_name']) ?></li></ol></nav>
        <div class="row g-4 g-lg-5 align-items-start mt-1">
            <div class="col-lg-6">
                <div class="detail-art green overflow-hidden">
                    <?php if ($image): ?>
                        <img class="img-fluid" src="<?= e($image) ?>" alt="<?= e($product['product_name']) ?>">
                    <?php else: ?>
                        <span aria-hidden="true"><?= catalogueSymbol($product['category_name']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <p class="eyebrow"><?= e($product['category_name']) ?></p>
                <h1 class="display-6 fw-bold"><?= e($product['product_name']) ?></h1>
                <p class="h4 mt-3">RM <?= number_format((float)$product['product_price'], 2) ?></p>
                <p class="text-secondary mt-4"><?= nl2br(e($product['description'] ?? '')) ?></p>
                <div class="seller-note my-4">
                    <span class="seller-avatar" aria-hidden="true">SR</span>
                    <div>Sold by <a class="fw-bold" href="<?= e(app_url('shops/shop.php?id=' . (int)$product['seller_id'])) ?>"><?= e($product['shop_name']) ?></a></div>
                </div>
                <p class="small fw-semibold <?= $stock > 0 ? 'text-success' : 'text-secondary' ?>"><?= $stock > 0 ? $stock . ' in stock' : 'Out of stock' ?></p>
                <?php if ($stock > 0 && !$ownProduct && isLoggedIn()): ?>
                    <form action="<?= e(app_url('cart/cart-action.php')) ?>" method="post" class="d-flex flex-wrap gap-2 mt-3">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                        <label class="visually-hidden" for="quantity">Quantity</label>
                        <input id="quantity" class="form-control quantity-input" type="number" name="quantity" value="1" min="1" max="<?= $stock ?>" required>
                        <button class="btn btn-dark flex-grow-1" type="submit">Add to cart</button>
                    </form>
                <?php elseif ($stock > 0 && !$ownProduct): ?>
                    <a class="btn btn-dark" href="<?= e(auth_url('login.php') . '?redirect=' . rawurlencode(app_url('catalog/product.php?id=' . $id))) ?>">Sign in to add to cart</a>
                <?php elseif ($ownProduct): ?>
                    <p class="text-secondary">This product belongs to your shop.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

