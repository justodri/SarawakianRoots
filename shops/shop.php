<?php
require_once __DIR__ . '/../catalog/_data.php';
require_once __DIR__ . '/../catalog/_view.php';
$basePath = '..';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
[, $sellers] = catalogueOptions();
$seller = null;
foreach ($sellers as $candidate) {
    if ((int)$candidate['seller_id'] === $id) {
        $seller = $candidate;
        break;
    }
}
if (!$seller) http_response_code(404);
$pageTitle = ($seller ? $seller['shop_name'] : 'Shop not found') . ' | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
?>
<main id="main-content" class="container py-5">
    <?php if (!$seller): ?>
        <div class="empty-state"><h1 class="h4">Shop not found</h1><a href="./">Browse local sellers</a></div>
    <?php else:
        $filters = catalogueFilters(['seller' => (string)$id]);
        $result = catalogueSearch($filters);
    ?>
        <a href="./" class="text-link">&larr; All local sellers</a>
        <section class="seller-banner p-4 p-lg-5 my-4">
            <div><p class="eyebrow">Local seller</p><h1 class="fw-bold"><?= e($seller['shop_name']) ?></h1><p class="mb-0"><?= e($seller['description'] ?? '') ?></p></div>
            <a class="btn btn-dark" href="<?= e(app_url('catalog/?seller=' . $id)) ?>">Browse all products</a>
        </section>
        <h2 class="h4 mb-3">Products from this shop</h2>
        <?php catalogueResults($result, $filters); ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

