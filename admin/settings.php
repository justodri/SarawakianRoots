<?php
// admin/settings.php — Platform fee & commission settings (Member 4)
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireAdmin();

$pdo      = db();
$admin_id = (int)currentUser()['user_id'];
$error    = '';

// Ensure default keys exist
$pdo->exec(
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
     ('commission_rate', '10.00'),
     ('delivery_fee', '8.00'),
     ('service_fee', '2.00')"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $commission = filter_input(INPUT_POST, 'commission_rate', FILTER_VALIDATE_FLOAT);
        $delivery   = filter_input(INPUT_POST, 'delivery_fee', FILTER_VALIDATE_FLOAT);
        $service    = filter_input(INPUT_POST, 'service_fee', FILTER_VALIDATE_FLOAT);

        // Matches order_items CHECK constraint: commission_rate BETWEEN 0 AND 30
        if ($commission === false || $commission === null || $commission < 0 || $commission > 30) {
            $error = 'Commission rate must be between 0.00% and 30.00%.';
        } elseif ($delivery === false || $delivery === null || $delivery < 0 || $delivery > 500) {
            $error = 'Delivery fee must be RM 0.00 or higher.';
        } elseif ($service === false || $service === null || $service < 0 || $service > 500) {
            $error = 'Service fee must be RM 0.00 or higher.';
        } else {
            $newValues = [
                'commission_rate' => number_format($commission, 2, '.', ''),
                'delivery_fee'    => number_format($delivery, 2, '.', ''),
                'service_fee'     => number_format($service, 2, '.', ''),
            ];

            $currentStmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
            $oldValues   = $currentStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $pdo->beginTransaction();
            try {
                $upd   = $pdo->prepare("UPDATE settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?");
                $audit = $pdo->prepare(
                    "INSERT INTO audit_logs (admin_id, entity_type, entity_id, field_name, old_value, new_value)
                     VALUES (?, 'settings', 0, ?, ?, ?)"
                );

                foreach ($newValues as $key => $val) {
                    $old = $oldValues[$key] ?? null;
                    $upd->execute([$val, $admin_id, $key]);
                    if ($old !== $val) {
                        $audit->execute([$admin_id, $key, $old, $val]);
                    }
                }

                $pdo->commit();
                header('Location: settings.php?saved=1');
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Failed to save settings. Please try again.';
            }
        }
    }
}

$rows = $pdo->query(
    "SELECT s.setting_key, s.setting_value, s.updated_at, u.full_name AS updated_by_name
     FROM settings s
     LEFT JOIN users u ON u.user_id = s.updated_by"
)->fetchAll();

$settings = [];
foreach ($rows as $r) {
    $settings[$r['setting_key']] = $r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Platform Settings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
body{font-family:'Inter',sans-serif;background:#f9fafb;color:#1f2937;}
.navbar{background:#fff;border-bottom:1px solid #e5e7eb;padding:1rem 0;}
.navbar-brand{color:#1e3a2f!important;font-weight:700;font-size:1.25rem;}
.nav-link{color:#4b5563!important;font-weight:500;}
.nav-link:hover,.nav-link.active{color:#1e3a2f!important;}
.modern-card{background:#fff;border-radius:16px;border:none;box-shadow:0 4px 6px -1px rgba(0,0,0,.05),0 2px 4px -1px rgba(0,0,0,.03);}
.form-control{border:1px solid #e5e7eb;border-radius:8px;padding:.55rem .75rem;font-size:.9rem;}
.form-control:focus{border-color:#1e3a2f;box-shadow:0 0 0 3px rgba(30,58,47,.1);}
.btn-save{background:#1e3a2f;color:#fff;border:none;border-radius:8px;padding:.55rem 1.5rem;font-size:.9rem;font-weight:500;}
.btn-save:hover{background:#142920;color:#fff;}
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
        <li class="nav-item"><a class="nav-link" href="categories.php">Categories</a></li>
        <li class="nav-item"><a class="nav-link active" href="settings.php">Settings</a></li>
        <li class="nav-item"><a class="nav-link" href="reports.php">Reports</a></li>
        <li class="nav-item"><a class="nav-link" href="../index.php">View Home Page</a></li>
      </ul>
      <ul class="navbar-nav ms-auto"><li class="nav-item"><a class="nav-link text-danger" href="../auth/logout.php">Logout</a></li></ul>
    </div>
  </div>
</nav>

<div class="container pb-5" style="max-width: 760px;">
  <div class="mb-4">
    <h1 class="fw-bold mb-1" style="color:#111827;">Platform Settings</h1>
    <p class="text-muted mb-0">Configure commission rates and standard checkout fees.</p>
  </div>

  <?php if (isset($_GET['saved'])): ?>
    <div class="alert alert-success border-0 shadow-sm" style="border-radius:12px;">Settings saved successfully!</div>
  <?php elseif ($error !== ''): ?>
    <div class="alert alert-danger border-0 shadow-sm" style="border-radius:12px;"><?= e($error) ?></div>
  <?php endif; ?>

  <div class="modern-card p-4">
    <form method="POST">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <div class="mb-3">
        <label for="commission_rate" class="form-label fw-medium">Seller Commission Rate (%)</label>
        <input type="number" step="0.01" min="0" max="30" id="commission_rate" name="commission_rate"
               class="form-control" value="<?= e($settings['commission_rate']['setting_value'] ?? '10.00') ?>" required>
        <div class="form-text">Platform commission deducted from each order item (0% to 30%).</div>
      </div>

      <div class="mb-3">
        <label for="delivery_fee" class="form-label fw-medium">Standard Delivery Fee (RM)</label>
        <input type="number" step="0.01" min="0" max="500" id="delivery_fee" name="delivery_fee"
               class="form-control" value="<?= e($settings['delivery_fee']['setting_value'] ?? '8.00') ?>" required>
        <div class="form-text">Default delivery charge applied at checkout.</div>
      </div>

      <div class="mb-4">
        <label for="service_fee" class="form-label fw-medium">Platform Service Fee (RM)</label>
        <input type="number" step="0.01" min="0" max="500" id="service_fee" name="service_fee"
               class="form-control" value="<?= e($settings['service_fee']['setting_value'] ?? '2.00') ?>" required>
        <div class="form-text">Flat buyer service fee per order.</div>
      </div>

      <div class="d-flex justify-content-between align-items-center pt-2 border-top">
        <div class="small text-muted">
          <?php if (!empty($settings['commission_rate']['updated_at'])): ?>
            Last updated: <?= e($settings['commission_rate']['updated_at']) ?>
            <?php if (!empty($settings['commission_rate']['updated_by_name'])): ?>
              by <?= e($settings['commission_rate']['updated_by_name']) ?>
            <?php endif; ?>
          <?php endif; ?>
        </div>
        <button type="submit" class="btn btn-save">Save Settings</button>
      </div>
    </form>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>