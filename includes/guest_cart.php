<?php
// includes/guest_cart.php
// Cart for visitors who are NOT logged in (added by M3 so guests can add to cart).
//
// How it works:
//   - A guest's cart lives in the PHP session: $_SESSION['guest_cart'] = [product_id => quantity].
//     No database change is needed.
//   - When the guest logs in, auth/login.php calls mergeGuestCartIntoUser() and the items
//     move into their normal database cart (carts / cart_items).
//   - Checkout still needs a login (an order must belong to a user), so the cart page sends
//     guests to the login page with a link back to checkout.
//
// Used by: cart/cart-action.php, cart/index.php, auth/login.php, includes/header.php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

const GUEST_CART_MAX_LINES = 30;   // different products in one guest cart (keeps the session small)
const CART_MAX_QTY         = 99;   // most of one product in a single line

/** The guest cart as [product_id => quantity], cleaned so only whole positive numbers stay. */
function guestCartLines(): array
{
    $clean = [];
    foreach (($_SESSION['guest_cart'] ?? []) as $pid => $qty) {
        if ((int)$pid > 0 && (int)$qty > 0) {
            $clean[(int)$pid] = min((int)$qty, CART_MAX_QTY);
        }
    }
    return $clean;
}

/** Stock and owner of a product, but only if shoppers are allowed to buy it right now. */
function cartProductInfo(int $productId): ?array
{
    $st = db()->prepare(
        "SELECT p.product_id, p.product_stock, s.user_id AS seller_user_id
           FROM products p
           JOIN seller_profiles s ON s.seller_id = p.seller_id
           JOIN users u           ON u.user_id   = s.user_id
          WHERE p.product_id = ? AND p.product_available = 1 AND p.product_status = 'approved'
            AND s.verification_status = 'approved' AND u.user_status = 'active'"
    );
    $st->execute([$productId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** Add to the guest cart. Returns a status word: ok, unavailable, out_of_stock or cart_full. */
function guestCartAdd(int $productId, int $qty): string
{
    $qty  = max(1, min($qty, CART_MAX_QTY));
    $info = $productId > 0 ? cartProductInfo($productId) : null;
    if (!$info) {
        return 'unavailable';
    }
    $stock = (int)$info['product_stock'];
    if ($stock <= 0) {
        return 'out_of_stock';
    }
    $lines = guestCartLines();
    if (!isset($lines[$productId]) && count($lines) >= GUEST_CART_MAX_LINES) {
        return 'cart_full';
    }
    $lines[$productId] = min(($lines[$productId] ?? 0) + $qty, $stock, CART_MAX_QTY);
    $_SESSION['guest_cart'] = $lines;
    return 'ok';
}

/** Set an exact quantity for one line (0 or less removes it). Never goes above stock. */
function guestCartSet(int $productId, int $qty): void
{
    $lines = guestCartLines();
    if (!isset($lines[$productId])) {
        return;
    }
    if ($qty <= 0) {
        unset($lines[$productId]);
    } else {
        $info = cartProductInfo($productId);
        $lines[$productId] = $info ? max(1, min($qty, (int)$info['product_stock'], CART_MAX_QTY)) : $lines[$productId];
    }
    $_SESSION['guest_cart'] = $lines;
}

function guestCartRemove(int $productId): void
{
    $lines = guestCartLines();
    unset($lines[$productId]);
    $_SESSION['guest_cart'] = $lines;
}

/**
 * Guest cart rows shaped like the rows cart/index.php gets from the database
 * (cart_item_id is null because guest lines have no database id).
 * Products that were deleted since are dropped from the cart.
 */
function guestCartItems(): array
{
    $lines = guestCartLines();
    if (!$lines) {
        return [];
    }
    $ids = array_keys($lines);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = db()->prepare(
        "SELECT p.product_id, p.product_name, p.product_price, p.product_stock, p.product_available, s.shop_name
           FROM products p JOIN seller_profiles s ON s.seller_id = p.seller_id
          WHERE p.product_id IN ($in)"
    );
    $st->execute($ids);
    $found = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $found[(int)$row['product_id']] = $row;
    }
    $items = [];
    foreach ($lines as $pid => $qty) {
        if (!isset($found[$pid])) {
            unset($lines[$pid]);
            continue;
        }
        $items[] = $found[$pid] + ['cart_item_id' => null, 'quantity' => $qty];
    }
    $_SESSION['guest_cart'] = $lines;
    return $items;
}

/** Number of items in the cart: from the session for guests, from the database for users. */
function cartItemCount(): int
{
    $user = currentUser();
    if (!$user) {
        return array_sum(guestCartLines());
    }
    try {
        $st = db()->prepare(
            'SELECT COALESCE(SUM(ci.quantity), 0)
               FROM carts c JOIN cart_items ci ON ci.cart_id = c.cart_id WHERE c.user_id = ?'
        );
        $st->execute([(int)$user['user_id']]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) {
        return 0;   // the badge is cosmetic, never break a page because of it
    }
}

/**
 * Move the guest cart into this user's database cart (called right after a successful login).
 * Same safety rules as adding normally: skips unavailable products and the user's own products,
 * and never goes above stock. Returns how many product lines were moved.
 */
function mergeGuestCartIntoUser(int $userId): int
{
    $lines = guestCartLines();
    if (!$lines) {
        return 0;
    }
    $pdo   = db();
    $moved = 0;
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT cart_id FROM carts WHERE user_id = ? ORDER BY cart_id LIMIT 1');
        $st->execute([$userId]);
        $cartId = (int)$st->fetchColumn();
        if ($cartId === 0) {
            $pdo->prepare('INSERT INTO carts (user_id) VALUES (?)')->execute([$userId]);
            $cartId = (int)$pdo->lastInsertId();
        }
        $find   = $pdo->prepare('SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?');
        $update = $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?');
        $insert = $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)');
        foreach ($lines as $pid => $qty) {
            $info = cartProductInfo($pid);
            if (!$info || (int)$info['product_stock'] <= 0 || (int)$info['seller_user_id'] === $userId) {
                continue;
            }
            $stock = (int)$info['product_stock'];
            $find->execute([$cartId, $pid]);
            if ($row = $find->fetch(PDO::FETCH_ASSOC)) {
                $update->execute([min((int)$row['quantity'] + $qty, $stock, CART_MAX_QTY), $row['cart_item_id']]);
            } else {
                $insert->execute([$cartId, $pid, min($qty, $stock, CART_MAX_QTY)]);
            }
            $moved++;
        }
        $pdo->commit();
        unset($_SESSION['guest_cart']);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Guest cart merge failed: ' . $e->getMessage());
        return 0;   // the guest cart stays in the session, so nothing is lost; login still works
    }
    return $moved;
}

// ---------------------------------------------------------------------------
// Answering "add to cart" (used by cart/cart-action.php)
// ---------------------------------------------------------------------------

/** True when the page's JavaScript asked for JSON (the animated add-to-cart button). */
function cartWantsJson(): bool
{
    return ($_POST['ajax'] ?? '') === '1'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function cartMessage(string $status): string
{
    return match ($status) {
        'ok'           => 'Added to your cart.',
        'own_product'  => 'You cannot add your own product to your cart.',
        'out_of_stock' => 'Sorry, this product is out of stock.',
        'unavailable'  => 'This product is no longer available.',
        'cart_full'    => 'Your cart is full. Please check out or remove something first.',
        'csrf'         => 'Your session expired. Please refresh the page and try again.',
        default        => 'Could not update your cart. Please try again.',
    };
}

/** Finish an add-to-cart request: JSON for the animated button, a redirect for plain forms. */
function cartFinish(string $status): void
{
    $ok = $status === 'ok';
    if (cartWantsJson()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!$ok) {
            http_response_code($status === 'csrf' ? 403 : 409);
        }
        echo json_encode([
            'ok'      => $ok,
            'status'  => $status,
            'message' => cartMessage($status),
            'count'   => cartItemCount(),
            'cartUrl' => app_url('cart/'),
        ]);
        exit;
    }
    header('Location: ' . ($ok ? 'index.php?added=1' : 'index.php?err=' . $status));
    exit;
}

/** Handle add / update / remove for someone who is not logged in. Always ends the request. */
function guestCartHandle(string $action): void
{
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity  = (int)($_POST['quantity'] ?? 1);

    if ($action === 'add') {
        if ($productId <= 0) {
            header('Location: ../catalog/');
            exit;
        }
        cartFinish(guestCartAdd($productId, $quantity));
    }
    if ($action === 'update' || $action === 'remove') {
        if ($action === 'remove') {
            guestCartRemove($productId);
        } else {
            guestCartSet($productId, $quantity);
        }
        header('Location: index.php?updated=1');
        exit;
    }
    header('Location: index.php');
    exit;
}
