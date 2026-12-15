<?php
function catalogueCard(array $product): void
{
    $url = app_url('catalog/product.php?id=' . (int)$product['product_id']);
    $sellerUrl = app_url('shops/shop.php?id=' . (int)$product['seller_id']);
    $image = catalogueImage($product['image']);
    $stock = (int)$product['product_stock'];
    $own = isLoggedIn() && (int)currentUser()['user_id'] === (int)$product['seller_user_id'];
    ?>
    <article class="product-card h-100">
        <a class="product-art green" href="<?= e($url) ?>" aria-label="View <?= e($product['product_name']) ?>">
            <?php if ($image): ?>
                <img src="<?= e($image) ?>" alt="<?= e($product['product_name']) ?>" loading="lazy" class="w-100 h-100" style="object-fit:cover;min-height:0">
            <?php else: ?>
                <span aria-hidden="true"><?= catalogueSymbol($product['category_name']) ?></span>
            <?php endif; ?>
        </a>
        <div class="p-3">
            <p class="product-category"><?= e($product['category_name']) ?></p>
            <h2 class="h6 fw-semibold"><a class="plain-link" href="<?= e($url) ?>"><?= e($product['product_name']) ?></a></h2>
            <p class="small mb-2">Sold by <a href="<?= e($sellerUrl) ?>"><?= e($product['shop_name']) ?></a></p>
            <div class="d-flex justify-content-between align-items-center">
                <strong>RM <?= number_format((float)$product['product_price'], 2) ?></strong>
                <span class="small text-secondary"><?= $stock > 0 ? 'In stock' : 'Out of stock' ?></span>
            </div>
            <form class="card-cart mt-3" method="post" action="<?= e(app_url('cart/cart-action.php')) ?>" data-cart-form data-name="<?= e($product['product_name']) ?>">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button class="btn btn-dark btn-sm w-100 btn-cart" type="submit"<?= ($stock <= 0 || $own) ? ' disabled' : '' ?>><span class="btn-label"><?= $own ? 'Your product' : ($stock > 0 ? 'Add to cart' : 'Out of stock') ?></span></button>
            </form>
        </div>
    </article>
    <?php
}

function catalogueResults(array $result, array $filters): void
{
    ?>
    <p class="small text-secondary"><?= (int)$result['total'] ?> products &middot; Page <?= (int)$result['page'] ?> of <?= (int)$result['pages'] ?></p>
    <div class="row g-3 g-xl-4">
        <?php foreach ($result['products'] as $product): ?>
            <div class="col-sm-6 col-xl-4"><?php catalogueCard($product); ?></div>
        <?php endforeach; ?>
        <?php if (!$result['products']): ?>
            <div class="col-12"><div class="empty-state"><h2 class="h5">No products found</h2><p class="text-secondary mb-0">Try changing your filters.</p></div></div>
        <?php endif; ?>
    </div>
    <?php if ($result['pages'] > 1): ?>
        <nav aria-label="Product pages" class="mt-4">
            <ul class="pagination flex-wrap">
                <?php
                $page = $result['page'];
                $pages = $result['pages'];
                $links = array_unique(array_merge([1], range(max(1, $page - 2), min($pages, $page + 2)), [$pages]));
                foreach ($links as $n):
                    $query = http_build_query(array_merge($filters, ['page' => $n]));
                ?>
                    <li class="page-item <?= $n === $page ? 'active' : '' ?>">
                        <a class="page-link" <?= $n === $page ? 'aria-current="page"' : '' ?> data-page="<?= $n ?>" href="<?= e(app_url('catalog/?' . $query)) ?>"><?= $n ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>
    <?php
}

function catalogueSellerCard(array $seller): void
{
    ?>
    <article class="product-card p-4 h-100">
        <span class="seller-avatar mb-3" aria-hidden="true">SR</span>
        <h3 class="h5"><?= e($seller['shop_name']) ?></h3>
        <p class="text-secondary"><?= e($seller['description'] ?? '') ?></p>
        <a class="btn btn-outline-dark btn-sm" href="<?= e(app_url('shops/shop.php?id=' . (int)$seller['seller_id'])) ?>">Visit shop</a>
    </article>
    <?php
}

