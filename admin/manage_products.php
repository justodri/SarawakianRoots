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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #f9fafb;
            color: #1f2937;
        }
        
        /* Modern Navbar */
        .navbar { background-color: #ffffff; border-bottom: 1px solid #e5e7eb; padding: 1rem 0; }
        .navbar-brand { color: #1e3a2f !important; font-weight: 700; font-size: 1.25rem; }
        .nav-link { color: #4b5563 !important; font-weight: 500; }
        .nav-link:hover, .nav-link.active { color: #1e3a2f !important; }
        
        /* Modern Cards */
        .modern-card {
            background: #ffffff;
            border-radius: 16px;
            border: none;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        }
        
        /* Modern Table */
        .table { margin-bottom: 0; }
        .table thead th { 
            border-bottom: 2px solid #f3f4f6; 
            color: #6b7280; 
            font-weight: 600; 
            font-size: 0.875rem; 
            text-transform: uppercase; 
            letter-spacing: 0.05em; 
            padding: 1rem;
            background: #fafafa;
        }
        .table td { 
            padding: 1rem; 
            vertical-align: middle; 
            border-bottom: 1px solid #f3f4f6; 
            color: #374151;
        }
        .table tr:last-child td { border-bottom: none; }
        
        /* Form Inputs */
        .form-control {
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-size: 0.875rem;
        }
        .form-control:focus {
            border-color: #1e3a2f;
            box-shadow: 0 0 0 3px rgba(30, 58, 47, 0.1);
        }
        
        /* Status Badges */
        .badge-status { 
            padding: 0.35em 0.65em; 
            font-size: 0.75em; 
            font-weight: 600; 
            border-radius: 9999px; 
        }
        .badge-approved { background-color: #d1fae5; color: #065f46; }
        .badge-rejected { background-color: #fee2e2; color: #991b1b; }
        .badge-pending { background-color: #fef3c7; color: #92400e; }
        
        /* Buttons */
        .btn-save {
            background-color: #1e3a2f;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.4rem 1rem;
            font-size: 0.875rem;
            font-weight: 500;
        }
        .btn-save:hover {
            background-color: #142920;
            color: white;
        }
    </style>
</head>
<body>

<!-- CLEAN WHITE NAVBAR -->
<nav class="navbar navbar-expand-lg mb-4">
  <div class="container">
    <a class="navbar-brand" href="#">Sarawakian Roots <span style="color: #6b7280; font-weight: 400; font-size: 0.9rem;">Admin</span></a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="dashboard/index.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="approve_products.php">Approvals</a></li>
        <li class="nav-item"><a class="nav-link active" href="manage_products.php">Manage Products</a></li>
        <li class="nav-item"><a class="nav-link" href="../index.php">View Home Page</a></li>
      </ul>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link text-danger" href="../auth/logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container pb-5">
    <!-- Clean Header -->
    <div class="mb-4">
        <h1 class="fw-bold mb-1" style="color: #111827;">Manage All Products</h1>
        <p class="text-muted mb-0">Edit product details, pricing, and availability.</p>
    </div>
    
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success border-0 shadow-sm" style="border-radius: 12px;">
            Product updated successfully!
        </div>
    <?php endif; ?>
    
    <?php if ($result->num_rows > 0): ?>
        <div class="modern-card p-4">
            <div class="table-responsive">
                <table class="table">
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
                                <td class="text-muted"><?= $row['product_id'] ?></td>
                                <td>
                                    <form method="POST" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="product_id" value="<?= $row['product_id'] ?>">
                                        <input type="text" name="product_name" value="<?= htmlspecialchars($row['product_name']) ?>" class="form-control" style="min-width: 200px;">
                                </td>
                                <td><?= htmlspecialchars($row['shop_name'] ?? 'Unknown') ?></td>
                                <td>
                                    <input type="number" name="product_price" value="<?= $row['product_price'] ?>" step="0.01" class="form-control" style="width: 100px;">
                                </td>
                                <td>
                                    <input type="number" name="product_stock" value="<?= $row['product_stock'] ?>" class="form-control" style="width: 80px;">
                                </td>
                                <td>
                                    <span class="badge-status badge-<?= $row['product_status'] ?>">
                                        <?= ucfirst($row['product_status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="product_available" <?= $row['product_available'] ? 'checked' : '' ?> style="cursor: pointer;">
                                    </div>
                                </td>
                                <td>
                                    <button type="submit" name="update_product" class="btn btn-save">Save</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <div class="modern-card p-4 text-center text-muted">
            No products found.
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>