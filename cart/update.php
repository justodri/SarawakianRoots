<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/security.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header("Location: index.php?err=csrf");
    exit;
}

$user_id      = (int)currentUser()['user_id'];
$cart_item_id = (int)($_POST['cart_item_id'] ?? 0);
$action       = $_POST['action'] ?? 'update';
$quantity     = (int)($_POST['quantity'] ?? 0);

//Verify this cart item belongs to the logged-in user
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
?>