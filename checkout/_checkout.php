<?php
// checkout/_checkout.php  (M5)
// Everything the checkout pages share: loading the cart, totals, vouchers,
// field rules and the checkout TRANSACTION itself (placeOrder()).
// Files starting with "_" are included by other pages, never opened directly.

declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/auth.php';      // requireLogin(), currentUser() (M2)
require_once __DIR__ . '/../includes/db.php';        // $pdo (M1)
$pdo = db();
require_once __DIR__ . '/../includes/security.php';  // e(), csrf_token(), csrf_check() (M8)
require_once __DIR__ . '/../includes/orders.php';    // changeOrderStatus(), getSetting() (M5)
require_once __DIR__ . '/../auth/validation.php';    // MY_STATES list (M2)
require_once __DIR__ . '/_mailer.php';               // sendReceiptEmail() (M5)

/** Business rule 4: at most 10 of one product per order. */
const MAX_QTY_PER_PRODUCT = 10;

const PAYMENT_METHODS = [
    'card'    => ['Credit / debit card', 'Demo only. No card details are collected.'],
    'fpx'     => ['FPX online banking', 'Pay straight from your bank account.'],
    'ewallet' => ['E-wallet', 'Pay with your e-wallet app.'],
    'cod'     => ['Cash on delivery', 'Pay when your parcel arrives.'],
];

/**
 * Small grey name tags shown under each method. Plain text only: we don't use the
 * real bank/brand logos (they are trademarks and this is a demo payment).
 */
const PAYMENT_METHOD_BRANDS = [
    'card'    => ['Visa', 'Mastercard', 'AMEX'],
    'fpx'     => ['Maybank2u', 'CIMB Clicks', 'Bank Islam', 'RHB', 'Public Bank'],
    'ewallet' => ["Touch 'n Go", 'Boost', 'GrabPay', 'ShopeePay'],
    'cod'     => ['Cash', 'Exact change helps'],
];

/** <img> tag for a payment method's icon (our own SVGs in checkout/assets/img/). */
function paymentMethodIcon(string $method, string $class = 'sr-method-icon'): string
{
    if (!array_key_exists($method, PAYMENT_METHODS)) {
        return '';
    }
    return '<img class="' . e($class) . '" src="' . e(app_url('checkout/assets/img/' . $method . '.svg'))
        . '" alt="" width="48" height="32">';
}

/** A checkout problem the buyer can fix (stock changed, product removed...). Holds one or more messages. */
class CheckoutException extends RuntimeException
{
    public array $messages;

    public function __construct(array $messages)
    {
        $this->messages = $messages;
        parent::__construct(implode(' ', $messages));
    }
}

/** The dummy payment was declined. Carries what is needed to record the failed order. */
class PaymentFailedException extends RuntimeException
{
    public function __construct(public array $totals, public ?int $voucherId)
    {
        parent::__construct('Payment declined (simulated failure).');
    }
}

// ---------------------------------------------------------------------------
// Small helpers
// ---------------------------------------------------------------------------

/**
 * The settings array from config.php (SMTP settings, checkout_lock_delay...).
 * Finds the file in the same places as includes/db.php (sr_db_config_path()):
 * SR_CONFIG_FILE, then <above web root>/sr-config/config.php (live host), then includes/config.php.
 * If it can't be read, returns [] so checkout still works (email just stays off).
 */
function appConfig(): array
{
    static $config = null;
    if ($config === null) {
        $path   = sr_db_config_path();
        $loaded = $path !== null ? require $path : null;
        $config = is_array($loaded) ? $loaded : [];
    }
    return $config;
}

function money(float|string $amount): string
{
    return 'RM ' . number_format((float)$amount, 2);
}

function paymentMethodLabel(string $method): string
{
    return PAYMENT_METHODS[$method][0] ?? strtoupper($method);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['checkout_flash'][] = ['type' => $type, 'message' => $message];
}

/** Get and clear the flash messages. */
function takeFlash(): array
{
    $messages = $_SESSION['checkout_flash'] ?? [];
    unset($_SESSION['checkout_flash']);
    return $messages;
}

/**
 * URL of a product picture, or null (the page then shows a blank box).
 * Same rules as the shop pages (catalogueImage() in catalog/_data.php):
 *   - a bare file name is a seller upload, so it lives in uploads/   (M6 saves only the name)
 *   - a path must be inside uploads/ or assets/images/                (seed pictures, M1)
 *   - JPG, PNG, WebP or GIF only, and the file must really exist
 */
function productImageUrl(?string $image): ?string
{
    if ($image === null || trim($image) === '') {
        return null;
    }
    $path = ltrim(str_replace('\\', '/', trim($image)), '/');
    if (!str_contains($path, '/')) {
        $path = 'uploads/' . $path;
    }
    if (!preg_match('~^(?:uploads|assets/images)/[A-Za-z0-9_./ -]+\.(?:jpg|jpeg|png|webp|gif)$~iD', $path)
        || in_array('..', explode('/', $path), true)
        || !is_file(dirname(__DIR__) . '/' . $path)) {
        return null;
    }
    return app_url(implode('/', array_map('rawurlencode', explode('/', $path))));
}

/** Checkout pages are for buyers and sellers. Admins don't shop. */
function requireShopper(): array
{
    requireLogin();
    if (isAdmin()) {
        denyAccess();
    }
    return currentUser();
}

/** The 1-2-3 step bar at the top of the checkout pages. */
function checkoutSteps(int $active, bool $failed = false): string
{
    $steps = [1 => 'Details', 2 => 'Payment', 3 => 'Receipt'];
    $html = '<ol class="sr-steps" aria-label="Checkout steps">';
    foreach ($steps as $n => $label) {
        $class = $n < $active ? 'done' : ($n === $active ? ($failed ? 'failed' : 'active') : '');
        $current = $n === $active ? ' aria-current="step"' : '';
        $html .= '<li class="' . $class . '"' . $current . '><span class="sr-step-num">' . $n . '</span>' . $label . '</li>';
    }
    return $html . '</ol>';
}

// ---------------------------------------------------------------------------
// Field rules (brief Section 5) – checked here on the server,
// and again in checkout/assets/checkout.js on the client.
// ---------------------------------------------------------------------------

/** Returns [cleanData, errors]. */
function validateShipping(array $in): array
{
    $phone = preg_replace('/[\s-]/', '', trim((string)($in['phone'] ?? '')));
    if (str_starts_with($phone, '+60')) {
        $phone = '0' . substr($phone, 3);
    }

    $d = [
        'name'     => trim(preg_replace('/\s+/', ' ', (string)($in['name'] ?? ''))),
        'phone'    => $phone,
        'address'  => trim((string)($in['address'] ?? '')),
        'postcode' => trim((string)($in['postcode'] ?? '')),
        'city'     => trim((string)($in['city'] ?? '')),
        'state'    => trim((string)($in['state'] ?? '')),
    ];
    $e = [];

    if (!preg_match("/^[\p{L} '\-.@\/]{3,100}$/u", $d['name'])) {
        $e['name'] = "Full name must be 3–100 characters: letters, spaces and ' - . @ / only.";
    }
    if (!preg_match('/^01\d{8,9}$/', $d['phone'])) {
        $e['phone'] = 'Enter a Malaysian mobile number: 01 plus 8–9 digits (e.g. 0128765432).';
    }
    $len = mb_strlen($d['address']);
    if ($len < 10 || $len > 200) {
        $e['address'] = 'Address must be 10–200 characters.';
    }
    if (!preg_match('/^\d{5}$/', $d['postcode'])) {
        $e['postcode'] = 'Postcode must be exactly 5 digits.';
    }
    if (!preg_match("/^[\p{L} .'-]{2,60}$/u", $d['city'])) {
        $e['city'] = 'City must be 2–60 letters.';
    }
    if (!in_array($d['state'], MY_STATES, true)) {
        $e['state'] = 'Please choose a state from the list.';
    }
    return [$d, $e];
}

// ---------------------------------------------------------------------------
// Cart
// ---------------------------------------------------------------------------

/** All cart lines for a user, with product, seller and category details. */
function loadCart(PDO $pdo, int $userId): array
{
    $st = $pdo->prepare(
        'SELECT ci.cart_item_id, ci.quantity,
                p.product_id, p.product_name, p.product_price, p.product_stock,
                p.product_available, p.product_status, p.image, p.seller_id,
                s.shop_name, s.user_id AS seller_user_id, s.verification_status,
                su.user_status AS seller_user_status, su.address_city AS seller_town,
                c.status_active AS category_active
         FROM carts ca
         JOIN cart_items ci     ON ci.cart_id = ca.cart_id
         JOIN products p        ON p.product_id = ci.product_id
         JOIN seller_profiles s ON s.seller_id = p.seller_id
         JOIN users su          ON su.user_id = s.user_id
         JOIN categories c      ON c.category_id = p.category_id
         WHERE ca.user_id = ?
         ORDER BY s.shop_name, ci.cart_item_id'
    );
    $st->execute([$userId]);
    return $st->fetchAll();
}

/**
 * Why a product can't be bought right now, or null if it can.
 * Business rules 1 (approved products from active sellers) and 2 (not your own product).
 */
function productProblem(array $p, int $buyerId): ?string
{
    $name = '"' . $p['product_name'] . '"';
    if ((int)$p['seller_user_id'] === $buyerId) {
        return "You can't buy your own product $name.";
    }
    if ($p['product_status'] !== 'approved' || (int)$p['product_available'] !== 1
        || $p['verification_status'] !== 'approved' || $p['seller_user_status'] !== 'active'
        || (int)$p['category_active'] !== 1) {
        return "$name is no longer available.";
    }
    if ((int)$p['product_stock'] <= 0) {
        return "$name is out of stock.";
    }
    return null;
}

/**
 * Before showing checkout, fix the cart: remove products that can't be bought and
 * lower quantities above the stock or the 10-per-product limit.
 * Returns the messages to show the buyer. (The real check happens again in placeOrder().)
 */
function tidyCart(PDO $pdo, int $userId): array
{
    $notices = [];
    $delete = $pdo->prepare('DELETE FROM cart_items WHERE cart_item_id = ?');
    $update = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?');

    foreach (loadCart($pdo, $userId) as $line) {
        $problem = productProblem($line, $userId);
        if ($problem !== null) {
            $delete->execute([$line['cart_item_id']]);
            $notices[] = $problem . ' It was removed from your cart.';
            continue;
        }
        $max = min((int)$line['product_stock'], MAX_QTY_PER_PRODUCT);
        if ((int)$line['quantity'] > $max) {
            $update->execute([$max, $line['cart_item_id']]);
            $notices[] = (int)$line['product_stock'] < MAX_QTY_PER_PRODUCT && $max === (int)$line['product_stock']
                ? sprintf('"%s" now has only %d left. Your quantity was updated.', $line['product_name'], $max)
                : sprintf('You can buy at most %d of "%s". Your quantity was updated.', MAX_QTY_PER_PRODUCT, $line['product_name']);
        }
    }
    return $notices;
}

// ---------------------------------------------------------------------------
// Vouchers and totals
// ---------------------------------------------------------------------------

/**
 * Check a voucher code. Returns [voucherRow, null] or [null, errorMessage].
 * Rules: active, not expired, minimum spend met, first-purchase-only vouchers only
 * for buyers with no earlier successful order.
 */
function findVoucher(PDO $pdo, string $code, int $userId, float $subtotal): array
{
    $code = strtoupper(trim($code));
    if (!preg_match('/^[A-Z0-9]{3,30}$/', $code)) {
        return [null, 'Please enter a valid voucher code.'];
    }
    $st = $pdo->prepare('SELECT * FROM vouchers WHERE voucher_code = ?');
    $st->execute([$code]);
    $v = $st->fetch();

    if (!$v || $v['voucher_status'] !== 'active') {
        return [null, 'This voucher code is not valid.'];
    }
    if ($v['expiry_date'] < date('Y-m-d')) {
        return [null, 'This voucher has expired.'];
    }
    if ($subtotal < (float)$v['min_spend']) {
        return [null, 'Spend at least ' . money($v['min_spend']) . ' to use this voucher.'];
    }
    if ((int)$v['first_purchase_only'] === 1) {
        $st = $pdo->prepare("SELECT COUNT(*) FROM orders
                             WHERE user_id = ? AND order_status NOT IN ('failed', 'cancelled')");
        $st->execute([$userId]);
        if ((int)$st->fetchColumn() > 0) {
            return [null, 'This voucher is for your first order only.'];
        }
    }
    return [$v, null];
}

function voucherDescription(array $v): string
{
    return $v['discount_type'] === 'percent'
        ? rtrim(rtrim(number_format((float)$v['discount_value'], 2), '0'), '.') . '% off'
        : money($v['discount_value']) . ' off';
}

/** All money is worked out here on the server. Lines need product_price and quantity. */
function calculateTotals(PDO $pdo, array $lines, ?array $voucher): array
{
    $subtotal = 0.0;
    $items = 0;
    $sellers = [];
    foreach ($lines as $line) {
        $subtotal += round((float)$line['product_price'] * (int)$line['quantity'], 2);
        $items += (int)$line['quantity'];
        $sellers[(int)$line['seller_id']] = true;
    }

    $discount = 0.0;
    if ($voucher) {
        $discount = $voucher['discount_type'] === 'percent'
            ? round($subtotal * (float)$voucher['discount_value'] / 100, 2)
            : (float)$voucher['discount_value'];
        $discount = min($discount, $subtotal);
    }

    $deliveryFee = $lines ? round((float)getSetting($pdo, 'delivery_fee', '8.00'), 2) : 0.0;
    $serviceFee  = $lines ? round((float)getSetting($pdo, 'service_fee', '2.00'), 2) : 0.0;

    return [
        'subtotal'     => round($subtotal, 2),
        'item_count'   => $items,
        'seller_count' => count($sellers),
        'delivery_fee' => $deliveryFee,
        'service_fee'  => $serviceFee,
        'discount'     => round($discount, 2),
        'voucher_code' => $voucher['voucher_code'] ?? null,
        'total'        => round($subtotal + $deliveryFee + $serviceFee - $discount, 2),
    ];
}

// ---------------------------------------------------------------------------
// THE CHECKOUT TRANSACTION
// ---------------------------------------------------------------------------

/**
 * Turn the buyer's cart into an order, all in ONE database transaction:
 *
 *   BEGIN
 *   lock the cart lines and the products (SELECT ... FOR UPDATE)
 *   recheck approval, seller, own-product rule, stock and the 10-per-product limit
 *   create the order + order items (with seller_id, commission_rate, commission_amount, seller_earning)
 *   reduce stock
 *   record the payment
 *   COMMIT          -- any problem at any step -> ROLLBACK, nothing is saved
 *
 * Overselling: when two buyers check out the last unit at the same time, the second one
 * waits at FOR UPDATE until the first commits, then sees stock 0 and gets an error.
 *
 * @param array $checkout ['shipping' => [...], 'method' => 'card', 'voucher_code' => ?string]
 * @return int the new order_id
 * @throws CheckoutException     the buyer needs to fix something (nothing was saved)
 * @throws PaymentFailedException the dummy payment failed (nothing was saved)
 */
function placeOrder(PDO $pdo, int $userId, array $checkout, bool $simulateFailure): int
{
    $method = $checkout['method'];
    $ship   = $checkout['shipping'];

    $pdo->beginTransaction();
    try {
        // 1. Lock this buyer's cart lines (stops the same cart being checked out twice at once)
        $st = $pdo->prepare('SELECT ci.cart_id, ci.product_id, ci.quantity
                             FROM carts ca JOIN cart_items ci ON ci.cart_id = ca.cart_id
                             WHERE ca.user_id = ?
                             ORDER BY ci.product_id
                             FOR UPDATE');
        $st->execute([$userId]);
        $cartLines = $st->fetchAll();
        if (!$cartLines) {
            throw new CheckoutException(['Your cart is empty.']);
        }
        $cartId = (int)$cartLines[0]['cart_id'];

        // 2. Lock the products, lowest id first (same order for everyone = no deadlocks)
        $ids = array_map(fn($l) => (int)$l['product_id'], $cartLines);
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $st  = $pdo->prepare("SELECT product_id, product_name, product_price, product_stock,
                                     product_available, product_status, seller_id, category_id
                              FROM products WHERE product_id IN ($in)
                              ORDER BY product_id
                              FOR UPDATE");
        $st->execute($ids);
        $products = [];
        foreach ($st->fetchAll() as $p) {
            $products[(int)$p['product_id']] = $p;
        }

        // Only for the overselling test: hold the locks a few seconds so a second
        // browser can try to buy the same last unit. Set 'checkout_lock_delay' in config.php (0 = off).
        $delay = (int)(appConfig()['checkout_lock_delay'] ?? 0);
        if ($delay > 0) {
            sleep(min($delay, 15));
        }

        // Seller and category details for the rule checks
        $st = $pdo->prepare("SELECT p.product_id, s.user_id AS seller_user_id, s.verification_status,
                                    su.user_status AS seller_user_status, c.status_active AS category_active
                             FROM products p
                             JOIN seller_profiles s ON s.seller_id = p.seller_id
                             JOIN users su          ON su.user_id = s.user_id
                             JOIN categories c      ON c.category_id = p.category_id
                             WHERE p.product_id IN ($in)");
        $st->execute($ids);
        foreach ($st->fetchAll() as $row) {
            $products[(int)$row['product_id']] += $row;
        }

        // 3. Recheck every line against the locked rows
        $errors = [];
        $lines  = [];
        foreach ($cartLines as $cl) {
            $p = $products[(int)$cl['product_id']] ?? null;
            $qty = (int)$cl['quantity'];
            if ($p === null) {
                $errors[] = 'A product in your cart no longer exists.';
                continue;
            }
            $problem = productProblem($p, $userId);
            if ($problem !== null) {
                $errors[] = $problem;
            } elseif ($qty < 1 || $qty > MAX_QTY_PER_PRODUCT) {
                $errors[] = sprintf('You can buy 1 to %d of "%s".', MAX_QTY_PER_PRODUCT, $p['product_name']);
            } elseif ($qty > (int)$p['product_stock']) {
                $errors[] = sprintf('Sorry, "%s" now has only %d left.', $p['product_name'], (int)$p['product_stock']);
            }
            $lines[] = $p + ['quantity' => $qty];
        }
        if ($errors) {
            throw new CheckoutException($errors);
        }

        // 4. Totals, using the locked (current) prices
        $voucher = null;
        if (!empty($checkout['voucher_code'])) {
            $subtotal = array_sum(array_map(fn($l) => round((float)$l['product_price'] * $l['quantity'], 2), $lines));
            [$voucher, $voucherError] = findVoucher($pdo, $checkout['voucher_code'], $userId, $subtotal);
            if ($voucherError) {
                throw new CheckoutException([$voucherError . ' Please remove the voucher and try again.']);
            }
        }
        $totals    = calculateTotals($pdo, $lines, $voucher);
        $voucherId = $voucher ? (int)$voucher['voucher_id'] : null;

        // 5. Create the order (Pending payment)
        $orderId = insertOrderRow($pdo, $userId, $voucherId, $totals, $ship);

        // 6. Order items with commission. Business rule 3: the current rate is stored on
        //    each item, so changing the rate later never changes this order.
        $rate = round((float)getSetting($pdo, 'commission_rate', '10.00'), 2);
        $insertItem = $pdo->prepare('INSERT INTO order_items
            (order_id, product_id, seller_id, quantity, unit_price, commission_rate, commission_amount, seller_earning)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $reduceStock = $pdo->prepare('UPDATE products SET product_stock = product_stock - ?
                                      WHERE product_id = ? AND product_stock >= ?');

        foreach ($lines as $l) {
            $lineTotal  = round((float)$l['product_price'] * $l['quantity'], 2);
            $commission = round($lineTotal * $rate / 100, 2);
            $insertItem->execute([
                $orderId, $l['product_id'], $l['seller_id'], $l['quantity'],
                $l['product_price'], $rate, $commission, round($lineTotal - $commission, 2),
            ]);

            // 7. Reduce stock (the "product_stock >= ?" guard is a second safety net)
            $reduceStock->execute([$l['quantity'], $l['product_id'], $l['quantity']]);
            if ($reduceStock->rowCount() !== 1) {
                throw new CheckoutException([sprintf('Sorry, "%s" just sold out.', $l['product_name'])]);
            }
        }

        // 8. Record the payment
        if ($method === 'cod') {
            // Cash on delivery: paid later, the order stays Pending payment
            $pdo->prepare("INSERT INTO payments (order_id, method, payment_status, amount)
                           VALUES (?, 'cod', 'pending', ?)")
                ->execute([$orderId, $totals['total']]);
        } else {
            if ($simulateFailure) {
                // The bank said no: undo EVERYTHING above (order, items, stock).
                throw new PaymentFailedException($totals, $voucherId);
            }
            $pdo->prepare("INSERT INTO payments (order_id, method, payment_status, amount, transaction_ref, paid_at)
                           VALUES (?, ?, 'success', ?, ?, NOW())")
                ->execute([$orderId, $method, $totals['total'], makeTransactionRef($orderId)]);

            changeOrderStatus($pdo, $orderId, 'confirmed', $userId);
        }

        // 9. Empty the cart
        $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);

        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function insertOrderRow(PDO $pdo, int $userId, ?int $voucherId, array $totals, array $ship): int
{
    $pdo->prepare("INSERT INTO orders
        (user_id, voucher_id, order_status, subtotal, delivery_fee, service_fee, discount_amount, total,
         shipping_name, shipping_phone, shipping_address, shipping_postcode, shipping_city, shipping_state)
        VALUES (?, ?, 'pending_payment', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
        ->execute([
            $userId, $voucherId, $totals['subtotal'], $totals['delivery_fee'], $totals['service_fee'],
            $totals['discount'], $totals['total'], $ship['name'], $ship['phone'], $ship['address'],
            $ship['postcode'], $ship['city'], $ship['state'],
        ]);
    $orderId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO order_status_history (order_id, changed_by, old_status, new_status)
                   VALUES (?, ?, NULL, 'pending_payment')")
        ->execute([$orderId, $userId]);
    return $orderId;
}

function makeTransactionRef(int $orderId): string
{
    return 'SR-PAY-' . $orderId . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/**
 * After a failed payment has been rolled back, keep a record of the attempt:
 * an order marked Failed with a failed payment row. It has NO order items and
 * did NOT touch stock, so the store is exactly as it was before.
 */
function saveFailedOrder(PDO $pdo, int $userId, array $checkout, array $totals, ?int $voucherId): int
{
    $pdo->beginTransaction();
    try {
        $orderId = insertOrderRow($pdo, $userId, $voucherId, $totals, $checkout['shipping']);
        $pdo->prepare("INSERT INTO payments (order_id, method, payment_status, amount, transaction_ref)
                       VALUES (?, ?, 'failed', ?, ?)")
            ->execute([$orderId, $checkout['method'], $totals['total'], makeTransactionRef($orderId)]);
        changeOrderStatus($pdo, $orderId, 'failed', $userId);
        $pdo->commit();
        return $orderId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Run the checkout for the logged-in buyer and return where to send them next.
 * Used by process.php (card / FPX / e-wallet) and index.php (cash on delivery).
 */
function completeCheckout(PDO $pdo, array $user, bool $simulateFailure): string
{
    $userId   = (int)$user['user_id'];
    $checkout = $_SESSION['checkout'] ?? null;
    if (!$checkout || empty($checkout['ready'])) {
        return 'index.php'; // shipping details not filled in and checked yet
    }

    try {
        $orderId = placeOrder($pdo, $userId, $checkout, $simulateFailure);
    } catch (CheckoutException $e) {
        foreach ($e->messages as $message) {
            setFlash('danger', $message);
        }
        return 'index.php';
    } catch (PaymentFailedException $e) {
        $failedId = saveFailedOrder($pdo, $userId, $checkout, $e->totals, $e->voucherId);
        return 'failed.php?id=' . $failedId;
    } catch (Throwable $e) {
        error_log('Checkout failed for user ' . $userId . ': ' . $e->getMessage());
        setFlash('danger', 'Something went wrong and your order was not placed. Nothing was charged. Please try again.');
        return 'index.php';
    }

    unset($_SESSION['checkout']);

    $email = sendReceiptEmail($pdo, $orderId);
    $placed = $checkout['method'] === 'cod'
        ? 'Order placed! Please pay ' . paymentMethodLabel('cod') . ' when your parcel arrives.'
        : 'Payment successful!';
    setFlash('success', $email['sent']
        ? $placed . ' A copy of this receipt was emailed to ' . $email['to'] . '.'
        : $placed . ' (We could not send the receipt email this time, but your order is saved.)');

    return 'receipt.php?id=' . $orderId;
}

// ---------------------------------------------------------------------------
// Receipt data (receipt page + email)
// ---------------------------------------------------------------------------

/** One order with its items, latest payment and the buyer's email, or null. */
function getReceipt(PDO $pdo, int $orderId): ?array
{
    $st = $pdo->prepare('SELECT o.*, u.user_email, u.full_name AS buyer_name, v.voucher_code
                         FROM orders o
                         JOIN users u ON u.user_id = o.user_id
                         LEFT JOIN vouchers v ON v.voucher_id = o.voucher_id
                         WHERE o.order_id = ?');
    $st->execute([$orderId]);
    $order = $st->fetch();
    if (!$order) {
        return null;
    }

    $st = $pdo->prepare('SELECT oi.*, p.product_name, s.shop_name,
                                ROUND(oi.quantity * oi.unit_price, 2) AS line_total
                         FROM order_items oi
                         JOIN products p        ON p.product_id = oi.product_id
                         JOIN seller_profiles s ON s.seller_id = oi.seller_id
                         WHERE oi.order_id = ?
                         ORDER BY s.shop_name, oi.order_item_id');
    $st->execute([$orderId]);
    $order['items'] = $st->fetchAll();

    $st = $pdo->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY payment_id DESC LIMIT 1');
    $st->execute([$orderId]);
    $order['payment'] = $st->fetch() ?: null;

    return $order;
}

/** "3 Dec 2026, 6:31 PM" */
function niceDate(?string $datetime): string
{
    return $datetime ? date('j M Y, g:i A', strtotime($datetime)) : '–';
}
