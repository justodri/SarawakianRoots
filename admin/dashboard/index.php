<?php
require_once __DIR__ . '/../../auth/guard.php';
require_role('admin');

// 1. FORCE ERRORS TO SHOW
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 2. CONNECT TO DATABASE (With a 3-second timeout to prevent hanging)
$conn = mysqli_init();
$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3); 
$conn->real_connect("127.0.0.1", "root", "", "sarawakian_roots", 3307);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// 3. GET THE NUMBERS
// Total Sales
$sql_sales = "SELECT COALESCE(SUM(total), 0) AS total_sales FROM orders WHERE order_status IN ('shipped', 'delivered')";
$total_sales = $conn->query($sql_sales)->fetch_assoc()['total_sales'];

// Total Buyers
$sql_buyers = "SELECT COUNT(user_id) AS total_buyers FROM users";
$total_buyers = $conn->query($sql_buyers)->fetch_assoc()['total_buyers'];

// Total Sellers
$sql_sellers = "SELECT COUNT(seller_id) AS total_sellers FROM seller_profiles";
$total_sellers = $conn->query($sql_sellers)->fetch_assoc()['total_sellers'];

// Low Stock
$sql_stock = "SELECT COUNT(product_id) AS low_stock FROM products WHERE product_stock <= 5 AND product_available = 1";
$low_stock = $conn->query($sql_stock)->fetch_assoc()['low_stock'];

// Transactions
$sql_trans = "SELECT COUNT(order_id) AS total_trans FROM orders";
$total_trans = $conn->query($sql_trans)->fetch_assoc()['total_trans'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Sarawakian Roots</title>
    
    <!-- Bootstrap for the Navigation Bar -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f9; padding: 20px; }
        .header { background: #343a40; color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .kpi-container { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .kpi-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); flex: 1; min-width: 150px; text-align: center; }
        .kpi-number { font-size: 24px; font-weight: bold; color: #0d6efd; margin-top: 10px; }
        .table-container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f8f9fa; }
    </style>
</head>
<body>

    <!-- NAVIGATION BAR -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
      <div class="container">
        <a class="navbar-brand fw-bold" href="#">Sarawakian Roots Admin</a>
        <div class="collapse navbar-collapse">
          <ul class="navbar-nav me-auto">
            <li class="nav-item">
              <a class="nav-link active" href="index.php">Dashboard</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="../approve_products.php">Approvals</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="../manage_products.php">Manage Products</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="../../index.php">View Home Page</a>
            </li>
          </ul>
          <ul class="navbar-nav ms-auto">
            <li class="nav-item">
              <a class="nav-link text-warning" href="../../auth/logout.php">Logout</a>
            </li>
          </ul>
        </div>
      </div>
    </nav>

    <div class="header">
        <h2>Sarawakian Roots Admin Dashboard</h2>
    </div>

    <!-- KPI CARDS -->
    <div class="kpi-container">
        <div class="kpi-card">
            <h6>Total Sales</h6>
            <div class="kpi-number">RM <?php echo number_format($total_sales, 2); ?></div>
        </div>
        <div class="kpi-card">
            <h6>Total Buyers</h6>
            <div class="kpi-number"><?php echo $total_buyers; ?></div>
        </div>
        <div class="kpi-card">
            <h6>Transactions</h6>
            <div class="kpi-number"><?php echo $total_trans; ?></div>
        </div>
        <div class="kpi-card">
            <h6>Total Sellers</h6>
            <div class="kpi-number"><?php echo $total_sellers; ?></div>
        </div>
        <div class="kpi-card">
            <h6>Low Stock</h6>
            <div class="kpi-number" style="color: red;"><?php echo $low_stock; ?></div>
        </div>
    </div>

    <!-- TRANSACTIONS TABLE -->
    <div class="table-container">
        <h3>Recent Transactions</h3>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Buyer Name</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Total (RM)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql_table = "SELECT o.order_id, u.full_name, o.order_created, o.order_status, o.total 
                              FROM orders o 
                              JOIN users u ON o.user_id = u.user_id 
                              ORDER BY o.order_created DESC LIMIT 5";
                $result_table = $conn->query($sql_table);
                
                if ($result_table && $result_table->num_rows > 0) {
                    while($row = $result_table->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>#". $row["order_id"] ."</td>";
                        echo "<td>". $row["full_name"] ."</td>";
                        echo "<td>". $row["order_created"] ."</td>";
                        echo "<td>". $row["order_status"] ."</td>";
                        echo "<td>RM ". number_format($row["total"], 2) ."</td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' style='text-align:center;'>No transactions found yet.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

</body>
</html>