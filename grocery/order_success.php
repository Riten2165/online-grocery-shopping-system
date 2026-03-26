<?php
require_once 'config.php';

requireLogin();

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($orderId < 1) {
    setFlash('error', 'Invalid order.');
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
    setFlash('error', 'Order not found.');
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
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?= $orderId ?> - FreshCart</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section class="products-section" style="max-width: 600px; margin: 6rem auto 4rem; padding: 0 2rem;">
        <?php if ($flash): ?>
            <div class="auth-msg <?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom: 1rem;">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <h1 style="margin-bottom: 0.5rem;">Order confirmed</h1>
        <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Order #<?= $orderId ?></p>

        <div class="quick-add" style="margin-bottom: 1rem;">
            <h3 style="margin-bottom: 0.5rem;">Delivery</h3>
            <p style="color: var(--text-muted);"><?= htmlspecialchars($addressLine ?: '-') ?></p>
            <p style="color: var(--text-muted); font-size: 0.9rem;">Phone: <?= htmlspecialchars($order['phone'] ?? '-') ?> • Payment: <strong><?= htmlspecialchars($order['payment_method'] ?? '-') ?></strong></p>
            <?php if (!empty($order['delivery_name'])): ?>
                <p style="margin-top: 0.5rem;">Delivery partner: <strong><?= htmlspecialchars($order['delivery_name']) ?></strong> • ETA: ~<?= (int)$order['delivery_eta_minutes'] ?> min</p>
            <?php endif; ?>
        </div>

        <div class="quick-add" style="margin-bottom: 1rem;">
            <h3 style="margin-bottom: 0.75rem;">Items</h3>
            <?php foreach ($items as $i): ?>
                <div class="invoice-item" style="display:flex; justify-content:space-between; padding:0.4rem 0;">
                    <span><?= htmlspecialchars($i['product_name']) ?> × <?= (int)$i['quantity'] ?></span>
                    <span>₹<?= number_format((float)$i['price'] * (int)$i['quantity'], 2) ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="cart-summary">
            <div>Subtotal: <span>₹<?= number_format((float)$order['subtotal'], 2) ?></span></div>
            <?php if (!empty($order['discount_code']) && (float)($order['discount_amount'] ?? 0) > 0): ?>
                <div>Coupon (<?= htmlspecialchars($order['discount_code']) ?>): <span>-₹<?= number_format((float)$order['discount_amount'], 2) ?></span></div>
            <?php endif; ?>
            <div>GST (<?= (float)$order['gst_rate'] ?>%): <span>₹<?= number_format((float)$order['gst_amount'], 2) ?></span></div>
            <div class="total">Total: <span>₹<?= number_format((float)$order['total'], 2) ?></span></div>
        </div>

        <p style="margin-top: 1.5rem;">
            <a href="view_invoice.php?order_id=<?= $orderId ?>" target="_blank" class="btn btn-ghost">Print invoice</a>
            <a href="account.php" class="btn btn-primary" style="margin-left: 0.5rem;">My account</a>
            <a href="products.php" class="btn btn-ghost" style="margin-left: 0.5rem;">Continue shopping</a>
        </p>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
