<?php
$basePath = '..';
$pageTitle = 'Shop products | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
$products = [
    ['id' => 1, 'name' => 'Kek Lapis Sarawak', 'category' => 'Traditional food', 'price' => 38, 'symbol' => '🍰', 'tone' => 'warm'],
    ['id' => 2, 'name' => 'Sarawak Black Pepper', 'category' => 'Pantry staples', 'price' => 18, 'symbol' => '🌿', 'tone' => 'green'],
    ['id' => 3, 'name' => 'Handwoven Beadwork', 'category' => 'Handicrafts', 'price' => 45, 'symbol' => '🧵', 'tone' => 'rose'],
    ['id' => 4, 'name' => 'Laksa Sarawak Paste', 'category' => 'Traditional food', 'price' => 16, 'symbol' => '🍜', 'tone' => 'warm'],
    ['id' => 5, 'name' => 'Pua Kumbu Inspired Pouch', 'category' => 'Handicrafts', 'price' => 32, 'symbol' => '👜', 'tone' => 'rose'],
    ['id' => 6, 'name' => 'Gula Apong', 'category' => 'Pantry staples', 'price' => 14, 'symbol' => '🍯', 'tone' => 'green'],
];
$query = trim((string)($_GET['q'] ?? ''));
if ($query !== '') {
    $products = array_values(array_filter($products, static fn($p) => stripos($p['name'] . ' ' . $p['category'], $query) !== false));
}
?>
<main id="main-content" class="container py-4 py-lg-5">
    <nav aria-label="Breadcrumb"><ol class="breadcrumb small"><li class="breadcrumb-item"><a href="../">Home</a></li><li class="breadcrumb-item active" aria-current="page">Shop</li></ol></nav>
    <div class="catalog-heading mb-4"><div><p class="eyebrow mb-1">The local collection</p><h1 class="h2 fw-bold mb-1">Shop Sarawak</h1><p class="text-secondary mb-0">Discover good things made close to home.</p></div><label class="visually-hidden" for="sort">Sort products</label><select id="sort" class="form-select sort-select"><option>Featured</option><option>Price: low to high</option><option>Price: high to low</option></select></div>
    <div class="row g-4">
        <aside class="col-lg-3">
            <form class="filter-panel" action="" method="get">
                <h2 class="h6 fw-bold">Filter products</h2>
                <label class="form-label small fw-semibold mt-3" for="filter-q">Search</label><input class="form-control form-control-sm" id="filter-q" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Product or category">
                <fieldset class="mt-4"><legend class="small fw-semibold">Category</legend><?php foreach (['Traditional food', 'Handicrafts', 'Souvenirs', 'Pantry staples'] as $category): ?><div class="form-check"><input class="form-check-input" type="checkbox" id="cat-<?= substr(md5($category), 0, 5) ?>"><label class="form-check-label small" for="cat-<?= substr(md5($category), 0, 5) ?>"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></label></div><?php endforeach; ?></fieldset>
                <fieldset class="mt-4"><legend class="small fw-semibold">Price range</legend><div class="d-flex gap-2"><input class="form-control form-control-sm" type="number" min="0" placeholder="Min" aria-label="Minimum price"><input class="form-control form-control-sm" type="number" min="0" placeholder="Max" aria-label="Maximum price"></div></fieldset>
                <button class="btn btn-dark btn-sm w-100 mt-4" type="submit">Apply filters</button>
            </form>
        </aside>
        <section class="col-lg-9" aria-label="Product results">
            <p class="small text-secondary mb-3"><?= count($products) ?> products<?= $query !== '' ? ' matching “' . htmlspecialchars($query, ENT_QUOTES, 'UTF-8') . '”' : '' ?></p>
            <div class="row g-3 g-xl-4">
                <?php foreach ($products as $product): ?>
                    <div class="col-sm-6 col-xl-4"><article class="product-card h-100"><a class="product-art <?= htmlspecialchars($product['tone'], ENT_QUOTES, 'UTF-8') ?>" href="product.php?id=<?= $product['id'] ?>" aria-label="View <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"><span><?= $product['symbol'] ?></span></a><div class="p-3"><p class="product-category"><?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?></p><h2 class="h6 fw-semibold"><a class="plain-link" href="product.php?id=<?= $product['id'] ?>"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></a></h2><div class="d-flex justify-content-between"><span class="small text-secondary">Local seller</span><strong>RM <?= number_format($product['price'], 2) ?></strong></div></div></article></div>
                <?php endforeach; ?>
                <?php if (!$products): ?><div class="col-12"><div class="empty-state"><span aria-hidden="true">🔎</span><h2 class="h5">No products found</h2><p class="text-secondary mb-0">Try another search term.</p></div></div><?php endif; ?>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
