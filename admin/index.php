<?php
require_once __DIR__ . '/../auth/guard.php';
require_role('admin');

$config = require __DIR__ . '/../includes/config.php';
$conn = new mysqli($config['db_host']??'127.0.0.1',$config['db_user']??'root',$config['db_pass']??'',$config['db_name']??'sarawakian_roots',$config['db_port']??3306);
if ($conn->connect_error){ die("DB Failed: ".$conn->connect_error); }

$total_buyers = $conn->query("SELECT COUNT(user_id) AS c FROM users")->fetch_assoc()['c'];
$low_stock    = $conn->query("SELECT COUNT(product_id) AS c FROM products WHERE product_stock<=5 AND product_available=1")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard - Sarawakian Roots</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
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
.badge-cancelled,.badge-failed,.badge-paid{background:#fee2e2;color:#991b1b;}
.filter-bar{display:flex;flex-wrap:wrap;gap:.75rem;align-items:end;}
.filter-bar label{font-size:.75rem;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:.25rem;}
.form-control,.form-select{border:1px solid #e5e7eb;border-radius:8px;font-size:.875rem;}
.btn-apply{background:#1e3a2f;color:#fff;border:none;border-radius:8px;padding:.5rem 1.25rem;font-weight:600;}
.btn-reset{background:#fff;color:#4b5563;border:1px solid #e5e7eb;border-radius:8px;padding:.5rem 1rem;font-weight:500;}
.chart-box{position:relative;height:280px;}
</style>
</head>
<body>
<nav class="navbar navbar-expand-lg mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php">Sarawakian Roots <span style="color:#6b7280;font-weight:400;font-size:0.9rem;">Admin</span></a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link active" href="index.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="approvals.php">Approvals</a></li>
        <li class="nav-item"><a class="nav-link" href="products.php">Manage Products</a></li>
        <li class="nav-item"><a class="nav-link" href="reports.php">Reports</a></li>
        <li class="nav-item"><a class="nav-link" href="audit-log.php">Audit Logs</a></li>
        <li class="nav-item"><a class="nav-link" href="settings.php">Settings</a></li>
        <li class="nav-item"><a class="nav-link" href="../index.php">View Home Page</a></li>
      </ul>
      <ul class="navbar-nav ms-auto"><li class="nav-item"><a class="nav-link text-danger" href="../auth/logout.php">Logout</a></li></ul>
    </div>
  </div>
</nav>
<div class="container pb-5">
  <div class="mb-4"><h1 class="fw-bold mb-1" style="color:#111827;">Dashboard Overview</h1><p class="text-muted mb-0">Welcome back! Here's what's happening with your store today.</p></div>

  <!-- KPI ROW -->
  <div class="row g-4 mb-4">
    <div class="col-md"><div class="modern-card p-4 h-100"><div class="kpi-label">Total Sales</div><div class="kpi-value" style="color:#1e3a2f;" id="kSales">–</div></div></div>
    <div class="col-md"><div class="modern-card p-4 h-100"><div class="kpi-label">Orders</div><div class="kpi-value" id="kOrders">–</div></div></div>
    <div class="col-md"><div class="modern-card p-4 h-100"><div class="kpi-label">Avg Order Value</div><div class="kpi-value" id="kAvg">–</div></div></div>
    <div class="col-md"><div class="modern-card p-4 h-100"><div class="kpi-label">Total Buyers</div><div class="kpi-value"><?= $total_buyers ?></div></div></div>
    <div class="col-md"><div class="modern-card p-4 h-100"><div class="kpi-label">Low Stock</div><div class="kpi-value" style="color:#dc2626;"><?= $low_stock ?></div></div></div>
  </div>

  <!-- FILTER BAR -->
  <div class="modern-card p-4 mb-4">
    <div class="filter-bar">
      <div><label>From</label><input type="date" id="fStart" class="form-control"></div>
      <div><label>To</label><input type="date" id="fEnd" class="form-control"></div>
      <div style="min-width:180px;"><label>Status</label>
        <select id="fStatus" class="form-select">
          <option value="">All real sales</option>
          <option value="confirmed">Confirmed</option>
          <option value="processing">Processing</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
          <option value="pending_payment">Pending payment</option>
        </select>
      </div>
      <button class="btn-apply" onclick="loadAll()">Apply</button>
      <button class="btn-reset" onclick="resetFilters()">Reset</button>
    </div>
  </div>

  <!-- CHARTS -->
  <div class="row g-4 mb-4">
    <div class="col-lg-6"><div class="modern-card p-4 h-100"><h5 class="fw-bold mb-3">Orders by Status</h5><div class="chart-box"><canvas id="statusChart"></canvas></div></div></div>
    <div class="col-lg-6"><div class="modern-card p-4 h-100"><h5 class="fw-bold mb-3">Sales by Category</h5><div class="chart-box"><canvas id="catChart"></canvas></div></div></div>
  </div>
  <div class="row g-4 mb-4">
    <div class="col-12"><div class="modern-card p-4"><h5 class="fw-bold mb-3">Sales Over Time</h5><div class="chart-box" style="height:300px;"><canvas id="timeChart"></canvas></div></div></div>
  </div>

  <div id="errBox" class="alert alert-danger d-none" style="border-radius:12px;"></div>

  <!-- RECENT TRANSACTIONS -->
  <div class="modern-card p-4">
    <h3 class="fw-bold mb-4" style="font-size:1.25rem;">Recent Transactions</h3>
    <div class="table-responsive"><table class="table">
      <thead><tr><th>Order ID</th><th>Buyer Name</th><th>Date</th><th>Status</th><th class="text-end">Total (RM)</th></tr></thead>
      <tbody>
      <?php
      $rt=$conn->query("SELECT o.order_id,u.full_name,o.order_created,o.order_status,o.total FROM orders o JOIN users u ON o.user_id=u.user_id ORDER BY o.order_created DESC LIMIT 5");
      if($rt&&$rt->num_rows>0){while($r=$rt->fetch_assoc()){$s=strtolower($r['order_status']);
        echo "<tr><td class='fw-medium'>#".$r['order_id']."</td><td>".htmlspecialchars($r['full_name'])."</td><td class='text-muted'>".$r['order_created']."</td><td><span class='badge-status badge-$s'>".ucfirst(str_replace('_',' ',$s))."</span></td><td class='text-end fw-medium'>RM ".number_format($r['total'],2)."</td></tr>";
      }} else {echo "<tr><td colspan='5' class='text-center text-muted py-4'>No transactions found yet.</td></tr>";}
      ?>
      </tbody></table></div>
  </div>
</div>

<script>
let cStatus,cCat,cTime;
const COLORS=['#1e3a2f','#3b82f6','#f59e0b','#10b981','#ef4444','#8b5cf6','#06b6d4'];
function destroy(){ if(cStatus)cStatus.destroy(); if(cCat)cCat.destroy(); if(cTime)cTime.destroy(); }
async function loadAll(){
  const p=new URLSearchParams();
  if(fStart.value)p.set('start',fStart.value);
  if(fEnd.value)p.set('end',fEnd.value);
  if(fStatus.value)p.set('status',fStatus.value);
  try{
    const res=await fetch('../api/reports.php?'+p.toString());
    if(!res.ok) throw new Error('HTTP '+res.status);
    const d=await res.json(); if(d.error) throw new Error(d.error);
    document.getElementById('kSales').textContent='RM '+Number(d.totals.revenue).toFixed(2);
    document.getElementById('kOrders').textContent=d.totals.orders;
    document.getElementById('kAvg').textContent='RM '+Number(d.totals.avg).toFixed(2);
    destroy();
    cStatus=new Chart(statusChart,{type:'doughnut',data:{labels:d.statusBreakdown.map(s=>s.status),datasets:[{data:d.statusBreakdown.map(s=>s.count),backgroundColor:COLORS,borderWidth:0}]},options:{plugins:{legend:{position:'bottom'}},maintainAspectRatio:false}});
    cCat=new Chart(catChart,{type:'bar',data:{labels:d.salesByCategory.map(s=>s.name),datasets:[{label:'RM',data:d.salesByCategory.map(s=>s.amount),backgroundColor:'#1e3a2f',borderRadius:6}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}},maintainAspectRatio:false}});
    cTime=new Chart(timeChart,{type:'line',data:{labels:d.salesOverTime.map(s=>s.date),datasets:[{label:'RM',data:d.salesOverTime.map(s=>s.amount),borderColor:'#3b82f6',backgroundColor:'rgba(59,130,246,.15)',fill:true,tension:.3}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}},maintainAspectRatio:false}});
  }catch(e){const b=document.getElementById('errBox');b.classList.remove('d-none');b.textContent='Load failed: '+e.message;}
}
function resetFilters(){fStart.value='';fEnd.value='';fStatus.value='';loadAll();}
loadAll();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>