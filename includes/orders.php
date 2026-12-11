<?php
// includes/orders.php  (M5)
// Order status rules, shared by checkout (M5), admin orders (M5),
// buyer order history (M2) and the seller orders page (M6).
//
// How to use it:
//   require_once __DIR__ . '/../includes/db.php';      // gives $pdo
//   require_once __DIR__ . '/../includes/orders.php';
//
//   changeOrderStatus($pdo, $orderId, 'processing', currentUser()['user_id']);
//   allowedNextStatuses('confirmed');   // ['processing', 'cancelled']
//   orderStatusLabel('pending_payment'); // 'Pending payment'
//
// Never write UPDATE orders SET order_status = ... yourself.
// Always call changeOrderStatus(), so the history table and audit log stay correct.

require_once __DIR__ . '/audit.php';

/** Thrown when a status change is not allowed (wrong transition, order not found). */
class OrderStatusException extends RuntimeException
{
}

/** Every order status, in the order they normally happen, with the text shown to users. */
const ORDER_STATUSES = [
    'pending_payment' => 'Pending payment',
    'confirmed'       => 'Confirmed',
    'processing'      => 'Processing',
    'completed'       => 'Completed',
    'cancelled'       => 'Cancelled',
    'failed'          => 'Failed',
];

/**
 * The state machine: which status can move to which.
 * Anything not listed here is rejected.
 *   pending_payment -> confirmed (paid), failed (payment failed), cancelled
 *   confirmed       -> processing, cancelled
 *   processing      -> completed
 *   completed, cancelled, failed are final.
 * Business rule 5: an order can only be cancelled BEFORE processing.
 */
const ORDER_TRANSITIONS = [
    'pending_payment' => ['confirmed', 'failed', 'cancelled'],
    'confirmed'       => ['processing', 'cancelled'],
    'processing'      => ['completed'],
    'completed'       => [],
    'cancelled'       => [],
    'failed'          => [],
];

/** Statuses that give the stock back to the products. */
const ORDER_STOCK_RETURN_STATUSES = ['cancelled', 'failed'];

function orderStatusLabel(string $status): string
{
    return ORDER_STATUSES[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

/** CSS class for the coloured status badge (styles are in checkout/assets/checkout.css). */
function orderStatusBadgeClass(string $status): string
{
    return 'sr-badge sr-badge-' . preg_replace('/[^a-z_]/', '', $status);
}

/** The statuses an order can move to next. Empty array = final status. */
function allowedNextStatuses(string $current): array
{
    return ORDER_TRANSITIONS[$current] ?? [];
}

function canChangeOrderStatus(string $from, string $to): bool
{
    return in_array($to, allowedNextStatuses($from), true);
}

/**
 * Read one value from the settings table, e.g. getSetting($pdo, 'commission_rate', '10.00').
 * Falls back to $default if the row (or the table) is missing.
 */
function getSetting(PDO $pdo, string $key, string $default): string
{
    try {
        $st = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $st->execute([$key]);
        $value = $st->fetchColumn();
        return $value === false ? $default : (string)$value;
    } catch (PDOException $e) {
        error_log('getSetting(' . $key . ') failed: ' . $e->getMessage());
        return $default;
    }
}

/**
 * Change an order's status safely.
 *
 * - Locks the order row (SELECT ... FOR UPDATE) so two admins can't change it at the same time.
 * - Rejects any transition not in ORDER_TRANSITIONS.
 * - Writes a row to order_status_history and to audit_logs.
 * - Cancelled / failed: puts the stock back and updates the payment.
 *
 * If you call it inside your own transaction it joins that transaction;
 * otherwise it starts and commits its own.
 *
 * @return array ['old' => old status, 'new' => new status]
 * @throws OrderStatusException when the change is not allowed
 */
function changeOrderStatus(PDO $pdo, int $orderId, string $newStatus, ?int $changedBy): array
{
    if (!array_key_exists($newStatus, ORDER_STATUSES)) {
        throw new OrderStatusException('Unknown order status.');
    }

    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $st = $pdo->prepare('SELECT order_status FROM orders WHERE order_id = ? FOR UPDATE');
        $st->execute([$orderId]);
        $oldStatus = $st->fetchColumn();

        if ($oldStatus === false) {
            throw new OrderStatusException('Order #' . $orderId . ' was not found.');
        }
        if (!canChangeOrderStatus($oldStatus, $newStatus)) {
            throw new OrderStatusException(sprintf(
                'Order #%d cannot change from %s to %s.',
                $orderId,
                orderStatusLabel($oldStatus),
                orderStatusLabel($newStatus)
            ));
        }

        $pdo->prepare('UPDATE orders SET order_status = ? WHERE order_id = ?')
            ->execute([$newStatus, $orderId]);

        $pdo->prepare('INSERT INTO order_status_history (order_id, changed_by, old_status, new_status)
                       VALUES (?, ?, ?, ?)')
            ->execute([$orderId, $changedBy, $oldStatus, $newStatus]);

        logAudit($pdo, $changedBy, 'order', $orderId, 'order_status', $oldStatus, $newStatus);

        if (in_array($newStatus, ORDER_STOCK_RETURN_STATUSES, true)) {
            restoreOrderStock($pdo, $orderId, $changedBy);

            // A paid order that is cancelled gets refunded; an unpaid one is marked failed.
            $pdo->prepare("UPDATE payments SET payment_status = 'refunded'
                           WHERE order_id = ? AND payment_status = 'success'")
                ->execute([$orderId]);
            $pdo->prepare("UPDATE payments SET payment_status = 'failed'
                           WHERE order_id = ? AND payment_status = 'pending'")
                ->execute([$orderId]);
        }

        if ($ownTransaction) {
            $pdo->commit();
        }
        return ['old' => $oldStatus, 'new' => $newStatus];
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Put every item's quantity back into product_stock (used when an order is cancelled or fails).
 * Products are locked in product_id order so two cancellations can't deadlock.
 * Each stock change is written to the audit log.
 */
function restoreOrderStock(PDO $pdo, int $orderId, ?int $changedBy): void
{
    // How many of each product the order holds
    $st = $pdo->prepare('SELECT product_id, SUM(quantity) AS qty
                         FROM order_items WHERE order_id = ?
                         GROUP BY product_id');
    $st->execute([$orderId]);
    $quantities = [];
    foreach ($st->fetchAll() as $row) {
        $quantities[(int)$row['product_id']] = (int)$row['qty'];
    }
    if (!$quantities) {
        return; // e.g. a failed payment never saved any items
    }

    // Lock those products, lowest id first
    $ids = array_keys($quantities);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT product_id, product_stock FROM products
                         WHERE product_id IN ($placeholders)
                         ORDER BY product_id FOR UPDATE");
    $st->execute($ids);

    $update = $pdo->prepare('UPDATE products SET product_stock = product_stock + ? WHERE product_id = ?');
    foreach ($st->fetchAll() as $row) {
        $id  = (int)$row['product_id'];
        $old = (int)$row['product_stock'];
        $new = $old + $quantities[$id];
        $update->execute([$quantities[$id], $id]);
        logAudit($pdo, $changedBy, 'product', $id, 'product_stock', (string)$old, (string)$new);
    }
}
