<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header('Location: index.php?err=csrf');
    exit;
}

$pdo     = db();
$user_id = (int)currentUser()['user_id'];
$action  = (string)($_POST['action'] ?? 'add');

//Add cart
if ($action === 'add') {
    $product_id = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $quantity   = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    if (!$product_id || $product_id < 1) {
        header('Location: ../catalog/');
        exit;
    }

    //Explicitly reject 0, negative or invalid quantities instead of silently fixing
    if ($quantity === false || $quantity === null || $quantity < 1) {
        header('Location: index.php?err=invalid_qty');
        exit;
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
        header('Location: index.php?err=unavailable');
        exit;
    }

    if ((int)$product['seller_user_id'] === $user_id) {
        header('Location: index.php?err=own_product');
        exit;
    }

    $stock = (int)$product['product_stock'];
    if ($stock < 1) {
        header('Location: index.php?err=out_of_stock');
        exit;
    }
    if ($quantity > $stock) {
        header('Location: index.php?err=exceeds_stock&max=' . $stock);
        exit;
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

    //Check if product already exists in cart
    $stmt = $pdo->prepare("SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
    $stmt->execute([$cart_id, $product_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        $new_qty = (int)$existing['quantity'] + $quantity;
        if ($new_qty > $stock) {
            header('Location: index.php?err=exceeds_stock&max=' . $stock);
            exit;
        }
        $upd = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
        $upd->execute([$new_qty, (int)$existing['cart_item_id']]);
    } else {
        $ins = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)");
        $ins->execute([$cart_id, $product_id, $quantity]);
    }

    header('Location: index.php?added=1');
    exit;
}

//Update quantity
if ($action === 'update') {
    $cart_item_id = filter_input(INPUT_POST, 'cart_item_id', FILTER_VALIDATE_INT);
    $quantity     = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    if (!$cart_item_id || $cart_item_id < 1) {
        header('Location: index.php?err=invalid_item');
        exit;
    }

    //Explicitly reject 0 or negative quantities
    if ($quantity === false || $quantity === null || $quantity < 1) {
        header('Location: index.php?err=invalid_qty');
        exit;
    }

    $stmt = $pdo->prepare(
        "SELECT ci.cart_item_id, p.product_stock, p.product_available, p.product_status, s.verification_status
         FROM cart_items ci
         JOIN carts c ON c.cart_id = ci.cart_id
         JOIN products p ON p.product_id = ci.product_id
         JOIN seller_profiles s ON s.seller_id = p.seller_id
         WHERE ci.cart_item_id = ? AND c.user_id = ?"
    );
    $stmt->execute([$cart_item_id, $user_id]);
    $item = $stmt->fetch();

    if (!$item) {
        header('Location: index.php?err=invalid_item');
        exit;
    }

    if (
        (int)$item['product_available'] !== 1
        || $item['product_status'] !== 'approved'
        || $item['verification_status'] !== 'approved'
    ) {
        header('Location: index.php?err=unavailable');
        exit;
    }

    $stock = (int)$item['product_stock'];
    if ($quantity > $stock) {
        header('Location: index.php?err=exceeds_stock&max=' . $stock);
        exit;
    }

    $upd = $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
    $upd->execute([$quantity, $cart_item_id]);

    header('Location: index.php?updated=1');
    exit;
}

//Remove item
if ($action === 'remove') {
    $cart_item_id = filter_input(INPUT_POST, 'cart_item_id', FILTER_VALIDATE_INT);

    if ($cart_item_id && $cart_item_id > 0) {
        $del = $pdo->prepare(
            "DELETE ci FROM cart_items ci
             JOIN carts c ON c.cart_id = ci.cart_id
             WHERE ci.cart_item_id = ? AND c.user_id = ?"
        );
        $del->execute([$cart_item_id, $user_id]);
    }

    header('Location: index.php?removed=1');
    exit;
}

header('Location: index.php');
exit;