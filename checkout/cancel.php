<?php
// checkout/cancel.php  (M5) – the buyer cancels their own order (POST only).
// Business rule 5: only before Processing (changeOrderStatus() enforces it);
// cancelling puts the stock back and refunds a paid order.

declare(strict_types=1);
require_once __DIR__ . '/_checkout.php';

$user    = requireShopper();
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$orderId) {
    header('Location: index.php');
    exit;
}
if (!csrf_check()) {
    setFlash('danger', 'Your session expired. Please try again.');
    header('Location: receipt.php?id=' . $orderId);
    exit;
}

// Only the buyer who placed the order may cancel it
$st = $pdo->prepare('SELECT user_id FROM orders WHERE order_id = ?');
$st->execute([$orderId]);
if ((int)$st->fetchColumn() !== (int)$user['user_id']) {
    http_response_code(404);
    exit('404 – Order not found.');
}

try {
    changeOrderStatus($pdo, $orderId, 'cancelled', (int)$user['user_id']);
    setFlash('success', 'Order #' . $orderId . ' was cancelled. Any payment will be refunded.');
} catch (OrderStatusException $e) {
    setFlash('danger', 'This order can no longer be cancelled because the seller has started processing it.');
} catch (Throwable $e) {
    error_log('Cancel order #' . $orderId . ' failed: ' . $e->getMessage());
    setFlash('danger', 'Something went wrong. The order was not cancelled.');
}

header('Location: receipt.php?id=' . $orderId);
exit;
