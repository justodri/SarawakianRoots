<?php
require_once __DIR__ . '/../auth/guard.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
requireAdmin();

try { $pdo = db(); } catch (Throwable $e){ error_log($e->getMessage()); http_response_code(500); exit('Service temporarily unavailable.'); }

$per_page = 15;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

$filter = $_GET['status'] ?? '';
$where = "";
$params = [];

if ($filter !== '') {
    $where = "WHERE o.order_status = ?";
    $params[] = $filter;
}

// --- CALCULATED VALUES (KPIs) ---
$st = $pdo->prepare("SELECT AVG(o.total) as avg_val, SUM(o.total) as total_rev, COUNT(*) as cnt FROM orders o $where");
$st->execute($params);
$stats = $st->fetch(PDO::FETCH_ASSOC);

$st = $pdo->prepare("SELECT COALESCE(SUM(oi.commission_amount),0) as total_comm FROM order_items oi JOIN orders o ON oi.order_id = o.order_id $where");
$st->execute($params);
$comm = (float)$st->fetchColumn();

// --- PAGINATION COUNT ---
$st = $pdo->prepare("SELECT COUNT(*) FROM orders o $where");
$st->execute($params);
$total_rows = (int)$st->fetchColumn();
$total_pages = max(1, (int)ceil($total_rows / $per_page));

// --- FETCH DATA WITH LIMIT/OFFSET ---
$st = $pdo->prepare("SELECT o.order_id, u.full_name, o.order_created, o.order_status, o.total 
                     FROM orders o JOIN users u ON o.user_id=u.user_id 
                     $where ORDER BY o.order_created DESC LIMIT ? OFFSET ?");
foreach($params as $i => $v){ $st->bindValue($i+1, $v); }
$st->bindValue(count($params)+1, $per_page, PDO::PARAM_INT);
$st->bindValue(count($params)+2, $offset, PDO::PARAM_INT);
$st->execute(); 
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

// Filter dropdown options
$opts = []; 
$res = $pdo->query("SELECT DISTINCT order_status FROM orders ORDER BY order_status");
while($s = $res->fetch(PDO::FETCH_ASSOC)) $opts[] = $s['order_status'];

$active = 'reports';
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
.badge-completed{background:#d1fae5;color:#065f46;}
.badge-processing,.badge-confirmed{background:#fef3c7;color:#92400e;}
.badge-pending,.badge-pending_payment{background:#f3f4f6;color:#374151;}
.badge-cancelled,.badge-failed{background:#fee2e2;color:#991b1b;}
.form-select{border:1px solid #e5e7eb;border-radius:8px;font-size:.875rem;}
.btn-print{background:#1e3a2f;color:#fff;border:none;border-radius:8px;padding:.5rem 1.25rem;font-size:.875rem;font-weight:500;}
.btn-print:hover{background:#142920;color:#fff;}
.pagination .page-link{color:#1e3a2f;border:1px solid #e5e7eb;margin:0 2px;border-radius:6px;}
.pagination .page-item.active .page-link{background:#1e3a2f;color:#fff;border-color:#1e3a2f;}
@media print{ .navbar,.filter-row,.btn-print,.pagination{display:none!important;} body{background:#fff;} .modern-card{box-shadow:none;} }
</style>
</head>
<body>
<?php include __DIR__.'/../includes/admin_nav.php'; ?>
<div class="container pb-5">
  <div class="d-flex justify-content-between align-items-start mb-4">
    <div><h1 class="fw-bold mb-1" style="color:#111827;">Transaction Report</h1><p class="text-muted mb-0">Full list of orders and payments.</p></div>
    <button class="btn-print" onclick="window.print()">🖨️ Print / Save PDF</button>
  </div>

  <!-- KPI ROW -->
  <div class="row g-4 mb-4">
    <div class="col-md-3"><div class="modern-card p-4"><div class="kpi-label">Avg Order Value</div><div class="kpi-value" style="color:#3b82f6;">RM <?= number_format($stats['avg_val']??0, 2) ?></div></div></div>
    <div class="col-md-3"><div class="modern-card p-4"><div class="kpi-label">Total Commission</div><div class="kpi-value" style="color:#10b981;">RM <?= number_format($comm, 2) ?></div></div></div>
    <div class="col-md-3"><div class="modern-card p-4"><div class="kpi-label">Total Revenue</div><div class="kpi-value" style="color:#1e3a2f;">RM <?= number_format($stats['total_rev']??0, 2) ?></div></div></div>
    <div class="col-md-3"><div class="modern-card p-4"><div class="kpi-label">Transactions</div><div class="kpi-value"><?= (int)($stats['cnt']??0) ?></div></div></div>
  </div>

  <!-- FILTER -->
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

  <!-- TABLE -->
  <div class="modern-card p-4">
    <div class="table-responsive"><table class="table">
      <thead><tr><th>Order ID</th><th>Buyer</th><th>Date</th><th>Status</th><th class="text-end">Total (RM)</th></tr></thead>
      <tbody>
      <?php if($rows): foreach($rows as $r): $s=strtolower($r['order_status']); ?>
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

    <!-- PAGINATION LINKS -->
    <?php if($total_pages > 1): $qs = $filter ? '&status='.urlencode($filter) : ''; $sp=max(1,$page-2); $ep=min($total_pages,$page+2); ?>
    <nav class="mt-4"><ul class="pagination justify-content-center mb-0">
      <?php if($page > 1): ?><li class="page-item"><a class="page-link" href="?page=<?= $page-1 ?><?= $qs ?>">Prev</a></li><?php endif; ?>
      <?php for($i=$sp; $i<=$ep; $i++): ?><li class="page-item <?= $i==$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?><?= $qs ?>"><?= $i ?></a></li><?php endfor; ?>
      <?php if($page < $total_pages): ?><li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?><?= $qs ?>">Next</a></li><?php endif; ?>
    </ul></nav>
    <?php endif; ?>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>