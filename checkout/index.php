<?php
// checkout/index.php  (M5) – Step 1: shipping details, items, payment method, voucher, totals.
// Card / FPX / e-wallet go on to payment.php. Cash on delivery places the order straight away.

declare(strict_types=1);
require_once __DIR__ . '/_checkout.php';

$user   = requireShopper();   // guests go to login and come back here
$userId = (int)$user['user_id'];

function redirectTo(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// Fix the cart first (removed products, quantities above stock or 10)
$notices = tidyCart($pdo, $userId);
$lines   = loadCart($pdo, $userId);
if (!$lines) {
    redirectTo('../cart/');
}

// Saved profile, used to pre-fill the shipping form
$st = $pdo->prepare('SELECT full_name, user_phone, user_address, address_postcode, address_city, address_state
                     FROM users WHERE user_id = ?');
$st->execute([$userId]);
$u = $st->fetch() ?: [];
$profile = [
    'name'     => (string)($u['full_name'] ?? ''),
    'phone'    => (string)($u['user_phone'] ?? ''),
    'address'  => (string)($u['user_address'] ?? ''),
    'postcode' => (string)($u['address_postcode'] ?? ''),
    'city'     => (string)($u['address_city'] ?? ''),
    'state'    => (string)($u['address_state'] ?? ''),
];

$saved       = $_SESSION['checkout'] ?? [];
$form        = $saved['shipping'] ?? $profile;
$method      = $saved['method'] ?? 'card';
$voucherCode = $saved['voucher_code'] ?? null;
$useSaved    = $saved['use_saved'] ?? true;
$errors      = [];
$voucherError = null;
$subtotal    = calculateTotals($pdo, $lines, null)['subtotal'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errors['form'] = 'Your session expired. Please try again.';
    } else {
        $action = $_POST['action'] ?? 'place';
        [$form, $errors] = validateShipping($_POST);
        $method   = array_key_exists($_POST['method'] ?? '', PAYMENT_METHODS) ? $_POST['method'] : '';
        $useSaved = !empty($_POST['use_saved']);

        if ($action === 'apply_voucher') {
            $errors = [];   // don't nag about the address while applying a voucher
            [$v, $voucherError] = findVoucher($pdo, (string)($_POST['voucher_code'] ?? ''), $userId, $subtotal);
            if ($v) {
                $voucherCode = $v['voucher_code'];
            }
        } elseif ($action === 'remove_voucher') {
            $errors = [];
            $voucherCode = null;
        } else {
            if ($method === '') {
                $errors['method'] = 'Please choose a payment method.';
            }
        }

        $ready = $action === 'place' && !$errors;
        $_SESSION['checkout'] = [
            'shipping'     => $form,
            'method'       => $method ?: 'card',
            'voucher_code' => $voucherCode,
            'use_saved'    => $useSaved,
            'ready'        => false,
        ];

        if ($ready) {
            // Check the voucher one more time before going on
            if ($voucherCode) {
                [, $voucherError] = findVoucher($pdo, $voucherCode, $userId, $subtotal);
            }
            if (!$voucherError) {
                $_SESSION['checkout']['ready'] = true;
                if ($method === 'cod') {
                    redirectTo(completeCheckout($pdo, $user, false));
                }
                redirectTo('payment.php');
            }
        }
    }
}

// Is the voucher still valid for this cart?
$voucher = null;
if ($voucherCode) {
    [$voucher, $stillError] = findVoucher($pdo, $voucherCode, $userId, $subtotal);
    if (!$voucher) {
        $voucherError = $voucherError ?? ($stillError . ' The voucher was removed.');
        $voucherCode = null;
        $_SESSION['checkout']['voucher_code'] = null;
    }
}
$totals = calculateTotals($pdo, $lines, $voucher);

// Group the lines by seller, like the design
$groups = [];
foreach ($lines as $line) {
    $groups[$line['seller_id']]['shop'] = $line['shop_name'];
    $groups[$line['seller_id']]['town'] = $line['seller_town'];
    $groups[$line['seller_id']]['lines'][] = $line;
}

$flash = takeFlash();
$fieldClass = fn(string $f) => isset($errors[$f]) ? ' is-invalid' : '';
$fieldError = fn(string $f) => isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : '';

$basePath  = '..';
$pageTitle = 'Checkout | Sarawakian Roots';
require __DIR__ . '/../includes/header.php';
?>
<link href="assets/checkout.css" rel="stylesheet">

<main id="main-content" class="sr-checkout">
  <div class="container sr-container">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <h1>Checkout</h1>
      <?= checkoutSteps(1) ?>
    </div>

    <?php foreach ($flash as $f): ?>
      <div class="sr-alert sr-alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?php foreach ($notices as $n): ?>
      <div class="sr-alert sr-alert-danger" role="alert"><?= e($n) ?></div>
    <?php endforeach; ?>
    <?php if (isset($errors['form'])): ?>
      <div class="sr-alert sr-alert-danger" role="alert"><?= e($errors['form']) ?></div>
    <?php elseif ($errors): ?>
      <div class="sr-alert sr-alert-danger" role="alert">Please fix the highlighted fields below.</div>
    <?php endif; ?>

    <form method="post" action="index.php" id="checkout-form" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="row g-4">
        <div class="col-lg-8">

          <!-- Shipping details -->
          <section class="sr-card" aria-labelledby="ship-heading">
            <h2 id="ship-heading">Shipping details</h2>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" id="use_saved" name="use_saved" value="1"
                     <?= $useSaved ? 'checked' : '' ?>
                     data-profile="<?= e(json_encode($profile)) ?>">
              <label class="form-check-label" for="use_saved">Use my saved profile address</label>
            </div>
            <div class="row g-3">
              <div class="col-sm-6">
                <label class="form-label" for="name">Full name</label>
                <input class="form-control<?= $fieldClass('name') ?>" id="name" name="name" maxlength="100"
                       autocomplete="name" value="<?= e($form['name']) ?>" required>
                <?= $fieldError('name') ?>
              </div>
              <div class="col-sm-6">
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control<?= $fieldClass('phone') ?>" id="phone" name="phone" maxlength="16"
                       inputmode="tel" autocomplete="tel" placeholder="0128765432" value="<?= e($form['phone']) ?>" required>
                <?= $fieldError('phone') ?>
              </div>
              <div class="col-12">
                <label class="form-label" for="address">Address</label>
                <input class="form-control<?= $fieldClass('address') ?>" id="address" name="address" maxlength="200"
                       autocomplete="street-address" value="<?= e($form['address']) ?>" required>
                <?= $fieldError('address') ?>
              </div>
              <div class="col-sm-4">
                <label class="form-label" for="postcode">Postcode</label>
                <input class="form-control<?= $fieldClass('postcode') ?>" id="postcode" name="postcode" maxlength="5"
                       inputmode="numeric" autocomplete="postal-code" value="<?= e($form['postcode']) ?>" required>
                <?= $fieldError('postcode') ?>
              </div>
              <div class="col-sm-4">
                <label class="form-label" for="city">City</label>
                <input class="form-control<?= $fieldClass('city') ?>" id="city" name="city" maxlength="60"
                       autocomplete="address-level2" value="<?= e($form['city']) ?>" required>
                <?= $fieldError('city') ?>
              </div>
              <div class="col-sm-4">
                <label class="form-label" for="state">State</label>
                <select class="form-select<?= $fieldClass('state') ?>" id="state" name="state" required>
                  <option value="">Choose…</option>
                  <?php foreach (MY_STATES as $s): ?>
                    <option value="<?= e($s) ?>" <?= $form['state'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= $fieldError('state') ?>
              </div>
            </div>
          </section>

          <!-- Items -->
          <section class="sr-card" aria-labelledby="items-heading">
            <h2 id="items-heading">Your items</h2>
            <?php foreach ($groups as $g): ?>
              <div class="sr-seller-group">
                <div class="sr-seller-label">Sold by <?= e($g['shop']) ?><?= $g['town'] ? ' · ' . e($g['town']) : '' ?></div>
                <?php foreach ($g['lines'] as $l): $img = productImageUrl($l['image']); ?>
                  <div class="sr-item">
                    <?php if ($img): ?>
                      <img class="sr-thumb" src="<?= e($img) ?>" alt="">
                    <?php else: ?>
                      <div class="sr-thumb" aria-hidden="true"></div>
                    <?php endif; ?>
                    <div>
                      <div class="sr-item-name"><?= e($l['product_name']) ?></div>
                      <div class="sr-item-meta">Qty <?= (int)$l['quantity'] ?> × <?= money($l['product_price']) ?></div>
                      <?php if ((int)$l['product_stock'] <= 5): ?>
                        <div class="sr-item-low">Only <?= (int)$l['product_stock'] ?> left</div>
                      <?php endif; ?>
                    </div>
                    <div class="sr-item-total"><?= money((float)$l['product_price'] * (int)$l['quantity']) ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </section>

          <!-- Payment method -->
          <section class="sr-card" aria-labelledby="method-heading">
            <h2 id="method-heading">Payment method</h2>
            <?php if (isset($errors['method'])): ?>
              <div class="text-danger small mb-2"><?= e($errors['method']) ?></div>
            <?php endif; ?>
            <?php foreach (PAYMENT_METHODS as $key => [$label, $desc]): ?>
              <label class="sr-method">
                <input class="form-check-input" type="radio" name="method" value="<?= e($key) ?>" <?= $method === $key ? 'checked' : '' ?>>
                <?= paymentMethodIcon($key) ?>
                <span class="sr-method-text">
                  <span class="sr-method-name d-block"><?= e($label) ?></span>
                  <span class="sr-method-desc d-block"><?= e($desc) ?></span>
                  <span class="sr-brands" aria-label="Accepted: <?= e(implode(', ', PAYMENT_METHOD_BRANDS[$key] ?? [])) ?>">
                    <?php foreach (PAYMENT_METHOD_BRANDS[$key] ?? [] as $brand): ?>
                      <span class="sr-brand"><?= e($brand) ?></span>
                    <?php endforeach; ?>
                  </span>
                </span>
              </label>
            <?php endforeach; ?>
          </section>
        </div>

        <!-- Order summary -->
        <div class="col-lg-4">
          <aside class="sr-card sr-summary" aria-labelledby="summary-heading">
            <h2 id="summary-heading">Order summary</h2>

            <label class="form-label" for="voucher_code">Voucher code</label>
            <div class="d-flex gap-2 sr-voucher-row">
              <input class="form-control<?= $voucherError ? ' is-invalid' : '' ?>" id="voucher_code" name="voucher_code"
                     maxlength="30" value="<?= e($voucherCode ?? ($_POST['voucher_code'] ?? '')) ?>" <?= $voucher ? 'readonly' : '' ?>>
              <?php if ($voucher): ?>
                <button class="btn btn-sr-outline" type="submit" name="action" value="remove_voucher" formnovalidate>Remove</button>
              <?php else: ?>
                <button class="btn btn-sr-outline" type="submit" name="action" value="apply_voucher" formnovalidate>Apply</button>
              <?php endif; ?>
            </div>
            <?php if ($voucherError): ?>
              <div class="text-danger small mt-2"><?= e($voucherError) ?></div>
            <?php elseif ($voucher): ?>
              <div class="sr-voucher-ok mt-2">Voucher applied: <?= e(voucherDescription($voucher)) ?></div>
            <?php endif; ?>

            <div class="sr-divider"></div>
            <div class="sr-sum-row"><span>Subtotal (<?= $totals['item_count'] ?> item<?= $totals['item_count'] === 1 ? '' : 's' ?>)</span><strong><?= money($totals['subtotal']) ?></strong></div>
            <div class="sr-sum-row"><span>Delivery fee</span><strong><?= money($totals['delivery_fee']) ?></strong></div>
            <div class="sr-sum-row"><span>Service fee</span><strong><?= money($totals['service_fee']) ?></strong></div>
            <?php if ($totals['discount'] > 0): ?>
              <div class="sr-sum-row discount"><span>Discount (<?= e($totals['voucher_code']) ?>)</span><strong>−<?= money($totals['discount']) ?></strong></div>
            <?php endif; ?>
            <div class="sr-total-row"><span>Total</span><strong><?= money($totals['total']) ?></strong></div>

            <button class="btn btn-sr w-100" type="submit" name="action" value="place">Place order</button>
            <p class="sr-small mt-3 mb-2">Stock and prices are checked again when you place the order.</p>
            <a class="sr-link" href="../cart/">&larr; Back to cart</a>
          </aside>
        </div>
      </div>
    </form>
  </div>
</main>

<script src="assets/checkout.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
