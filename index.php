<?php
require_once __DIR__ . '/catalog/_data.php';
require_once __DIR__ . '/catalog/_view.php';
$basePath = '.';
$pageTitle = 'Sarawakian Roots | Discover local';
[$categories, $sellers] = catalogueOptions();
$all = catalogueSearch(catalogueFilters([]));
$featured = array_slice($all['products'], 0, 3);
require __DIR__ . '/includes/header.php';
?>
<main id="main-content">
    <section class="hero-section">
        <div class="container py-5 py-lg-6">
            <div class="row align-items-center g-4">
                <div class="col-lg-7">
                    <p class="eyebrow">Made in Sarawak</p>
                    <h1 class="display-4 fw-bold">Find something <span>local</span>.</h1>
                    <p class="lead text-secondary col-xl-10">Explore the flavours, craft and creativity of Sarawak, all in one place.</p>
                    <a class="btn btn-dark btn-lg mt-2" href="catalog/">Browse the collection <span class="arrow" aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="col-lg-5"><div class="hero-art" aria-hidden="true"><span>&#127821;</span><span>&#129530;</span><span>&#127802;</span><small>Stories made close to home</small></div></div>
            </div>
        </div>
    </section>
    <section class="stats-strip" aria-label="Sarawakian Roots at a glance">
        <div class="container"><div class="row">
            <div class="col-4 stat"><strong><?= (int)$all['total'] ?></strong><span>Local products</span></div>
            <div class="col-4 stat"><strong><?= count($sellers) ?></strong><span>Local sellers</span></div>
            <div class="col-4 stat"><strong><?= count($categories) ?></strong><span>Categories</span></div>
        </div></div>
    </section>
    <section class="container py-5">
        <div class="section-heading"><div><p class="eyebrow mb-1">Browse by category</p><h2 class="h3 fw-bold">A little bit of Sarawak</h2></div><a class="text-link" href="catalog/">View all products <span class="arrow" aria-hidden="true">&rarr;</span></a></div>
        <div class="row g-3">
            <?php foreach ($categories as $i => $category): ?>
                <div class="col-6 col-lg-3"><a class="category-tile <?= ['tile-food','tile-craft','tile-souvenir','tile-pantry'][$i % 4] ?>" href="catalog/?category=<?= (int)$category['category_id'] ?>"><span aria-hidden="true"><?= catalogueSymbol($category['name']) ?></span><strong><?= e($category['name']) ?></strong></a></div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="container pb-4">
        <div class="section-heading"><div><p class="eyebrow mb-1">Handpicked for you</p><h2 class="h3 fw-bold">Latest finds</h2></div><a class="text-link" href="catalog/">Shop all <span class="arrow" aria-hidden="true">&rarr;</span></a></div>
        <div class="row g-4">
            <?php foreach ($featured as $product): ?>
                <div class="col-sm-6 col-lg-4"><?php catalogueCard($product); ?></div>
            <?php endforeach; ?>
            <?php if (!$featured): ?><p>No products available yet.</p><?php endif; ?>
        </div>
    </section>
    <section class="container py-5">
        <div class="section-heading"><div><p class="eyebrow mb-1">Meet the makers</p><h2 class="h3 fw-bold">Local sellers</h2></div><a class="text-link" href="shops/">All shops <span class="arrow" aria-hidden="true">&rarr;</span></a></div>
        <div class="row g-4">
            <?php foreach (array_slice($sellers, 0, 3) as $seller): ?>
                <div class="col-md-6 col-lg-4"><?php catalogueSellerCard($seller); ?></div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="container pb-5"><div class="seller-banner p-4 p-lg-5"><div><p class="eyebrow mb-1">Are you a maker?</p><h2 class="h3 fw-bold">Bring your work to more people.</h2><p class="mb-0 text-secondary">Share your products with shoppers looking for local Sarawak finds.</p></div><a class="btn btn-outline-dark" href="auth/become-seller.php">Become a seller</a></div></section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>

