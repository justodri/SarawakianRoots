<?php
require_once __DIR__ . '/../auth/guard.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/audit.php';

requireAdmin();

try { $pdo = db(); } catch (Throwable $e){ error_log($e->getMessage()); http_response_code(500); exit('Service temporarily unavailable.'); }
$admin = currentUser();

// --- HANDLE UPDATE ---
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_product'])) {
    // 1. CSRF Check
    if (!csrf_check()) { http_response_code(403); exit('Invalid CSRF token.'); }
    
    // 2. Input Validation
    $pid = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $pn  = trim($_POST['product_name'] ?? '');
    $pp  = filter_var($_POST['product_price'] ?? null, FILTER_VALIDATE_FLOAT);
    $ps  = filter_var($_POST['product_stock'] ?? null, FILTER_VALIDATE_INT);
    $pa  = isset($_POST['product_available']) ? 1 : 0;
    
    if (!$pid || $pid<1 || $pn==='' || $pp===false || $pp<0 || $ps===false || $ps<0) {
        http_response_code(400); exit('Invalid input data.');
    }

    try {
        $pdo->beginTransaction();
        
        // Lock row to prevent race conditions
        $stmt=$pdo->prepare("SELECT product_name,product_price,product_stock,product_available FROM products WHERE product_id=? FOR UPDATE");
        $stmt->execute([$pid]); 
        $old=$stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$old){ throw new RuntimeException('Product not found.'); }
        
        // Update
        $stmt=$pdo->prepare("UPDATE products SET product_name=?,product_price=?,product_stock=?,product_available=? WHERE product_id=?");
        $stmt->execute([$pn,$pp,$ps,$pa,$pid]);
        
        // 3. Audit Logging (only log what actually changed)
        $changed=[];
        if($old['product_name']!==$pn) $changed['product_name']=[$old['product_name'],$pn];
        if((float)$old['product_price']!==$pp) $changed['product_price']=[(float)$old['product_price'],$pp];
        if((int)$old['product_stock']!==$ps) $changed['product_stock']=[(int)$old['product_stock'],$ps];
        if((int)$old['product_available']!==$pa) $changed['product_available']=[(int)$old['product_available'],$pa];
        
        foreach($changed as $field=>$vals){
            if(!logAudit($pdo,(int)$admin['user_id'],'products',$pid,$field,(string)$vals[0],(string)$vals[1])) throw new RuntimeException('Audit logging failed.');
        }
        
        $pdo->commit();
        header("Location: products.php?updated=1"); exit;
    } catch (Throwable $e){
        if($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage()); http_response_code(500); exit('Unable to update product.');
    }
}

// --- FETCH DATA ---
$result=$pdo->query("SELECT p.*,s.shop_name FROM products p LEFT JOIN seller_profiles s ON p.seller_id=s.seller_id ORDER BY p.posted_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$active='products';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Manage Products</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif;background:#f9fafb;color:#1f2937;}
.navbar{background:#fff;border-bottom:1px solid #e5e7eb;padding:1rem 0;}
.navbar-brand{color:#1e3a2f!important;font-weight:700;font-size:1.25rem;}
.nav-link{color:#4b5563!important;font-weight:500;}
.nav-link:hover,.nav-link.active{color:#1e3a2f!important;}
.modern-card{background:#fff;border-radius:16px;border:none;box-shadow:0 4px 6px -1px rgba(0,0,0,.05),0 2px 4px -1px rgba(0,0,0,.03);}
.table{margin-bottom:0;}
.table thead th{border-bottom:2px solid #f3f4f6;color:#6b7280;font-weight:600;font-size:.875rem;text-transform:uppercase;letter-spacing:.05em;padding:1rem;background:#fafafa;}
.table td{padding:1rem;vertical-align:middle;border-bottom:1px solid #f3f4f6;color:#374151;}
.table tr:last-child td{border-bottom:none;}
.form-control{border:1px solid #e5e7eb;border-radius:8px;padding:.5rem .75rem;font-size:.875rem;}
.form-control:focus{border-color:#1e3a2f;box-shadow:0 0 0 3px rgba(30,58,47,.1);}
.badge-status{padding:.35em .65em;font-size:.75em;font-weight:600;border-radius:9999px;}
.badge-approved{background:#d1fae5;color:#065f46;}
.badge-rejected{background:#fee2e2;color:#991b1b;}
.badge-pending{background:#fef3c7;color:#92400e;}
.btn-save{background:#1e3a2f;color:#fff;border:none;border-radius:8px;padding:.4rem 1rem;font-size:.875rem;font-weight:500;}
.btn-save:hover{background:#142920;color:#fff;}
</style>
</head>
<body>
<?php include __DIR__.'/../includes/admin_nav.php'; ?>
<div class="container pb-5">
  <div class="mb-4"><h1 class="fw-bold mb-1" style="color:#111827;">Manage All Products</h1><p class="text-muted mb-0">Edit product details, pricing, and availability.</p></div>
  <?php if(isset($_GET['updated'])): ?><div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">Product updated successfully!</div><?php endif; ?>
  <?php if($result): ?>
    <div class="modern-card p-4"><div class="table-responsive"><table class="table">
      <thead><tr><th>ID</th><th>Product Name</th><th>Seller</th><th>Price (RM)</th><th>Stock</th><th>Status</th><th>Available</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($result as $row): ?>
        <tr>
          <td class="text-muted"><?= (int)$row['product_id'] ?></td>
          <td><form method="POST" class="d-flex gap-2 align-items-center">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="product_id" value="<?= (int)$row['product_id'] ?>">
            <input type="text" name="product_name" value="<?= e($row['product_name']) ?>" class="form-control" style="min-width:200px;"></td>
          <td><?= e($row['shop_name']??'Unknown') ?></td>
          <td><input type="number" name="product_price" value="<?= $row['product_price'] ?>" step="0.01" min="0" class="form-control" style="width:100px;"></td>
          <td><input type="number" name="product_stock" value="<?= $row['product_stock'] ?>" min="0" class="form-control" style="width:80px;"></td>
          <td><span class="badge-status badge-<?= e($row['product_status']) ?>"><?= ucfirst(e($row['product_status'])) ?></span></td>
          <td><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="product_available" <?= $row['product_available']?'checked':'' ?> style="cursor:pointer;"></div></td>
          <td><button type="submit" name="update_product" class="btn btn-save">Save</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody></table></div></div>
  <?php else: ?>
    <div class="modern-card p-4 text-center text-muted">No products found.</div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>