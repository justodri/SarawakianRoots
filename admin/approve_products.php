<?php
// 1. SECURITY: Only Admins allowed
require_once __DIR__ . '/../auth/guard.php';
require_role('admin');

// 2. CONNECT TO DATABASE (Using team's shared settings)
$config = require __DIR__ . '/../includes/config.php';
$conn = new mysqli(
    $config['db_host'] ?? '127.0.0.1',
    $config['db_user'] ?? 'root',
    $config['db_pass'] ?? '',
    $config['db_name'] ?? 'sarawakian_roots',
    $config['db_port'] ?? 3306
);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// 3. HANDLE APPROVE/REJECT CLICKS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'];
    $action = $_POST['action'];
    $new_status = ($action === 'approve') ? 'approved' : 'rejected';
    
    $stmt = $conn->prepare("UPDATE products SET product_status = ? WHERE product_id = ?");
    $stmt->bind_param("si", $new_status, $product_id);
    $stmt->execute();
    
    header("Location: approve_products.php?done=1");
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f9fafb; color: #1f2937; }
        .navbar { background-color: #ffffff; border-bottom: 1px solid #e5e7eb; padding: 1rem 0; }
        .navbar-brand { color: #1e3a2f !important; font-weight: 700; font-size: 1.25rem; }
        .nav-link { color: #4b5563 !important; font-weight: 500; }
        .nav-link:hover, .nav-link.active { color: #1e3a2f !important; }
        .modern-card { background: #ffffff; border-radius: 16px; border: none; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03); }
        .table { margin-bottom: 0; }
        .table thead th { border-bottom: 2px solid #f3f4f6; color: #6b7280; font-weight: 600; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 1rem; background: #fafafa; }
        .table td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f3f4f6; color: #374151; }
        .table tr:last-child td { border-bottom: none; }
        .btn-approve { background-color: #1e3a2f; color: white; border: none; border-radius: 8px; padding: 0.4rem 1rem; font-size: 0.875rem; font-weight: 500; margin-right: 0.5rem; }
        .btn-approve:hover { background-color: #142920; color: white; }
        .btn-reject { background-color: #fee2e2; color: #991b1b; border: none; border-radius: 8px; padding: 0.4rem 1rem; font-size: 0.875rem; font-weight: 500; }
        .btn-reject:hover { background-color: #fecaca; color: #991b1b; }
        .empty-state { background: #ffffff; border-radius: 16px; padding: 3rem; text-align: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); }
        .empty-state .icon { font-size: 3rem; margin-bottom: 1rem; }
        .btn-back { background-color: #ffffff; color: #4b5563; border: 1px solid #e5e7eb; border-radius: 8px; padding: 0.5rem 1.25rem; font-size: 0.875rem; font-weight: 500; }
        .btn-back:hover { background-color: #f9fafb; color: #1e3a2f; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg mb-4">
  <div class="container">
    <a class="navbar-brand" href="#">Sarawakian Roots <span style="color: #6b7280; font-weight: 400; font-size: 0.9rem;">Admin</span></a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="dashboard/index.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link active" href="approve_products.php">Approvals</a></li>
        <li class="nav-item"><a class="nav-link" href="manage_products.php">Manage Products</a></li>
        <li class="nav-item"><a class="nav-link" href="../index.php">View Home Page</a></li>
      </ul>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link text-danger" href="../auth/logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container pb-5">
    <div class="mb-4">
        <h1 class="fw-bold mb-1" style="color: #111827;">Product Approval Queue</h1>
        <p class="text-muted mb-0">Review products submitted by sellers.</p>
    </div>
    
    <?php if (isset($_GET['done'])): ?>
        <div class="alert alert-success border-0 shadow-sm" style="border-radius: 12px;">
            Product status updated successfully!
        </div>
    <?php endif; ?>
    
    <?php if ($result->num_rows > 0): ?>
        <div class="modern-card p-4">
            <div class="table-responsive">
                <table class="table">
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
                                <td class="fw-medium"><?= htmlspecialchars($row['product_name']) ?></td>
                                <td><?= htmlspecialchars($row['shop_name'] ?? 'Unknown Seller') ?></td>
                                <td>RM <?= number_format($row['product_price'], 2) ?></td>
                                <td><?= $row['product_stock'] ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="btn-approve">Approve</button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn-reject">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="icon">✅</div>
            <h4 class="fw-bold mb-2" style="color: #111827;">All caught up!</h4>
            <p class="text-muted mb-4">No pending products to review. Great job!</p>
            <a href="dashboard/index.php" class="btn-back">Back to Dashboard</a>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>