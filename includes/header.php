<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/guest_cart.php';   // cartItemCount() for the cart badge (guests and logged-in users)
// Set $basePath to '' at the site root or '..' from a one-level subfolder.
$basePath = $basePath ?? '';
$pageTitle = $pageTitle ?? 'Sarawakian Roots';
$cartCount = cartItemCount();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Discover local food, crafts and products from Sarawak.">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/assets/css/style.css" rel="stylesheet">
    <link href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/assets/css/motion.css" rel="stylesheet">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top site-nav">
    <div class="container">
        <a class="navbar-brand fw-bold brand-mark" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/">Sarawakian<span>Roots</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <form class="d-flex nav-search mx-lg-auto my-3 my-lg-0" action="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/catalog/" method="get" role="search">
                <label class="visually-hidden" for="site-search">Search Sarawak products</label>
                <input class="form-control" id="site-search" name="q" type="search" placeholder="Search local products">
                <button class="btn btn-dark ms-2" type="submit">Search</button>
            </form>
            <ul class="navbar-nav ms-lg-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/catalog/">Shop</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/shops/">Local sellers</a></li>
                <?php if (isLoggedIn()): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(auth_url('profile.php')) ?>">Hi, <?= e(currentUser()['full_name'] ?? 'there') ?></a></li>
                    <?php if (isAdmin()): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= e(app_url('admin/index.php')) ?>">Admin</a></li>

                    <?php endif; ?>
                    <li class="nav-item">
                        <form action="<?= e(auth_url('logout.php')) ?>" method="post" class="m-0">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <button class="btn btn-outline-dark btn-sm" type="submit">Log out</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(auth_url('login.php')) ?>">Sign in</a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="btn btn-outline-dark btn-sm cart-btn" data-cart-link href="<?= htmlspecialchars($basePath, ENT_QUOTES, 'UTF-8') ?>/cart/">Cart <span class="visually-hidden">(view cart)</span><span class="cart-badge" data-cart-badge aria-label="<?= $cartCount ?> items in cart"<?= $cartCount > 0 ? '' : ' hidden' ?>><?= $cartCount ?></span></a></li>
            </ul>
        </div>
    </div>
</nav>


