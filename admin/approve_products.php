<?php
// 1. SECURITY: Only Admins allowed
require_once __DIR__ . '/../auth/guard.php';
require_role('admin');

// 2. CONNECT TO DATABASE (Same as your dashboard)
$conn = mysqli_init();
$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
$conn->real_connect("127.0.0.1", "root", "", "sarawakian_roots", 3307);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// 3. HANDLE APPROVE/REJECT CLICKS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $action = $_POST['action']; // 'approve' or 'reject'
    
    $new_status = ($action === 'approve') ? 'approved' : 'rejected';
    
    // Use prepared statement to update the status
    $stmt = $conn->prepare("UPDATE products SET product_status = ? WHERE product_id = ?");
    $stmt->bind_param("si", $new_status, $product_id);
    $stmt->execute();
    
    // Refresh the page to show updates
    header("Location: approve_products.php");
    exit();
}

// 4. FETCH PENDING PRODUCTS
$sql = "SELECT p.product_id, p.product_name, p.product_price, p.product_stock, s.shop_name 
        FROM products p 
        LEFT JOIN seller_profiles s ON p.seller_id = s.seller_id 
        WHERE p.product_status = 'pending'";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Product Approvals</title>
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
          <a class="nav-link active" href="approve_products.php">Approvals</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="manage_products.php">Manage Products</a>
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
    <h1 class="mb-4">Product Approval Queue</h1>
    
    <?php if ($result->num_rows > 0): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-hover table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Product Name</th>
                            <th>Seller</th>
                            <th>Price (RM)</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['product_name']) ?></td>
                                <td><?= htmlspecialchars($row['shop_name'] ?? 'Unknown Seller') ?></td>
                                <td>RM <?= number_format($row['product_price'], 2) ?></td>
                                <td><?= $row['product_stock'] ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn btn-success btn-sm">Approve</button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No pending products to review. Great job!</div>
    <?php endif; ?>
    
    <a href="dashboard/index.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
</div>

</body>
</html>