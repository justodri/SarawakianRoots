<?php
// checkout/_mailer.php  (M5)
// Sends the order receipt by email with PHPMailer through Gmail SMTP.
//
// Setup (once):
//   1. Get PHPMailer, either way:
//        composer require phpmailer/phpmailer          (creates vendor/)
//      or download it from https://github.com/PHPMailer/PHPMailer and copy its src/ folder to
//      lib/PHPMailer/src/
//   2. In includes/config.php add the smtp_* keys shown in includes/config.example.php.
//      For Gmail use an App Password (Google Account > Security > App passwords),
//      never your real Gmail password. config.php is in .gitignore, so it never reaches GitHub.
//
// If PHPMailer or the settings are missing, the order still goes through:
// sendReceiptEmail() just returns sent = false and writes the reason to the PHP error log.

declare(strict_types=1);

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(404);
    exit;
}

/** Load PHPMailer from vendor/ (Composer) or lib/PHPMailer/src/ (manual copy). */
function loadPhpMailer(): bool
{
    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return true;
    }
    $root = dirname(__DIR__);
    if (is_file($root . '/vendor/autoload.php')) {
        require_once $root . '/vendor/autoload.php';
    } elseif (is_file($root . '/lib/PHPMailer/src/PHPMailer.php')) {
        require_once $root . '/lib/PHPMailer/src/Exception.php';
        require_once $root . '/lib/PHPMailer/src/PHPMailer.php';
        require_once $root . '/lib/PHPMailer/src/SMTP.php';
    }
    return class_exists('PHPMailer\\PHPMailer\\PHPMailer');
}

/**
 * Email the receipt for an order to the buyer.
 * @return array ['sent' => bool, 'to' => buyer email]
 */
function sendReceiptEmail(PDO $pdo, int $orderId): array
{
    $order = getReceipt($pdo, $orderId);
    if (!$order) {
        return ['sent' => false, 'to' => ''];
    }
    $to = $order['user_email'];

    $cfg = appConfig();
    if (empty($cfg['smtp_host']) || empty($cfg['smtp_user']) || empty($cfg['smtp_pass'])) {
        error_log("Receipt email for order #$orderId not sent: smtp_* settings missing in includes/config.php");
        return ['sent' => false, 'to' => $to];
    }
    if (!loadPhpMailer()) {
        error_log("Receipt email for order #$orderId not sent: PHPMailer is not installed");
        return ['sent' => false, 'to' => $to];
    }

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $cfg['smtp_host'];
        $mail->Port       = (int)($cfg['smtp_port'] ?? 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['smtp_user'];
        $mail->Password   = $cfg['smtp_pass'];
        $mail->SMTPSecure = $mail->Port === 465
            ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout    = 15;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($cfg['mail_from'] ?? $cfg['smtp_user'], $cfg['mail_from_name'] ?? 'Sarawakian Roots');
        $mail->addAddress($to, $order['buyer_name']);
        $mail->isHTML(true);
        $mail->Subject = 'Your Sarawakian Roots receipt – Order #' . $orderId;
        $mail->Body    = receiptEmailHtml($order);
        $mail->AltBody = receiptEmailText($order);
        $mail->send();
        return ['sent' => true, 'to' => $to];
    } catch (Throwable $e) {
        error_log("Receipt email for order #$orderId failed: " . $e->getMessage());
        return ['sent' => false, 'to' => $to];
    }
}

function receiptEmailHtml(array $o): string
{
    $rows = '';
    foreach ($o['items'] as $i) {
        $rows .= '<tr>'
            . '<td style="padding:8px;border-bottom:1px solid #eee">' . e($i['product_name'])
            . '<br><small style="color:#777">Sold by ' . e($i['shop_name']) . '</small></td>'
            . '<td style="padding:8px;border-bottom:1px solid #eee;text-align:center">' . (int)$i['quantity'] . '</td>'
            . '<td style="padding:8px;border-bottom:1px solid #eee;text-align:right">' . money($i['line_total']) . '</td>'
            . '</tr>';
    }
    $line = fn(string $label, string $value) =>
        '<tr><td style="padding:4px 8px;color:#555">' . $label . '</td><td style="padding:4px 8px;text-align:right">' . $value . '</td></tr>';

    $payment = $o['payment'];
    $discount = (float)$o['discount_amount'] > 0
        ? $line('Discount' . ($o['voucher_code'] ? ' (' . e($o['voucher_code']) . ')' : ''), '−' . money($o['discount_amount']))
        : '';

    return '<div style="font-family:Arial,sans-serif;max-width:600px;margin:auto;color:#222">'
        . '<h2 style="color:#1d4a35">Thank you for your order!</h2>'
        . '<p>Hi ' . e($o['buyer_name']) . ', here is your receipt for <strong>Order #' . (int)$o['order_id'] . '</strong>'
        . ' placed on ' . e(niceDate($o['order_created'])) . '.</p>'
        . '<p>Status: <strong>' . e(orderStatusLabel($o['order_status'])) . '</strong><br>'
        . 'Payment: ' . e(paymentMethodLabel($payment['method'] ?? '')) . ' (' . e($payment['payment_status'] ?? '') . ')'
        . ($payment && $payment['transaction_ref'] ? '<br>Transaction ref: ' . e($payment['transaction_ref']) : '') . '</p>'
        . '<table style="width:100%;border-collapse:collapse"><tr style="background:#f6f1e8">'
        . '<th style="padding:8px;text-align:left">Product</th><th style="padding:8px">Qty</th><th style="padding:8px;text-align:right">Total</th></tr>'
        . $rows . '</table>'
        . '<table style="width:100%;margin-top:12px">'
        . $line('Subtotal', money($o['subtotal']))
        . $line('Delivery fee', money($o['delivery_fee']))
        . $line('Service fee', money($o['service_fee']))
        . $discount
        . '<tr><td style="padding:8px;font-weight:bold">Total</td><td style="padding:8px;text-align:right;font-weight:bold;color:#1d4a35">' . money($o['total']) . '</td></tr>'
        . '</table>'
        . '<p style="margin-top:16px"><strong>Ship to</strong><br>' . e($o['shipping_name']) . ' · ' . e($o['shipping_phone']) . '<br>'
        . e($o['shipping_address']) . '<br>' . e($o['shipping_postcode']) . ' ' . e($o['shipping_city']) . ', ' . e($o['shipping_state']) . '</p>'
        . '<p style="color:#777">Thank you for supporting local Sarawak makers.<br>Sarawakian Roots</p>'
        . '</div>';
}

function receiptEmailText(array $o): string
{
    $text = "Thank you for your order!\n\nOrder #{$o['order_id']} – " . orderStatusLabel($o['order_status']) . "\n\n";
    foreach ($o['items'] as $i) {
        $text .= "{$i['product_name']} x{$i['quantity']}  " . money($i['line_total']) . "\n";
    }
    $text .= "\nSubtotal: " . money($o['subtotal'])
        . "\nDelivery fee: " . money($o['delivery_fee'])
        . "\nService fee: " . money($o['service_fee'])
        . ((float)$o['discount_amount'] > 0 ? "\nDiscount: -" . money($o['discount_amount']) : '')
        . "\nTotal: " . money($o['total'])
        . "\n\nShip to: {$o['shipping_name']}, {$o['shipping_address']}, {$o['shipping_postcode']} {$o['shipping_city']}, {$o['shipping_state']}\n";
    return $text;
}
