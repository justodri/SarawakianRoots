<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header("Location: index.php?err=csrf");
    exit;
}

$user_id = (int)currentUser()['user_id'];
$action  = $_POST['action'] ?? 'add';

if ($action === 'add') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity   = (int)($_POST['quantity'] ?? 1);

    if ($quantity < 1) {
        $quantity = 1;
    }

    if ($product_id <= 0) {
        header("Location: ../catalog/");
        exit;
    }

    $sql = "SELECT p.product_id, p.product_stock, s.user_id AS seller_user_id
            FROM products p
            JOIN seller_profiles s ON s.seller_id = p.seller_id
            WHERE p.product_id = ? AND p.product_available = 1 AND s.verification_status = 'approved'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        header("Location: index.php?err=unavailable");
        exit;
    }

    $product = $result->fetch_assoc();
    $stmt->close();

    if ((int)$product['seller_user_id'] === $user_id) {
        header("Location: index.php?err=own_product");
        exit;
    }

    $stock_qty = (int)$product['product_stock'];
    if ($stock_qty <= 0) {
        header("Location: index.php?err=out_of_stock");
        exit;
    }

    $stmt = $conn->prepare("SELECT cart_id FROM carts WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $cart_result = $stmt->get_result();

    if ($cart_result->num_rows > 0) {
        $cart_row = $cart_result->fetch_assoc();
        $cart_id = (int)$cart_row['cart_id'];
    } else {
        $insert_cart = $conn->prepare("INSERT INTO carts (user_id) VALUES (?)");
        $insert_cart->bind_param("i", $user_id);
        $insert_cart->execute();
        $cart_id = $conn->insert_id;
        $insert_cart->close();
    }
    $stmt->close();

    $stmt = $conn->prepare("SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $cart_id, $product_id);
    $stmt->execute();
    $item_result = $stmt->get_result();

    if ($item_result->num_rows > 0) {
        $item_row = $item_result->fetch_assoc();
        $new_qty = (int)$item_row['quantity'] + $quantity;
        if ($new_qty > $stock_qty) {
            $new_qty = $stock_qty;
        }

        $update_stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
        $update_stmt->bind_param("ii", $new_qty, $item_row['cart_item_id']);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        if ($quantity > $stock_qty) {
            $quantity = $stock_qty;
        }

        $insert_stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)");
        $insert_stmt->bind_param("iii", $cart_id, $product_id, $quantity);
        $insert_stmt->execute();
        $insert_stmt->close();
    }
    $stmt->close();

    header("Location: index.php?added=1");
    exit;
}

elseif ($action === 'update' || $action === 'remove') {
    $cart_item_id = (int)($_POST['cart_item_id'] ?? 0);
    $quantity     = (int)($_POST['quantity'] ?? 0);
    $sql = "SELECT ci.cart_item_id, p.product_stock
            FROM cart_items ci
            JOIN carts c ON c.cart_id = ci.cart_id
            JOIN products p ON p.product_id = ci.product_id
            WHERE ci.cart_item_id = ? AND c.user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $cart_item_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stock_qty = (int)$row['product_stock'];

        if ($action === 'remove' || $quantity <= 0) {
            $del_stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_item_id = ?");
            $del_stmt->bind_param("i", $cart_item_id);
            $del_stmt->execute();
            $del_stmt->close();
        } else {
            if ($quantity > $stock_qty) {
                $quantity = $stock_qty;
            }
            $upd_stmt = $conn->prepare("UPDATE cart_items SET quantity = ? WHERE cart_item_id = ?");
            $upd_stmt->bind_param("ii", $quantity, $cart_item_id);
            $upd_stmt->execute();
            $upd_stmt->close();
        }
    }
    $stmt->close();

    header("Location: index.php?updated=1");
    exit;
}

header("Location: index.php");
exit;
?>