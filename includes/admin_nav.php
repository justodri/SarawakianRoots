<?php
// $active = 'index'|'approvals'|'products'|'categories'|'orders'|'users'|'reports'|'audit'|'settings'
$active = $active ?? '';
function nav_cls($k,$a){ return $k===$a ? 'nav-link active' : 'nav-link'; }
?>
<nav class="navbar navbar-expand-lg mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php">Sarawakian Roots <span style="color:#6b7280;font-weight:400;font-size:0.9rem;">Admin</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-controls="adminNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="adminNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="<?= nav_cls('index',$active) ?>" href="index.php">Dashboard</a></li>
        <li class="nav-item"><a class="<?= nav_cls('approvals',$active) ?>" href="approvals.php">Approvals</a></li>
        <li class="nav-item"><a class="<?= nav_cls('products',$active) ?>" href="products.php">Manage Products</a></li>
        <li class="nav-item"><a class="<?= nav_cls('categories',$active) ?>" href="categories.php">Categories</a></li>
        <li class="nav-item"><a class="<?= nav_cls('orders',$active) ?>" href="orders.php">Orders</a></li>
        <li class="nav-item"><a class="<?= nav_cls('users',$active) ?>" href="users.php">Users</a></li>
        <li class="nav-item"><a class="<?= nav_cls('reports',$active) ?>" href="reports.php">Reports</a></li>
        <li class="nav-item"><a class="<?= nav_cls('audit',$active) ?>" href="audit-log.php">Audit Logs</a></li>
        <li class="nav-item"><a class="<?= nav_cls('settings',$active) ?>" href="settings.php">Settings</a></li>
        <li class="nav-item"><a class="nav-link" href="../index.php">View Home Page</a></li>
      </ul>
      <ul class="navbar-nav ms-auto"><li class="nav-item"><a class="nav-link text-danger" href="../auth/logout.php">Logout</a></li></ul>
    </div>
  </div>
</nav>