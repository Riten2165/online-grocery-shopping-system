<?php
require_once 'config.php';

requireLogin();

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($orderId < 1) {
    header('Location: account.php');
    exit;
}

$stmt = $pdo->prepare("SELECT o.*, oi.product_id, oi.quantity, oi.price, p.name as product_name
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    WHERE o.id = ? AND o.user_id = ?");
$stmt->execute([$orderId, $_SESSION['user_id']]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    header('Location: account.php');
    exit;
}

$order = $rows[0];
$items = $rows;
$addr = array_filter([
    $order['address_line1'],
    $order['address_line2'],
    trim(($order['city'] ?? '') . ', ' . ($order['state'] ?? '')),
    $order['pincode']
]);
$addressLine = implode(', ', $addr);

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?= $orderId ?> - FreshCart</title>
    <style>
        body { font-family: sans-serif; padding: 2rem; max-width: 480px; margin: 0 auto; }
        .grand-total { font-size: 1.25rem; font-weight: bold; margin-top: 1rem; padding-top: 1rem; border-top: 2px solid #0d9488; }
        .invoice-item { display: flex; justify-content: space-between; padding: 0.35rem 0; border-bottom: 1px solid #eee; }
        h2 { color: #0d9488; }
    </style>
</head>
<body>
    <h2>FreshCart – Invoice</h2>
    <p><strong>Order #<?= $orderId ?></strong></p>
    <p>Delivery: <?= htmlspecialchars($addressLine ?: '-') ?></p>
    <p>Phone: <?= htmlspecialchars($order['phone'] ?? '-') ?> | Payment: <?= htmlspecialchars($order['payment_method'] ?? '-') ?></p>
    <hr>
    <?php foreach ($items as $i): ?>
        <div class="invoice-item">
            <span><?= htmlspecialchars($i['product_name']) ?> × <?= (int)$i['quantity'] ?></span>
            <span>₹<?= number_format((float)$i['price'] * (int)$i['quantity'], 2) ?></span>
        </div>
    <?php endforeach; ?>
    <div class="invoice-item"><span>Subtotal</span><span>₹<?= number_format((float)$order['subtotal'], 2) ?></span></div>
    <?php if (!empty($order['discount_code']) && (float)($order['discount_amount'] ?? 0) > 0): ?>
        <div class="invoice-item"><span>Coupon (<?= htmlspecialchars($order['discount_code']) ?>)</span><span>-₹<?= number_format((float)$order['discount_amount'], 2) ?></span></div>
    <?php endif; ?>
    <div class="invoice-item"><span>GST (<?= (float)$order['gst_rate'] ?>%)</span><span>₹<?= number_format((float)$order['gst_amount'], 2) ?></span></div>
    <div class="invoice-item grand-total"><span>Total</span><span>₹<?= number_format((float)$order['total'], 2) ?></span></div>
    <p style="margin-top: 2rem; color: #666;">Thank you for shopping with us.</p>
</body>
</html>
