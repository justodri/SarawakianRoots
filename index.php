<?php
$basePath = '.';
$pageTitle = 'Sarawakian Roots | Discover local';
require __DIR__ . '/includes/header.php';
$featured = [
    ['name' => 'Kek Lapis Sarawak', 'category' => 'Traditional food', 'price' => 'RM 38.00', 'symbol' => '🍰', 'tone' => 'warm'],
    ['name' => 'Sarawak Black Pepper', 'category' => 'Pantry staples', 'price' => 'RM 18.00', 'symbol' => '🌿', 'tone' => 'green'],
    ['name' => 'Handwoven Beadwork', 'category' => 'Handicrafts', 'price' => 'RM 45.00', 'symbol' => '🧵', 'tone' => 'rose'],
];
?>
<main id="main-content">
    <section class="hero-section">
        <div class="container py-5 py-lg-6">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <p class="eyebrow">Made in Sarawak</p>
                    <h1 class="display-4 fw-bold">Find something <span>local</span>.</h1>
                    <p class="lead text-secondary col-xl-10">Explore the flavours, craft and creativity of Sarawak, all in one place.</p>
                    <a class="btn btn-dark btn-lg mt-2" href="catalog/">Browse the collection <span aria-hidden="true">→</span></a>
                </div>
                <div class="col-lg-5"><div class="hero-art" role="img" aria-label="Illustration of Sarawak-inspired food and crafts"><span>🍍</span><span>🧺</span><span>🌺</span><small>Stories made close to home</small></div></div>
            </div>
        </div>
    </section>
    <section class="container py-5">
        <div class="section-heading"><div><p class="eyebrow mb-1">Browse by category</p><h2 class="h3 fw-bold">A little bit of Sarawak</h2></div><a class="text-link" href="catalog/">View all products →</a></div>
        <div class="row g-3">
            <div class="col-6 col-lg-3"><a class="category-tile tile-food" href="catalog/?category=food"><span>🍲</span><strong>Traditional food</strong></a></div>
            <div class="col-6 col-lg-3"><a class="category-tile tile-craft" href="catalog/?category=craft"><span>🧶</span><strong>Handicrafts</strong></a></div>
            <div class="col-6 col-lg-3"><a class="category-tile tile-souvenir" href="catalog/?category=souvenir"><span>🎁</span><strong>Souvenirs</strong></a></div>
            <div class="col-6 col-lg-3"><a class="category-tile tile-pantry" href="catalog/?category=pantry"><span>🌶️</span><strong>Pantry staples</strong></a></div>
        </div>
    </section>
    <section class="container pb-4">
        <div class="section-heading"><div><p class="eyebrow mb-1">Handpicked for you</p><h2 class="h3 fw-bold">Featured finds</h2></div><a class="text-link" href="catalog/">Shop all →</a></div>
        <div class="row g-4">
            <?php foreach ($featured as $i => $item): ?>
                <div class="col-sm-6 col-lg-4">
                    <article class="product-card h-100">
                        <a class="product-art <?= htmlspecialchars($item['tone'], ENT_QUOTES, 'UTF-8') ?>" href="catalog/product.php?id=<?= $i + 1 ?>" aria-label="View <?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>"><span><?= $item['symbol'] ?></span></a>
                        <div class="p-3"><p class="product-category"><?= htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8') ?></p><div class="d-flex justify-content-between gap-2"><h3 class="h6 fw-semibold"><a class="plain-link" href="catalog/product.php?id=<?= $i + 1 ?>"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></a></h3><strong class="text-nowrap"><?= htmlspecialchars($item['price'], ENT_QUOTES, 'UTF-8') ?></strong></div><p class="small text-secondary mb-0">Local Sarawak seller</p></div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="container py-5"><div class="seller-banner p-4 p-lg-5"><div><p class="eyebrow mb-1">Are you a maker?</p><h2 class="h3 fw-bold">Bring your work to more people.</h2><p class="mb-0 text-secondary">Share your products with shoppers looking for local Sarawak finds.</p></div><a class="btn btn-outline-dark" href="auth/become-seller.php">Meet the seller community</a></div></section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
