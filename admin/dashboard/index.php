<?php
require_once __DIR__ . '/../../auth/guard.php';
require_role('admin');

// 1. FORCE ERRORS TO SHOW
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 2. CONNECT TO DATABASE (Using team's shared settings)
$config = require __DIR__ . '/../../includes/config.php';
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

// 3. GET THE NUMBERS
$sql_sales = "SELECT COALESCE(SUM(total), 0) AS total_sales FROM orders WHERE order_status IN ('shipped', 'delivered')";
$total_sales = $conn->query($sql_sales)->fetch_assoc()['total_sales'];

$sql_buyers = "SELECT COUNT(user_id) AS total_buyers FROM users";
$total_buyers = $conn->query($sql_buyers)->fetch_assoc()['total_buyers'];

$sql_sellers = "SELECT COUNT(seller_id) AS total_sellers FROM seller_profiles";
$total_sellers = $conn->query($sql_sellers)->fetch_assoc()['total_sellers'];

$sql_stock = "SELECT COUNT(product_id) AS low_stock FROM products WHERE product_stock <= 5 AND product_available = 1";
$low_stock = $conn->query($sql_stock)->fetch_assoc()['low_stock'];

$sql_trans = "SELECT COUNT(order_id) AS total_trans FROM orders";
$total_trans = $conn->query($sql_trans)->fetch_assoc()['total_trans'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Sarawakian Roots</title>
    
    <!-- Bootstrap & Google Fonts for a modern look -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: #f9fafb; /* Very light gray, like the screenshots */
            color: #1f2937;
        }
        
        /* Modern Navbar */
        .navbar { background-color: #ffffff; border-bottom: 1px solid #e5e7eb; padding: 1rem 0; }
        .navbar-brand { color: #1e3a2f !important; font-weight: 700; font-size: 1.25rem; } /* Brand Green */
        .nav-link { color: #4b5563 !important; font-weight: 500; }
        .nav-link:hover, .nav-link.active { color: #1e3a2f !important; }
        
        /* Modern Cards */
        .modern-card {
            background: #ffffff;
            border-radius: 16px;
            border: none;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s;
        }
        .modern-card:hover { transform: translateY(-2px); }
        
        .kpi-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; font-weight: 600; }
        .kpi-value { font-size: 1.875rem; font-weight: 700; color: #111827; margin-top: 0.5rem; }
        
        /* Modern Table */
        .table-container { background: #ffffff; border-radius: 16px; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
        .table { margin-bottom: 0; }
        .table thead th { border-bottom: 2px solid #f3f4f6; color: #6b7280; font-weight: 600; font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.05em; padding: 1rem; }
        .table td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid #f3f4f6; color: #374151; }
        .table tr:last-child td { border-bottom: none; }
        
        /* Status Badges */
        .badge-status { padding: 0.35em 0.65em; font-size: 0.75em; font-weight: 600; border-radius: 9999px; }
        .badge-delivered { background-color: #d1fae5; color: #065f46; }
        .badge-shipped { background-color: #dbeafe; color: #1e40af; }
        .badge-processing { background-color: #fef3c7; color: #92400e; }
        .badge-pending { background-color: #f3f4f6; color: #374151; }
        .badge-cancelled { background-color: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <!-- CLEAN WHITE NAVBAR -->
    <nav class="navbar navbar-expand-lg mb-4">
      <div class="container">
        <a class="navbar-brand" href="#">Sarawakian Roots <span style="color: #6b7280; font-weight: 400; font-size: 0.9rem;">Admin</span></a>
        <div class="collapse navbar-collapse">
          <ul class="navbar-nav me-auto">
            <li class="nav-item"><a class="nav-link active" href="index.php">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="../approve_products.php">Approvals</a></li>
            <li class="nav-item"><a class="nav-link" href="../manage_products.php">Manage Products</a></li>
            <li class="nav-item"><a class="nav-link" href="../../index.php">View Home Page</a></li>
          </ul>
          <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link text-danger" href="../../auth/logout.php">Logout</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <div class="container pb-5">
        <!-- Clean Header -->
        <div class="mb-4">
            <h1 class="fw-bold mb-1" style="color: #111827;">Dashboard Overview</h1>
            <p class="text-muted mb-0">Welcome back! Here's what's happening with your store today.</p>
        </div>

        <!-- MODERN KPI CARDS -->
        <div class="row g-4 mb-5">
            <div class="col-md">
                <div class="modern-card p-4 h-100">
                    <div class="kpi-label">Total Sales</div>
                    <div class="kpi-value" style="color: #1e3a2f;">RM <?php echo number_format($total_sales, 2); ?></div>
                </div>
            </div>
            <div class="col-md">
                <div class="modern-card p-4 h-100">
                    <div class="kpi-label">Total Buyers</div>
                    <div class="kpi-value"><?php echo $total_buyers; ?></div>
                </div>
            </div>
            <div class="col-md">
                <div class="modern-card p-4 h-100">
                    <div class="kpi-label">Transactions</div>
                    <div class="kpi-value"><?php echo $total_trans; ?></div>
                </div>
            </div>
            <div class="col-md">
                <div class="modern-card p-4 h-100">
                    <div class="kpi-label">Total Sellers</div>
                    <div class="kpi-value"><?php echo $total_sellers; ?></div>
                </div>
            </div>
            <div class="col-md">
                <div class="modern-card p-4 h-100">
                    <div class="kpi-label">Low Stock Alert</div>
                    <div class="kpi-value" style="color: #dc2626;"><?php echo $low_stock; ?></div>
                </div>
            </div>
        </div>

        <!-- MODERN TRANSACTIONS TABLE -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="fw-bold mb-0" style="font-size: 1.25rem;">Recent Transactions</h3>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Buyer Name</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th class="text-end">Total (RM)</th>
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
                                $status = strtolower($row["order_status"]);
                                echo "<tr>";
                                echo "<td class='fw-medium'>#". $row["order_id"] ."</td>";
                                echo "<td>". htmlspecialchars($row["full_name"]) ."</td>";
                                echo "<td class='text-muted'>". $row["order_created"] ."</td>";
                                echo "<td><span class='badge-status badge-{$status}'>" . ucfirst($status) . "</span></td>";
                                echo "<td class='text-end fw-medium'>RM ". number_format($row["total"], 2) ."</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center text-muted py-4'>No transactions found yet.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>