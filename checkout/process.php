<?php
// checkout/process.php  (M5) – receives Pay / Simulate failed payment from payment.php
// and runs the checkout transaction (placeOrder() in _checkout.php). No page of its own.

declare(strict_types=1);
require_once __DIR__ . '/_checkout.php';

$user = requireShopper();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
if (!csrf_check()) {
    setFlash('danger', 'Your session expired. Please try again.');
    header('Location: payment.php');
    exit;
}

$action = $_POST['action'] ?? '';
if (!in_array($action, ['pay', 'fail'], true)) {
    header('Location: payment.php');
    exit;
}

header('Location: ' . completeCheckout($pdo, $user, $action === 'fail'));
exit;
