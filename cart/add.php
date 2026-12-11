<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

//Make sure user is logged in so buyers and sellers can both buy
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header("Location: index.php?err=csrf");
    exit;
}

$user_id    = (int)currentUser()['user_id'];
$product_id = (int)($_POST['product_id'] ?? 0);
$quantity   = (int)($_POST['quantity'] ?? 1);

if ($quantity < 1) {
    $quantity = 1;
}

if ($product_id <= 0) {
    header("Location: ../catalog/");
    exit;
}

//Check product stock and seller info using prepared statement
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

//Prevent seller from buying their own item
if ((int)$product['seller_user_id'] === $user_id) {
    header("Location: index.php?err=own_product");
    exit;
}

$stock_qty = (int)$product['product_stock'];
if ($stock_qty <= 0) {
    header("Location: index.php?err=out_of_stock");
    exit;
}

//Find existing cart for this user or create a new one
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

//Check if product is already inside cart_items
$stmt = $conn->prepare("SELECT cart_item_id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
$stmt->bind_param("ii", $cart_id, $product_id);
$stmt->execute();
$item_result = $stmt->get_result();

if ($item_result->num_rows > 0) {
    //Update existing quantity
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
    //Insert new item into cart_items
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
?>