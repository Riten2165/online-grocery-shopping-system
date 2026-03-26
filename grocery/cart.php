<?php
require_once 'config.php';

$cart = getCart();
$GST_RATE = 18;
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += (float)$item['price'] * (int)$item['quantity'];
}
$gstAmount = round($subtotal * ($GST_RATE / 100), 2);
$total = $subtotal + $gstAmount;

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - FreshCart</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section class="products-section" style="max-width: 800px; margin: 6rem auto 4rem; padding: 0 2rem;">
        <h1 style="margin-bottom: 1rem;">Your Cart</h1>
        <?php if ($flash): ?>
            <div class="auth-msg <?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom: 1rem;">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart)): ?>
            <p style="color: var(--text-muted); margin-bottom: 1.5rem;">Your cart is empty.</p>
            <a href="products.php" class="btn btn-primary">Browse products</a>
        <?php else: ?>
            <div class="cart-items-list">
                <?php foreach ($cart as $item): ?>
                    <div class="cart-item-row">
                        <div class="cart-item-info">
                            <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
                            <div class="cart-item-price">₹<?= number_format((float)$item['price'], 2) ?> × <?= (int)$item['quantity'] ?></div>
                        </div>
                        <div class="cart-item-actions">
                            <form method="post" action="update_cart.php" class="cart-update-form">
                                <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                <input type="hidden" name="action" value="update">
                                <label class="cart-qty-label">
                                    <span class="cart-qty-label-text">Qty</span>
                                    <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="1" max="99" class="cart-qty-input">
                                </label>
                                <button type="submit" class="qty-btn">Update</button>
                            </form>
                            <form method="post" action="update_cart.php" class="cart-remove-form">
                                <input type="hidden" name="product_id" value="<?= (int)$item['id'] ?>">
                                <input type="hidden" name="action" value="remove">
                                <button type="submit" class="remove-item" title="Remove">✕</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="cart-summary">
                <div>Subtotal: <span>₹<?= number_format($subtotal, 2) ?></span></div>
                <div>GST (<?= $GST_RATE ?>%): <span>₹<?= number_format($gstAmount, 2) ?></span></div>
                <div class="total">Total: <span>₹<?= number_format($total, 2) ?></span></div>
            </div>
            <a href="checkout.php" class="checkout-btn" style="display: inline-block; text-align: center; text-decoration: none; margin-top: 1rem;">Proceed to Checkout</a>
        <?php endif; ?>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
