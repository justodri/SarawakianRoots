<footer class="site-footer mt-5">
    <div class="container py-4 py-lg-5">
        <div class="row g-4">
            <div class="col-md-6">
                <a class="navbar-brand fw-bold brand-mark text-white" href="<?= htmlspecialchars($basePath ?? '', ENT_QUOTES, 'UTF-8') ?>/">Sarawakian<span>Roots</span></a>
                <p class="text-white-50 mt-2 mb-0">A home for Sarawak's local makers, flavours and stories.</p>
            </div>
            <div class="col-6 col-md-3"><h2 class="footer-heading">Explore</h2><a href="<?= htmlspecialchars($basePath ?? '', ENT_QUOTES, 'UTF-8') ?>/catalog/">All products</a><a href="<?= htmlspecialchars($basePath ?? '', ENT_QUOTES, 'UTF-8') ?>/shops/">Local sellers</a></div>
            <div class="col-6 col-md-3"><h2 class="footer-heading">Account</h2><a href="<?= htmlspecialchars($basePath ?? '', ENT_QUOTES, 'UTF-8') ?>/auth/login.php">Sign in</a><a href="<?= htmlspecialchars($basePath ?? '', ENT_QUOTES, 'UTF-8') ?>/auth/register.php">Create account</a></div>
        </div>
        <hr class="border-secondary my-4">
        <p class="small text-white-50 mb-0">&copy; <?= date('Y') ?> Sarawakian Roots. Supporting local Sarawak businesses.</p>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
