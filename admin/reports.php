<?php
require_once __DIR__ . '/../auth/guard.php';
require_role('admin');

$config = require __DIR__ . '/../includes/config.php';
$conn = new mysqli($config['db_host']??'127.0.0.1',$config['db_user']??'root',$config['db_pass']??'',$config['db_name']??'sarawakian_roots',$config['db_port']??3306);
if ($conn->connect_error){ die("DB Failed: ".$conn->connect_error); }

$filter = $_GET['status'] ?? '';
$statuses = $conn->query("SELECT DISTINCT order_status FROM orders ORDER BY order_status");
$opts = []; while($s=$statuses->fetch_assoc()) $opts[]=$s['order_status'];

if($filter){
  $stmt=$conn->prepare("SELECT o.order_id,u.full_name,o.order_created,o.order_status,o.total FROM orders o JOIN users u ON o.user_id=u.user_id WHERE o.order_status=? ORDER BY o.order_created DESC");
  $stmt->bind_param("s",$filter); $stmt->execute(); $rows=$stmt->get_result();
} else {
  $rows=$conn->query("SELECT o.order_id,u.full_name,o.order_created,o.order_status,o.total FROM orders o JOIN users u ON o.user_id=u.user_id ORDER BY o.order_created DESC");
}
// summary of currently shown set
$shown=0; $sum=0; $tmp=[];
while($r=$rows->fetch_assoc()){ $tmp[]=$r; $shown++; $sum+=$r['total']; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Transaction Report</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif;background:#f9fafb;color:#1f2937;}
.navbar{background:#fff;border-bottom:1px solid #e5e7eb;padding:1rem 0;}
.navbar-brand{color:#1e3a2f!important;font-weight:700;font-size:1.25rem;}
.nav-link{color:#4b5563!important;font-weight:500;}
.nav-link:hover,.nav-link.active{color:#1e3a2f!important;}
.modern-card{background:#fff;border-radius:16px;border:none;box-shadow:0 4px 6px -1px rgba(0,0,0,.05),0 2px 4px -1px rgba(0,0,0,.03);}
.kpi-label{font-size:.75rem;text-transform:uppercase;letter-spacing:.05em;color:#6b7280;font-weight:600;}
.kpi-value{font-size:1.875rem;font-weight:700;color:#111827;margin-top:.5rem;}
.table{margin-bottom:0;}
.table thead th{border-bottom:2px solid #f3f4f6;color:#6b7280;font-weight:600;font-size:.875rem;text-transform:uppercase;letter-spacing:.05em;padding:1rem;background:#fafafa;}
.table td{padding:1rem;vertical-align:middle;border-bottom:1px solid #f3f4f6;color:#374151;}
.table tr:last-child td{border-bottom:none;}
.badge-status{padding:.35em .65em;font-size:.75em;font-weight:600;border-radius:9999px;}
.badge-delivered,.badge-completed{background:#d1fae5;color:#065f46;}
.badge-shipped{background:#dbeafe;color:#1e40af;}
.badge-processing,.badge-confirmed{background:#fef3c7;color:#92400e;}
.badge-pending{background:#f3f4f6;color:#374151;}
.badge-cancelled,.badge-failed{background:#fee2e2;color:#991b1b;}
.form-select{border:1px solid #e5e7eb;border-radius:8px;font-size:.875rem;}
.btn-print{background:#1e3a2f;color:#fff;border:none;border-radius:8px;padding:.5rem 1.25rem;font-size:.875rem;font-weight:500;}
.btn-print:hover{background:#142920;color:#fff;}
@media print{ .navbar,.filter-row,.btn-print{display:none!important;} body{background:#fff;} .modern-card{box-shadow:none;} }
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
        <li class="nav-item"><a class="nav-link active" href="reports.php">Reports</a></li>
        <li class="nav-item"><a class="nav-link" href="settings.php">Settings</a></li>
        <li class="nav-item"><a class="nav-link" href="../index.php">View Home Page</a></li>
      </ul>
      <ul class="navbar-nav ms-auto"><li class="nav-item"><a class="nav-link text-danger" href="../auth/logout.php">Logout</a></li></ul>
    </div>
  </div>
</nav>
<div class="container pb-5">
  <div class="d-flex justify-content-between align-items-start mb-4">
    <div><h1 class="fw-bold mb-1" style="color:#111827;">Transaction Report</h1><p class="text-muted mb-0">Full list of orders and payments.</p></div>
    <button class="btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-md-6"><div class="modern-card p-4"><div class="kpi-label">Transactions Shown</div><div class="kpi-value"><?= $shown ?></div></div></div>
    <div class="col-md-6"><div class="modern-card p-4"><div class="kpi-label">Total Value</div><div class="kpi-value" style="color:#1e3a2f;">RM <?= number_format($sum,2) ?></div></div></div>
  </div>

  <div class="modern-card p-4 mb-4 filter-row">
    <form method="GET" class="d-flex gap-2 align-items-center">
      <label class="fw-medium me-2" style="font-size:.875rem;">Filter by status:</label>
      <select name="status" class="form-select" style="max-width:220px;" onchange="this.form.submit()">
        <option value="">All statuses</option>
        <?php foreach($opts as $o): ?><option value="<?= htmlspecialchars($o) ?>" <?= $filter===$o?'selected':'' ?>><?= ucfirst($o) ?></option><?php endforeach; ?>
      </select>
      <?php if($filter): ?><a href="reports.php" class="btn btn-sm btn-outline-secondary">Clear</a><?php endif; ?>
    </form>
  </div>

  <div class="modern-card p-4">
    <div class="table-responsive"><table class="table">
      <thead><tr><th>Order ID</th><th>Buyer</th><th>Date</th><th>Status</th><th class="text-end">Total (RM)</th></tr></thead>
      <tbody>
      <?php if($shown>0): foreach($tmp as $r): $s=strtolower($r['order_status']); ?>
        <tr>
          <td class="fw-medium">#<?= $r['order_id'] ?></td>
          <td><?= htmlspecialchars($r['full_name']) ?></td>
          <td class="text-muted"><?= $r['order_created'] ?></td>
          <td><span class="badge-status badge-<?= $s ?>"><?= ucfirst($s) ?></span></td>
          <td class="text-end fw-medium">RM <?= number_format($r['total'],2) ?></td>
        </tr>
      <?php endforeach; else: ?>
        <tr><td colspan="5" class="text-center text-muted py-4">No transactions found<?= $filter?' for "'.htmlspecialchars($filter).'"':'' ?>.</td></tr>
      <?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>