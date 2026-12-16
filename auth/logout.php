<?php
/*
 * auth/logout.php — log out (POST + CSRF only, so a link on another site can't log people out).
 * Use this form in the header (M3):
 *   <form method="post" action="<?= e(auth_url('logout.php')) ?>">
 *     <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
 *     <button class="btn btn-outline-primary btn-sm">Log out</button>
 *   </form>
 */
require_once __DIR__ . '/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check()) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: login.php?logged_out=1');
    exit;
}

// GET (or bad token): show a confirm button instead of logging out.
$pageTitle = 'Log out';
require __DIR__ . '/_layout_top.php';
?>
<!-- Picture background behind the card (see auth.css) -->
<div class="auth-bg">
<main class="auth-page auth-narrow container py-4 py-md-5">
  <div class="card shadow-sm">
    <div class="card-body p-3 p-sm-4 p-lg-5 text-center">
      <img src="<?= e(auth_url('assets/logo.png')) ?>" alt="Sarawakian Roots" class="auth-logo">
      <h1 class="h4 text-brand mb-2">Log out?</h1>
      <p class="text-muted mb-4">You can log back in any time.</p>
      <form method="post" class="d-grid gap-2">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button class="btn btn-primary btn-lg">Log out</button>
        <a class="btn btn-outline-primary" href="<?= e(app_url('index.php')) ?>">Cancel</a>
      </form>
    </div>
  </div>
</main>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
