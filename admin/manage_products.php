<?php
// 1. SECURITY: Only Admins allowed
require_once __DIR__ . '/../auth/guard.php';
require_role('admin');

// 2. CONNECT TO DATABASE
$conn = mysqli_init();
$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
$conn->real_connect("127.0.0.1", "root", "", "sarawakian_roots", 3307);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// 3. HANDLE EDIT/UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $product_id = $_POST['product_id'];
    $product_name = $_POST['product_name'];
    $product_price = $_POST['product_price'];
    $product_stock = $_POST['product_stock'];
    $product_available = isset($_POST['product_available']) ? 1 : 0;
    
    $stmt = $conn->prepare("UPDATE products SET product_name = ?, product_price = ?, product_stock = ?, product_available = ? WHERE product_id = ?");
    $stmt->bind_param("sdiis", $product_name, $product_price, $product_stock, $product_available, $product_id);
    $stmt->execute();
    
    header("Location: manage_products.php?updated=1");
    exit();
}

// 4. FETCH ALL PRODUCTS
$sql = "SELECT p.*, s.shop_name 
        FROM products p 
        LEFT JOIN seller_profiles s ON p.seller_id = s.seller_id 
        ORDER BY p.posted_at DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Manage Products</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- NAVIGATION BAR STARTS HERE -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="#">Sarawakian Roots Admin</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link" href="dashboard/index.php">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="approve_products.php">Approvals</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="manage_products.php">Manage Products</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="../index.php">View Home Page</a>
        </li>
      </ul>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link text-warning" href="../auth/logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>
<!-- NAVIGATION BAR ENDS HERE -->

<div class="container py-5">
    <h1 class="mb-4">Manage All Products</h1>
    
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">Product updated successfully!</div>
    <?php endif; ?>
    
    <?php if ($result->num_rows > 0): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-hover table-striped align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Product Name</th>
                            <th>Seller</th>
                            <th>Price (RM)</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['product_id'] ?></td>
                                <td>
                                    <form method="POST" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                                        <input type="text" name="product_name" value="<?= htmlspecialchars($row['product_name']) ?>" class="form-control form-control-sm" style="min-width: 200px;">
                                </td>
                                <td><?= htmlspecialchars($row['shop_name'] ?? 'Unknown') ?></td>
                                <td>
                                    <input type="number" name="product_price" value="<?= $row['product_price'] ?>" step="0.01" class="form-control form-control-sm" style="width: 100px;">
                                </td>
                                <td>
                                    <input type="number" name="product_stock" value="<?= $row['product_stock'] ?>" class="form-control form-control-sm" style="width: 80px;">
                                </td>
                                <td>
                                    <span class="badge bg-<?= $row['product_status'] === 'approved' ? 'success' : ($row['product_status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                        <?= ucfirst($row['product_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="product_available" <?= $row['product_available'] ? 'checked' : '' ?>>
                                    </div>
                                </td>
                                <td>
                                    <button type="submit" name="update_product" class="btn btn-primary btn-sm">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No products found.</div>
    <?php endif; ?>
    
    <a href="dashboard/index.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
</div>

</body>
</html>