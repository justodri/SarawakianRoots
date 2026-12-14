<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

function jsonOut(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if (!isLoggedIn()) {
    jsonOut(401, ['ok' => false, 'error' => 'Please sign in to manage your cart.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '', true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}

$token = $input['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
if (!validateCSRFToken($token)) {
    jsonOut(403, ['ok' => false, 'error' => 'Invalid security token. Please refresh and try again.']);
}

$pdo     = db();
$user_id = (int)currentUser()['user_id'];
$action  = (string)($input['action'] ?? '');

function getCartSummary(PDO $pdo, int $user_id): array
{
    $stmt = $pdo->prepare(
        "SELECT ci.cart_item_id, ci.quantity, p.product_price, p.product_stock,
                p.product_available, p.product_status, s.verification_status
         FROM carts c
         JOIN cart_items ci ON ci.cart_id = c.cart_id
         JOIN products p ON p.product_id = ci.product_id
         JOIN seller_profiles s ON s.seller_id = p.seller_id
         WHERE c.user_id = ?"
    );
    $stmt->execute([$user_id]);
    $rows = $stmt->fetchAll();

    $subtotal    = 0.0;
    $total_items = 0;
    $has_invalid = false;

    foreach ($rows as $r) {
        $qty   = (int)$r['quantity'];
        $stock = (int)$r['product_stock'];
        $price = (float)$r['product_price'];

        $invalid = ((int)$r['product_available'] !== 1)
            || ($r['product_status'] !== 'approved')
            || ($r['verification_status'] !== 'approved')
            || ($stock < $qty);

        if ($invalid) {
            $has_invalid = true;
        }
        $subtotal    += $price * $qty;
        $total_items += $qty;
    }

    return [
        'item_count'  => count($rows),
        'total_items' => $total_items,
        'subtotal'    => round($subtotal, 2),
        'has_invalid' => $has_invalid,
    ];
}

//Add to cart
if ($action === 'add') {
    $product_id = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $raw_qty    = $input['quantity'] ?? null;
    $quantity   = filter_var($raw_qty, FILTER_VALIDATE_INT);

    if (!$product_id || $product_id < 1) {
        jsonOut(422, ['ok' => false, 'error' => 'Invalid product selected.']);
    }

    //Reject 0, negative or non-integer quantities explicitly
    if ($quantity === false || $quantity < 1) {
        jsonOut(422, ['ok' => false, 'error' => 'Quantity must be at least 1.']);
    }

    $stmt = $pdo->prepare(
        "SELECT p.product_id, p.product_stock, p.product_available, p.product_status,
                s.user_id AS seller_user_id, s.verification_status
         FROM products p
         JOIN seller_profiles s ON s.seller_id = p.seller_id
         WHERE p.product_id = ?"
    );
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();

    if (
        !$product
        || (int)$product['product_available'] !== 1
        || $product['product_status'] !== 'approved'
        || $product['verification_status'] !== 'approved'
    ) {
        jsonOut(422, ['ok' => false, 'error' => 'This product is unavailable or not yet approved.']);
    }

    if ((int)$product['seller_user_id'] === $user_id) {
        jsonOut(422, ['ok' => false, 'error' => 'You cannot add your own product to your cart.']);
    }

    $stock = (int)$product['product_stock'];
    if ($stock < 1) {
        jsonOut(422, ['ok' => false, 'error' => 'Sorry, this product is out of stock.']);
    }
    if ($quantity > $stock) {
        jsonOut(422, ['ok' => false, 'error' => "Only {$stock} item(s) available in stock."]);
    }

    //Find or create user's cart
    $stmt = $pdo->prepare("SELECT cart_id FROM carts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $cart = $stmt->fetch();

    if ($cart) {
        $cart_id = (int)$cart['cart_id'];
    } else {
        $ins = $pdo->prepare("INSERT INTO carts (user_id) VALUES (?)");
        $ins->execute([$user_id]);
        $cart_id = (int)$pdo->lastInsertId();
    }

    //Check existing item in cart
    $stmt = $pdo->prepare("SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
    $stmt->execute([$cart_id, $product_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        $new_qty = (int)$existing['quantity'] + $quantity;
        if ($new_qty > $stock) {
            jsonOut(422, ['ok' => false, 'error' => "Cannot exceed available stock ({$stock} total)."]);
        }
        $upd = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
        $upd->execute([$new_qty, (int)$existing['cart_item_id']]);
    } else {
        $ins = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)");
        $ins->execute([$cart_id, $product_id, $quantity]);
    }

    jsonOut(200, array_merge(['ok' => true, 'message' => 'Item added to cart.'], getCartSummary($pdo, $user_id)));
}

//Update quantity
if ($action === 'update') {
    $cart_item_id = filter_var($input['cart_item_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity     = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);

    if (!$cart_item_id || $cart_item_id < 1) {
        jsonOut(422, ['ok' => false, 'error' => 'Invalid cart item.']);
    }

    //Explicitly reject 0 or negative quantities instead of silently fixing
    if ($quantity === false || $quantity < 1) {
        jsonOut(422, ['ok' => false, 'error' => 'Quantity must be at least 1. Use Remove to delete an item.']);
    }

    $stmt = $pdo->prepare(
        "SELECT ci.cart_item_id, p.product_price, p.product_stock, p.product_available,
                p.product_status, s.verification_status
         FROM cart_items ci
         JOIN carts c ON c.cart_id = ci.cart_id
         JOIN products p ON p.product_id = ci.product_id
         JOIN seller_profiles s ON s.seller_id = p.seller_id
         WHERE ci.cart_item_id = ? AND c.user_id = ?"
    );
    $stmt->execute([$cart_item_id, $user_id]);
    $item = $stmt->fetch();

    if (!$item) {
        jsonOut(404, ['ok' => false, 'error' => 'Cart item not found.']);
    }

    if (
        (int)$item['product_available'] !== 1
        || $item['product_status'] !== 'approved'
        || $item['verification_status'] !== 'approved'
    ) {
        jsonOut(422, ['ok' => false, 'error' => 'This product is no longer available.']);
    }

    $stock = (int)$item['product_stock'];
    if ($quantity > $stock) {
        jsonOut(422, ['ok' => false, 'error' => "Only {$stock} item(s) available in stock."]);
    }

    $upd = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
    $upd->execute([$quantity, $cart_item_id]);

    $line_total = round((float)$item['product_price'] * $quantity, 2);

    jsonOut(200, array_merge([
        'ok'           => true,
        'message'      => 'Quantity updated.',
        'cart_item_id' => $cart_item_id,
        'quantity'     => $quantity,
        'line_total'   => $line_total,
    ], getCartSummary($pdo, $user_id)));
}

//Remove item
if ($action === 'remove') {
    $cart_item_id = filter_var($input['cart_item_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$cart_item_id || $cart_item_id < 1) {
        jsonOut(422, ['ok' => false, 'error' => 'Invalid cart item.']);
    }

    $del = $pdo->prepare(
        "DELETE ci FROM cart_items ci
         JOIN carts c ON c.cart_id = ci.cart_id
         WHERE ci.cart_item_id = ? AND c.user_id = ?"
    );
    $del->execute([$cart_item_id, $user_id]);

    jsonOut(200, array_merge([
        'ok'           => true,
        'message'      => 'Item removed from cart.',
        'cart_item_id' => $cart_item_id,
    ], getCartSummary($pdo, $user_id)));
}

jsonOut(400, ['ok' => false, 'error' => 'Unsupported cart action.']);