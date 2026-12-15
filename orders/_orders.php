<?php
// orders/_orders.php  (M2)
// Shared setup for the buyer's order pages (order history + order details).
require_once __DIR__ . '/../includes/auth.php';      // requireLogin(), currentUser() (M2)
require_once __DIR__ . '/../includes/db.php';        // database connection (M1)
require_once __DIR__ . '/../includes/security.php';  // e(), csrf_token() (M8)
require_once __DIR__ . '/../includes/orders.php';    // order status labels and rules (M5)

$pdo = authPdo();
requireLogin();

const ORDERS_PER_PAGE = 10;

/** "RM 1,234.50" */
function rm(float|string|null $amount): string
{
    return 'RM ' . number_format((float)$amount, 2);
}

/** "8 Dec 2026, 3:45 PM" */
function orderDate(?string $datetime): string
{
    return $datetime ? date('j M Y, g:i A', strtotime($datetime)) : '';
}
