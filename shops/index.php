<?php
require_once __DIR__ . '/../catalog/_data.php';
require_once __DIR__ . '/../catalog/_view.php';
$basePath = '..';
$pageTitle = 'Local sellers | Sarawakian Roots';
[, $sellers] = catalogueOptions();
require __DIR__ . '/../includes/header.php';
?>
<main id="main-content" class="container py-5">
    <p class="eyebrow">Made in Sarawak</p><h1 class="fw-bold">Local sellers</h1>
    <p class="text-secondary">Discover approved shops and their products.</p>
    <div class="row g-4 mt-2">
        <?php foreach ($sellers as $seller): ?>
            <div class="col-md-6 col-lg-4"><?php catalogueSellerCard($seller); ?></div>
        <?php endforeach; ?>
        <?php if (!$sellers): ?><p>No shops available yet.</p><?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>

