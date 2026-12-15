<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireAdmin();

$pdo = db();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'create') {
            $name        = trim((string)($_POST['name'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $active      = isset($_POST['status_active']) ? 1 : 0;

            if ($name === '' || mb_strlen($name) > 80) {
                $error = 'Category name is required (max 80 characters).';
            } elseif (mb_strlen($description) > 255) {
                $error = 'Description must be 255 characters or fewer.';
            } else {
                try {
                    $stmt = $pdo->prepare(
                        "INSERT INTO categories (name, description, status_active) VALUES (?, ?, ?)"
                    );
                    $stmt->execute([$name, $description !== '' ? $description : null, $active]);
                    header('Location: categories.php?created=1');
                    exit;
                } catch (PDOException $e) {
                    $error = ((int)($e->errorInfo[1] ?? 0) === 1062)
                        ? 'A category with that name already exists.'
                        : 'Could not create category.';
                }
            }
        } elseif ($action === 'update') {
            $category_id = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
            $name        = trim((string)($_POST['name'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $active      = isset($_POST['status_active']) ? 1 : 0;

            if (!$category_id || $category_id < 1) {
                $error = 'Invalid category selected.';
            } elseif ($name === '' || mb_strlen($name) > 80) {
                $error = 'Category name is required (max 80 characters).';
            } elseif (mb_strlen($description) > 255) {
                $error = 'Description must be 255 characters or fewer.';
            } else {
                try {
                    $stmt = $pdo->prepare(
                        "UPDATE categories SET name = ?, description = ?, status_active = ? WHERE category_id = ?"
                    );
                    $stmt->execute([$name, $description !== '' ? $description : null, $active, $category_id]);
                    header('Location: categories.php?updated=1');
                    exit;
                } catch (PDOException $e) {
                    $error = ((int)($e->errorInfo[1] ?? 0) === 1062)
                        ? 'Another category already uses that name.'
                        : 'Could not update category.';
                }
            }
        }
    }
}

$categories = $pdo->query(
    "SELECT c.category_id, c.name, c.description, c.status_active, c.created_at,
            COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.category_id
     GROUP BY c.category_id
     ORDER BY c.name ASC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Manage Categories</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif;background:#f9fafb;color:#1f2937;}
.navbar{background:#fff;border-bottom:1px solid #e5e7eb;padding:1rem 0;}
.navbar-brand{color:#1e3a2f!important;font-weight:700;font-size:1.25rem;}
.nav-link{color:#4b5563!important;font-weight:500;}
.nav-link:hover,.nav-link.active{color:#1e3a2f!important;}
.modern-card{background:#fff;border-radius:16px;border:none;box-shadow:0 4px 6px -1px rgba(0,0,0,.05),0 2px 4px -1px rgba(0,0,0,.03);}
.table{margin-bottom:0;}
.table thead th{border-bottom:2px solid #f3f4f6;color:#6b7280;font-weight:600;font-size:.875rem;text-transform:uppercase;letter-spacing:.05em;padding:1rem;background:#fafafa;}
.table td{padding:1rem;vertical-align:middle;border-bottom:1px solid #f3f4f6;color:#374151;}
.table tr:last-child td{border-bottom:none;}
.form-control{border:1px solid #e5e7eb;border-radius:8px;padding:.5rem .75rem;font-size:.875rem;}
.form-control:focus{border-color:#1e3a2f;box-shadow:0 0 0 3px rgba(30,58,47,.1);}
.btn-save{background:#1e3a2f;color:#fff;border:none;border-radius:8px;padding:.45rem 1rem;font-size:.875rem;font-weight:500;}
.btn-save:hover{background:#142920;color:#fff;}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php">Sarawakian Roots <span style="color:#6b7280;font-weight:400;font-size:0.9rem;">Admin</span></a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="approvals.php">Approvals</a></li>
        <li class="nav-item"><a class="nav-link" href="products.php">Manage Products</a></li>
        <li class="nav-item"><a class="nav-link active" href="categories.php">Categories</a></li>
        <li class="nav-item"><a class="nav-link" href="settings.php">Settings</a></li>
        <li class="nav-item"><a class="nav-link" href="reports.php">Reports</a></li>
        <li class="nav-item"><a class="nav-link" href="../index.php">View Home Page</a></li>
      </ul>
      <ul class="navbar-nav ms-auto"><li class="nav-item"><a class="nav-link text-danger" href="../auth/logout.php">Logout</a></li></ul>
    </div>
  </div>
</nav>

<div class="container pb-5">
  <div class="mb-4">
    <h1 class="fw-bold mb-1" style="color:#111827;">Manage Categories</h1>
    <p class="text-muted mb-0">Add new marketplace categories or toggle their active status.</p>
  </div>

  <?php if (isset($_GET['created'])): ?>
    <div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">Category added successfully!</div>
  <?php elseif (isset($_GET['updated'])): ?>
    <div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">Category updated successfully!</div>
  <?php elseif ($error !== ''): ?>
    <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;"><?= e($error) ?></div>
  <?php endif; ?>

  <div class="modern-card p-4 mb-4">
    <h2 class="h6 fw-bold mb-3" style="color:#111827;">Add New Category</h2>
    <form method="POST" class="row g-3 align-items-end">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create">
      <div class="col-md-4">
        <label class="form-label small fw-medium">Category Name</label>
        <input type="text" name="name" maxlength="80" class="form-control" placeholder="e.g. Sarawak Pepper & Spices" required>
      </div>
      <div class="col-md-5">
        <label class="form-label small fw-medium">Description</label>
        <input type="text" name="description" maxlength="255" class="form-control" placeholder="Short description (optional)">
      </div>
      <div class="col-md-1">
        <div class="form-check form-switch mb-2">
          <input class="form-check-input" type="checkbox" name="status_active" id="new-active" checked>
          <label class="form-check-label small" for="new-active">Active</label>
        </div>
      </div>
      <div class="col-md-2 text-md-end">
        <button type="submit" class="btn btn-save w-100">Add Category</button>
      </div>
    </form>
  </div>

  <div class="modern-card p-4">
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>ID</th>
            <th>Category Name</th>
            <th>Description</th>
            <th>Products</th>
            <th>Active</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($categories)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4">No categories found.</td></tr>
          <?php else: ?>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td class="text-muted"><?= (int)$cat['category_id'] ?></td>
                <td>
                  <form method="POST" id="cat-form-<?= (int)$cat['category_id'] ?>" class="m-0">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>">
                    <input type="text" name="name" value="<?= e($cat['name']) ?>" maxlength="80" class="form-control" required>
                  </form>
                </td>
                <td>
                  <input type="text" name="description" form="cat-form-<?= (int)$cat['category_id'] ?>"
                         value="<?= e($cat['description'] ?? '') ?>" maxlength="255" class="form-control">
                </td>
                <td><span class="badge bg-light text-dark border"><?= (int)$cat['product_count'] ?></span></td>
                <td>
                  <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="status_active"
                           form="cat-form-<?= (int)$cat['category_id'] ?>"
                           <?= (int)$cat['status_active'] === 1 ? 'checked' : '' ?> style="cursor:pointer;">
                  </div>
                </td>
                <td>
                  <button type="submit" form="cat-form-<?= (int)$cat['category_id'] ?>" class="btn btn-save">Save</button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>