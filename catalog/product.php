<?php
$basePath = '..';
$items = [
    1 => ['name' => 'Kek Lapis Sarawak', 'category' => 'Traditional food', 'price' => '38.00', 'symbol' => '🍰', 'tone' => 'warm', 'description' => 'A colourful layered cake inspired by Sarawak celebrations. Sample description for the catalogue wireframe; replace with the seller’s approved product information.'],
    2 => ['name' => 'Sarawak Black Pepper', 'category' => 'Pantry staples', 'price' => '18.00', 'symbol' => '🌿', 'tone' => 'green', 'description' => 'A locally grown Sarawak pantry staple. Sample description for the catalogue wireframe; replace with the seller’s approved product information.'],
    3 => ['name' => 'Handwoven Beadwork', 'category' => 'Handicrafts', 'price' => '45.00', 'symbol' => '🧵', 'tone' => 'rose', 'description' => 'Handmade beadwork from a local Sarawak maker. Sample description for the catalogue wireframe; replace with the seller’s approved product information.'],
    4 => ['name' => 'Laksa Sarawak Paste', 'category' => 'Traditional food', 'price' => '16.00', 'symbol' => '🍜', 'tone' => 'warm', 'description' => 'A sample listing for a Sarawak favourite. Replace this placeholder with the seller’s approved ingredients and product information.'],
    5 => ['name' => 'Pua Kumbu Inspired Pouch', 'category' => 'Handicrafts', 'price' => '32.00', 'symbol' => '👜', 'tone' => 'rose', 'description' => 'A sample listing for a locally made pouch. Replace this placeholder with the maker’s approved product information.'],
    6 => ['name' => 'Gula Apong', 'category' => 'Pantry staples', 'price' => '14.00', 'symbol' => '🍯', 'tone' => 'green', 'description' => 'A sample listing for locally sourced gula apong. Replace this placeholder with the seller’s approved product information.'],
];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 1;
$product = $items[$id] ?? null;
$pageTitle = $product ? $product['name'] . ' | Sarawakian Roots' : 'Product not found | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
?>
<main id="main-content" class="container py-4 py-lg-5">
    <?php if (!$product): ?>
        <div class="empty-state"><span aria-hidden="true">🧺</span><h1 class="h4">Product not found</h1><p class="text-secondary">This sample product is not in the wireframe data.</p><a class="btn btn-dark" href="./">Back to shop</a></div>
    <?php else: ?>
        <nav aria-label="Breadcrumb"><ol class="breadcrumb small"><li class="breadcrumb-item"><a href="../">Home</a></li><li class="breadcrumb-item"><a href="./">Shop</a></li><li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></li></ol></nav>
        <div class="row g-4 g-lg-5 align-items-start mt-1">
            <div class="col-lg-6"><div class="detail-art <?= htmlspecialchars($product['tone'], ENT_QUOTES, 'UTF-8') ?>" role="img" aria-label="Sample image placeholder for <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"><span><?= $product['symbol'] ?></span><small>Product image</small></div></div>
            <div class="col-lg-6"><p class="eyebrow"><?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?></p><h1 class="display-6 fw-bold"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></h1><p class="h4 fw-semibold mt-3">RM <?= htmlspecialchars($product['price'], ENT_QUOTES, 'UTF-8') ?></p><p class="text-secondary mt-4"><?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?></p><div class="seller-note my-4"><span class="seller-avatar">SR</span><div><strong>Local Sarawak seller</strong><div class="small text-secondary">Seller profile details will come from the database.</div></div></div><p class="small text-success fw-semibold">In stock <span class="text-secondary fw-normal">(sample availability)</span></p><form action="../cart/cart-action.php" method="post" class="d-flex flex-wrap gap-2 mt-3"><label class="visually-hidden" for="quantity">Quantity</label><input id="quantity" class="form-control quantity-input" type="number" name="quantity" value="1" min="1" max="10"><input type="hidden" name="product_id" value="<?= (int)$id ?>"><button class="btn btn-dark flex-grow-1" type="submit">Add to cart</button></form><p class="small text-secondary mt-3 mb-0">Cart action is a placeholder until M4 confirms its endpoint and fields.</p></div>
        </div>
        <section class="detail-description mt-5"><h2 class="h4 fw-bold">About this product</h2><p class="text-secondary mb-0"><?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?></p></section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
