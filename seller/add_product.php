<?php
// 1. SECURITY: Only Sellers allowed
require_once __DIR__ . '/../auth/guard.php';
require_role('seller');

// 2. CONNECT TO DATABASE
$conn = mysqli_init();
$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
$conn->real_connect("127.0.0.1", "root", "", "sarawakian_roots", 3307);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// 3. GET CURRENT SELLER ID
$user = current_user();
$seller_id = $user['seller_id'] ?? null;

// 4. HANDLE FORM SUBMISSION
$success_message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['product_name'];
    $price = $_POST['product_price'];
    $stock = $_POST['product_stock'];
    $desc = $_POST['description'];
    $category = 1; // Default category for now
    
    // Insert into database with status 'pending'
    $stmt = $conn->prepare("INSERT INTO products (seller_id, category_id, product_name, description, product_price, product_stock, product_status, product_available, posted_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', 1, NOW())");
    $stmt->bind_param("iissdi", $seller_id, $category, $name, $desc, $price, $stock);
    
    if ($stmt->execute()) {
        $success_message = "Product added successfully! It is now pending admin approval.";
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Seller - Add Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- NAVIGATION BAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold" href="#">Sarawakian Roots Seller</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link active" href="add_product.php">Add Product</a>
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

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h3 class="mb-0">Add New Product</h3>
                </div>
                <div class="card-body">
                    
                    <?php if ($success_message): ?>
                        <div class="alert alert-success"><?= $success_message ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Product Name</label>
                            <input type="text" name="product_name" class="form-control" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Price (RM)</label>
                                <input type="number" step="0.01" name="product_price" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Stock Quantity</label>
                                <input type="number" name="product_stock" class="form-control" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4" required></textarea>
                        </div>

                        <button type="submit" class="btn btn-success w-100">Submit for Approval</button>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>