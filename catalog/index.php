<?php
require_once __DIR__ . '/_data.php';
require_once __DIR__ . '/_view.php';
$basePath = '..';
$pageTitle = 'Shop products | Sarawakian Roots';
[$categories, $sellers] = catalogueOptions();
$error = null;
try {
    $filters = catalogueFilters($_GET);
    $result = catalogueSearch($filters);
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $error = $exception->getMessage();
    $filters = catalogueFilters([]);
    $result = catalogueSearch($filters);
}
require __DIR__ . '/../includes/header.php';
?>
<main id="main-content" class="container py-4 py-lg-5">
    <nav aria-label="Breadcrumb"><ol class="breadcrumb small"><li class="breadcrumb-item"><a href="../">Home</a></li><li class="breadcrumb-item active">Shop</li></ol></nav>
    <div class="catalog-heading mb-4">
        <div><p class="eyebrow mb-1">The local collection</p><h1 class="h2 fw-bold mb-1">Shop Sarawak</h1><p class="text-secondary mb-0">Discover good things made close to home.</p></div>
        <div><label class="form-label small" for="sort">Sort by</label>
            <select form="catalogue-filters" name="sort" id="sort" class="form-select">
                <?php foreach (['latest'=>'Newest', 'price_asc'=>'Price: low to high', 'price_desc'=>'Price: high to low', 'name'=>'Name: A–Z'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="row g-4">
        <aside class="col-lg-3">
            <form class="filter-panel" id="catalogue-filters" action="./" method="get" data-endpoint="<?= e(app_url('api/products.php')) ?>">
                <h2 class="h6 fw-bold">Filter products</h2>
                <label class="form-label small fw-semibold mt-3" for="filter-q">Search</label>
                <input class="form-control" id="filter-q" name="q" maxlength="120" value="<?= e($filters['q']) ?>" placeholder="Product, category or shop">
                <label class="form-label small fw-semibold mt-3" for="category">Category</label>
                <select class="form-select" name="category" id="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int)$category['category_id'] ?>" <?= $filters['category'] === (int)$category['category_id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="form-label small fw-semibold mt-3" for="seller">Seller</label>
                <select class="form-select" name="seller" id="seller">
                    <option value="">All sellers</option>
                    <?php foreach ($sellers as $seller): ?>
                        <option value="<?= (int)$seller['seller_id'] ?>" <?= $filters['seller'] === (int)$seller['seller_id'] ? 'selected' : '' ?>><?= e($seller['shop_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <fieldset class="mt-3">
                    <legend class="small fw-semibold">Price range (RM)</legend>
                    <div class="d-flex gap-2">
                        <input class="form-control" name="min" id="min-price" type="number" min="0" max="99999999.99" step="0.01" placeholder="Min" aria-label="Minimum price" value="<?= e($filters['min'] ?? '') ?>">
                        <input class="form-control" name="max" id="max-price" type="number" min="0" max="99999999.99" step="0.01" placeholder="Max" aria-label="Maximum price" value="<?= e($filters['max'] ?? '') ?>">
                    </div>
                </fieldset>
                <button class="btn btn-dark w-100 mt-4" type="submit">Apply filters</button>
                <a class="btn btn-link w-100" href="./">Clear filters</a>
            </form>
        </aside>
        <section class="col-lg-9" aria-label="Product results">
            <div id="catalogue-message" role="status" class="<?= $error ? 'alert alert-warning' : '' ?>"><?= e($error ?? '') ?></div>
            <div id="catalogue-results" aria-live="polite"><?php catalogueResults($result, $filters); ?></div>
        </section>
    </div>
</main>
<script src="<?= e(app_url('assets/js/catalog.js')) ?>" defer></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>

