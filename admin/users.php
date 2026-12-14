<?php
// admin/users.php  (M2)
// Admin page for buyers and sellers:
//   - search and filter users (name / email / shop, role, account status, shop status)
//   - suspend or re-activate an account (a suspended user is logged out on their next click)
//   - approve or reject seller applications (sets verification_status AND shop_verified)
// Every change is saved in the audit log (M8's logAudit). Admin accounts can't be changed here.
require_once __DIR__ . '/../includes/auth.php';      // requireAdmin(), currentUser() (M2)
require_once __DIR__ . '/../includes/db.php';        // database connection (M1)
require_once __DIR__ . '/../includes/security.php';  // e(), csrf_token(), csrf_check() (M8)
require_once __DIR__ . '/../includes/audit.php';     // logAudit() (M8)

$pdo = authPdo();
requireAdmin();
$adminId = (int)currentUser()['user_id'];

const USERS_PER_PAGE = 15;
const ROLE_LABELS    = ['buyer' => 'Buyer', 'seller' => 'Seller', 'admin' => 'Admin'];
const STATUS_LABELS  = ['active' => 'Active', 'suspended' => 'Suspended', 'deleted' => 'Deleted'];
const SHOP_LABELS    = ['pending' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected'];

/** Keep only the filters we know (also used for the "back" link after an action). */
function userFilters(array $in): array
{
    $f = [
        'q'      => mb_substr(trim((string)($in['q'] ?? '')), 0, 100),
        'role'   => (string)($in['role'] ?? ''),
        'status' => (string)($in['status'] ?? ''),
        'shop'   => (string)($in['shop'] ?? ''),
        'page'   => max(1, (int)($in['page'] ?? 1)),
    ];
    if (!isset(ROLE_LABELS[$f['role']]))     { $f['role'] = ''; }
    if (!isset(STATUS_LABELS[$f['status']])) { $f['status'] = ''; }
    if (!isset(SHOP_LABELS[$f['shop']]))     { $f['shop'] = ''; }
    return $f;
}

function usersUrl(array $f, array $change = []): string
{
    $q = array_filter(array_merge($f, $change), fn($v) => $v !== '' && $v !== 1 && $v !== null);
    return 'users.php' . ($q ? '?' . http_build_query($q) : '');
}

// ---------------------------------------------------------------------------
// Actions (POST): suspend / activate / approve_seller / reject_seller
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back   = userFilters($_POST);
    $action = (string)($_POST['action'] ?? '');
    $userId = (int)($_POST['user_id'] ?? 0);
    $flash  = ['danger', 'Something went wrong. Nothing was changed.'];

    if (!csrf_check()) {
        $flash = ['danger', 'Your session expired. Please try again.'];
    } else {
        try {
            $pdo->beginTransaction();

            // Lock the user (and their shop) so two admins can't change it at the same time
            $st = $pdo->prepare('SELECT u.user_id, u.full_name, u.user_role, u.user_status,
                                        s.seller_id, s.shop_name, s.verification_status
                                   FROM users u
                                   LEFT JOIN seller_profiles s ON s.user_id = u.user_id
                                  WHERE u.user_id = ? FOR UPDATE');
            $st->execute([$userId]);
            $user = $st->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $flash = ['danger', 'That user no longer exists.'];
            } elseif ($user['user_role'] === 'admin') {
                $flash = ['danger', 'Admin accounts can\'t be changed here.'];
            } elseif ($action === 'suspend' || $action === 'activate') {
                $from = $action === 'suspend' ? 'active' : 'suspended';
                $to   = $action === 'suspend' ? 'suspended' : 'active';
                if ($user['user_status'] !== $from) {
                    $flash = ['warning', e($user['full_name']) . ' is already ' . strtolower(STATUS_LABELS[$user['user_status']] ?? $user['user_status']) . '.'];
                } else {
                    $pdo->prepare('UPDATE users SET user_status = ? WHERE user_id = ?')->execute([$to, $userId]);
                    logAudit($pdo, $adminId, 'user', $userId, 'user_status', $from, $to);
                    $flash = ['success', e($user['full_name']) . ($to === 'suspended'
                        ? ' was suspended and will be logged out.'
                        : ' was re-activated.')];
                }
            } elseif ($action === 'approve_seller' || $action === 'reject_seller') {
                $to = $action === 'approve_seller' ? 'approved' : 'rejected';
                if ($user['seller_id'] === null) {
                    $flash = ['danger', e($user['full_name']) . ' has no shop application.'];
                } elseif ($user['verification_status'] === $to) {
                    $flash = ['warning', e($user['shop_name']) . ' is already ' . $to . '.'];
                } else {
                    $pdo->prepare('UPDATE seller_profiles SET verification_status = ?, shop_verified = ? WHERE seller_id = ?')
                        ->execute([$to, $to === 'approved' ? 1 : 0, $user['seller_id']]);
                    logAudit($pdo, $adminId, 'seller_profile', (int)$user['seller_id'], 'verification_status',
                             $user['verification_status'], $to);
                    // An approved shop always belongs to a seller account
                    if ($to === 'approved' && $user['user_role'] !== 'seller') {
                        $pdo->prepare("UPDATE users SET user_role = 'seller' WHERE user_id = ?")->execute([$userId]);
                        logAudit($pdo, $adminId, 'user', $userId, 'user_role', $user['user_role'], 'seller');
                    }
                    $flash = ['success', e($user['shop_name']) . ($to === 'approved'
                        ? ' was approved. The seller can now list products.'
                        : ' was rejected. The seller can update it and re-apply.')];
                }
            } else {
                $flash = ['danger', 'Unknown action.'];
            }

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('admin/users.php action failed: ' . $ex->getMessage());
            $flash = ['danger', 'Something went wrong. Nothing was changed.'];
        }
    }

    $_SESSION['users_flash'] = $flash;
    header('Location: ' . usersUrl($back));   // Post/Redirect/Get: refresh won't repeat the action
    exit;
}

// ---------------------------------------------------------------------------
// List
// ---------------------------------------------------------------------------
$f     = userFilters($_GET);
$flash = $_SESSION['users_flash'] ?? null;
unset($_SESSION['users_flash']);

// Numbers for the summary cards
$summary = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(u.user_role = 'buyer')  AS buyers,
            SUM(u.user_role = 'seller') AS sellers,
            SUM(u.user_status = 'suspended') AS suspended,
            (SELECT COUNT(*) FROM seller_profiles WHERE verification_status = 'pending') AS pending_shops
       FROM users u"
)->fetch(PDO::FETCH_ASSOC);

// Seller applications waiting for a decision (shown at the top)
$applications = $pdo->query(
    "SELECT u.user_id, u.full_name, u.user_email, u.user_status, s.shop_name, u.address_city AS shop_town, s.description
       FROM seller_profiles s JOIN users u ON u.user_id = s.user_id
      WHERE s.verification_status = 'pending'
      ORDER BY s.seller_id"
)->fetchAll(PDO::FETCH_ASSOC);

// Filtered list
$where  = [];
$params = [];
if ($f['q'] !== '') {
    $where[] = '(u.full_name LIKE ? OR u.user_email LIKE ? OR s.shop_name LIKE ?)';
    $like = '%' . addcslashes($f['q'], '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
if ($f['role'] !== '')   { $where[] = 'u.user_role = ?';           $params[] = $f['role']; }
if ($f['status'] !== '') { $where[] = 'u.user_status = ?';         $params[] = $f['status']; }
if ($f['shop'] !== '')   { $where[] = 's.verification_status = ?'; $params[] = $f['shop']; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM users u LEFT JOIN seller_profiles s ON s.user_id = u.user_id $whereSql");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / USERS_PER_PAGE));
$f['page'] = min($f['page'], $pages);

$st = $pdo->prepare(
    "SELECT u.user_id, u.full_name, u.user_email, u.user_phone, u.address_city, u.user_role, u.user_status,
            u.account_created, s.seller_id, s.shop_name, u.address_city AS shop_town, s.verification_status
       FROM users u
       LEFT JOIN seller_profiles s ON s.user_id = u.user_id
       $whereSql
      ORDER BY u.account_created DESC, u.user_id DESC
      LIMIT " . USERS_PER_PAGE . ' OFFSET ' . (($f['page'] - 1) * USERS_PER_PAGE)
);
$st->execute($params);
$users = $st->fetchAll(PDO::FETCH_ASSOC);

/** A small POST form button for one action on one user. */
function actionButton(string $action, int $userId, string $label, string $class, array $f, string $confirm = ''): string
{
    $hidden = '';
    foreach (array_merge($f, ['action' => $action, 'user_id' => $userId, 'csrf' => csrf_token()]) as $k => $v) {
        $hidden .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    $onsubmit = $confirm !== '' ? ' onsubmit="return confirm(' . e(json_encode($confirm)) . ');"' : '';
    return '<form method="post" class="d-inline"' . $onsubmit . '>' . $hidden
         . '<button class="btn btn-sm ' . $class . '">' . e($label) . '</button></form>';
}

$pageTitle = 'Users | Admin';
$basePath  = '..';
require __DIR__ . '/../auth/_layout_top.php';
?>
<main id="main-content" class="auth-page admin-users container py-4 py-md-5">
  <nav class="small mb-2" aria-label="Admin">
    <a href="<?= e(app_url('admin/index.php')) ?>">Admin dashboard</a> ·
    <a href="<?= e(app_url('admin/approvals.php')) ?>">Product approvals</a> ·
    <a href="<?= e(app_url('admin/orders.php')) ?>">Orders</a> ·
    <strong>Users</strong>
  </nav>
  <h1 class="text-brand mb-3">Buyers &amp; sellers</h1>

  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash[0]) ?>"><?= $flash[1] /* already escaped when built */ ?></div>
  <?php endif; ?>

  <!-- Summary -->
  <div class="row g-3 mb-4">
    <?php foreach ([
        ['All users', $summary['total'], usersUrl([])],
        ['Buyers', $summary['buyers'], usersUrl(['role' => 'buyer'])],
        ['Sellers', $summary['sellers'], usersUrl(['role' => 'seller'])],
        ['Shops waiting', $summary['pending_shops'], usersUrl(['shop' => 'pending'])],
        ['Suspended', $summary['suspended'], usersUrl(['status' => 'suspended'])],
    ] as [$label, $n, $url]): ?>
      <div class="col-6 col-md">
        <a class="card shadow-sm text-reset text-decoration-none h-100" href="<?= e($url) ?>">
          <div class="card-body p-3">
            <div class="small text-muted"><?= e($label) ?></div>
            <div class="fs-4 fw-bold text-brand"><?= (int)$n ?></div>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Seller applications -->
  <?php if ($applications): ?>
    <div class="card shadow-sm mb-4 border-warning">
      <div class="card-body p-3 p-sm-4">
        <h2 class="h5 text-brand mb-3">Seller applications waiting (<?= count($applications) ?>)</h2>
        <div class="d-grid gap-3">
          <?php foreach ($applications as $a): ?>
            <div class="border rounded p-3 bg-light">
              <div class="d-flex flex-wrap justify-content-between gap-2">
                <div>
                  <div class="fw-semibold"><?= e($a['shop_name']) ?>
                    <?php if ($a['shop_town']): ?><span class="text-muted fw-normal">· <?= e($a['shop_town']) ?></span><?php endif; ?>
                  </div>
                  <div class="user-meta"><?= e($a['full_name']) ?> · <?= e($a['user_email']) ?>
                    <?php if ($a['user_status'] !== 'active'): ?>
                      · <span class="status-pill <?= e($a['user_status']) ?>"><?= e(STATUS_LABELS[$a['user_status']] ?? $a['user_status']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="d-flex gap-2 align-items-start">
                  <?= actionButton('approve_seller', (int)$a['user_id'], 'Approve', 'btn-primary', $f) ?>
                  <?= actionButton('reject_seller', (int)$a['user_id'], 'Reject', 'btn-outline-danger', $f,
                                   'Reject the shop "' . $a['shop_name'] . '"?') ?>
                </div>
              </div>
              <?php if ($a['description']): ?>
                <p class="small mb-0 mt-2"><?= e($a['description']) ?></p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- Filters -->
  <form method="get" class="card shadow-sm mb-3">
    <div class="card-body p-3">
      <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4">
          <label class="form-label small mb-1" for="q">Search</label>
          <input class="form-control" id="q" name="q" type="search" value="<?= e($f['q']) ?>"
                 placeholder="Name, email or shop name">
        </div>
        <div class="col-4 col-lg-2">
          <label class="form-label small mb-1" for="role">Role</label>
          <select class="form-select" id="role" name="role">
            <option value="">All</option>
            <?php foreach (ROLE_LABELS as $k => $label): ?>
              <option value="<?= e($k) ?>" <?= $f['role'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-4 col-lg-2">
          <label class="form-label small mb-1" for="status">Account</label>
          <select class="form-select" id="status" name="status">
            <option value="">All</option>
            <?php foreach (STATUS_LABELS as $k => $label): ?>
              <option value="<?= e($k) ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-4 col-lg-2">
          <label class="form-label small mb-1" for="shop">Shop</label>
          <select class="form-select" id="shop" name="shop">
            <option value="">All</option>
            <?php foreach (SHOP_LABELS as $k => $label): ?>
              <option value="<?= e($k) ?>" <?= $f['shop'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-lg-2 d-flex gap-2">
          <button class="btn btn-primary flex-fill">Filter</button>
          <a class="btn btn-outline-primary flex-fill" href="users.php">Reset</a>
        </div>
      </div>
    </div>
  </form>

  <!-- Users table -->
  <div class="card shadow-sm">
    <div class="card-body p-0">
      <?php if (!$users): ?>
        <p class="text-center text-muted p-4 mb-0">No users match these filters.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table mb-0">
            <thead class="table-light">
              <tr><th>User</th><th>Role</th><th>Account</th><th>Shop</th><th>Joined</th><th class="text-end">Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($users as $u): ?>
                <?php $isAdminRow = $u['user_role'] === 'admin'; ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= e($u['full_name']) ?></div>
                    <div class="user-meta"><?= e($u['user_email']) ?><?= $u['user_phone'] ? ' · ' . e($u['user_phone']) : '' ?></div>
                  </td>
                  <td><?= e(ROLE_LABELS[$u['user_role']] ?? $u['user_role']) ?></td>
                  <td><span class="status-pill <?= e($u['user_status']) ?>"><?= e(STATUS_LABELS[$u['user_status']] ?? $u['user_status']) ?></span></td>
                  <td>
                    <?php if ($u['seller_id'] !== null): ?>
                      <div><?= e($u['shop_name']) ?></div>
                      <div class="user-meta">
                        <?= $u['shop_town'] ? e($u['shop_town']) . ' · ' : '' ?>
                        <span class="status-pill <?= e($u['verification_status']) ?>"><?= e(SHOP_LABELS[$u['verification_status']] ?? $u['verification_status']) ?></span>
                      </div>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-nowrap small"><?= e(date('j M Y', strtotime($u['account_created']))) ?></td>
                  <td class="text-end text-nowrap">
                    <?php if ($isAdminRow): ?>
                      <span class="small text-muted">Admin</span>
                    <?php else: ?>
                      <?php if ($u['seller_id'] !== null && $u['verification_status'] !== 'approved'): ?>
                        <?= actionButton('approve_seller', (int)$u['user_id'], 'Approve shop', 'btn-outline-primary', $f) ?>
                      <?php endif; ?>
                      <?php if ($u['seller_id'] !== null && $u['verification_status'] === 'pending'): ?>
                        <?= actionButton('reject_seller', (int)$u['user_id'], 'Reject shop', 'btn-outline-danger', $f,
                                         'Reject the shop "' . $u['shop_name'] . '"?') ?>
                      <?php endif; ?>
                      <?php if ($u['user_status'] === 'active'): ?>
                        <?= actionButton('suspend', (int)$u['user_id'], 'Suspend', 'btn-outline-danger', $f,
                                         'Suspend ' . $u['full_name'] . '? They will be logged out and can\'t log in.') ?>
                      <?php elseif ($u['user_status'] === 'suspended'): ?>
                        <?= actionButton('activate', (int)$u['user_id'], 'Re-activate', 'btn-outline-primary', $f) ?>
                      <?php endif; ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($pages > 1): ?>
    <nav class="mt-3" aria-label="User pages">
      <ul class="pagination justify-content-center flex-wrap">
        <li class="page-item<?= $f['page'] <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="<?= e(usersUrl($f, ['page' => $f['page'] - 1])) ?>">‹ Prev</a></li>
        <?php for ($n = 1; $n <= $pages; $n++): ?>
          <li class="page-item<?= $n === $f['page'] ? ' active' : '' ?>"><a class="page-link" href="<?= e(usersUrl($f, ['page' => $n])) ?>"><?= $n ?></a></li>
        <?php endfor; ?>
        <li class="page-item<?= $f['page'] >= $pages ? ' disabled' : '' ?>"><a class="page-link" href="<?= e(usersUrl($f, ['page' => $f['page'] + 1])) ?>">Next ›</a></li>
      </ul>
    </nav>
  <?php endif; ?>
  <p class="text-center small text-muted mt-2"><?= $total ?> user<?= $total === 1 ? '' : 's' ?> found</p>
</main>
<?php require __DIR__ . '/../auth/_layout_bottom.php'; ?>
