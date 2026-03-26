<?php
require_once 'config.php';

if (!isLoggedIn()) {
    setFlash('error', 'Please login to checkout.');
    header('Location: login.php?return=' . urlencode('checkout.php'));
    exit;
}

$cart = getCart();
if (empty($cart)) {
    setFlash('error', 'Your cart is empty.');
    header('Location: cart.php');
    exit;
}

$GST_RATE = 18;
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += (float)$item['price'] * (int)$item['quantity'];
}
$gstAmount = round($subtotal * ($GST_RATE / 100), 2);
$total = $subtotal + $gstAmount;

$flash = getFlash();

$form = isset($_SESSION['checkout_form']) ? $_SESSION['checkout_form'] : [];
if (isset($_SESSION['checkout_form'])) unset($_SESSION['checkout_form']);

// Pre-fill from previous POST if validation failed
$phone = $form['phone'] ?? $_POST['phone'] ?? '';
$address_line1 = $form['address_line1'] ?? $_POST['address_line1'] ?? '';
$address_line2 = $form['address_line2'] ?? $_POST['address_line2'] ?? '';
$city = $form['city'] ?? $_POST['city'] ?? '';
$state = $form['state'] ?? $_POST['state'] ?? '';
$pincode = $form['pincode'] ?? $_POST['pincode'] ?? '';
$coupon_code = $form['coupon_code'] ?? $_POST['coupon_code'] ?? '';
$payment_method = $form['payment_method'] ?? $_POST['payment_method'] ?? 'COD';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - FreshCart</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section class="products-section" style="max-width: 600px; margin: 6rem auto 4rem; padding: 0 2rem;">
        <h1 style="margin-bottom: 1rem;">Checkout</h1>
        <?php if ($flash): ?>
            <div class="auth-msg <?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom: 1rem;">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="cart-summary" style="margin-bottom: 1.5rem;">
            <div>Subtotal: ₹<?= number_format($subtotal, 2) ?></div>
            <div>GST (<?= $GST_RATE ?>%): ₹<?= number_format($gstAmount, 2) ?></div>
            <div class="total">Total (before coupon): ₹<?= number_format($total, 2) ?></div>
        </div>

        <form method="post" action="place_order.php" class="quick-add" style="padding: 1.5rem;">
            <div class="form-group">
                <label>Apply coupon (optional)</label>
                <input type="text" name="coupon_code" value="<?= htmlspecialchars($coupon_code) ?>" placeholder="e.g. NEW10, SAVE50, BBGROCER20" style="width:100%; padding:0.875rem; border-radius:12px; border:1px solid var(--bg-elevated); background:var(--bg); color:var(--text);">
                <small style="color:var(--text-muted);">NEW10: 10% off (max ₹150) | SAVE50: ₹50 off on orders ≥₹499 | BBGROCER20: 20% off (max ₹300) on orders ≥₹999</small>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="number" name="phone" value="<?= htmlspecialchars($phone) ?>" placeholder="10-digit phone" required>
            </div>
            <div class="form-group">
                <label>Address line 1</label>
                <input type="text" name="address_line1" value="<?= htmlspecialchars($address_line1) ?>" placeholder="House / Street" required>
            </div>
            <div class="form-group">
                <label>Address line 2 (optional)</label>
                <input type="text" name="address_line2" value="<?= htmlspecialchars($address_line2) ?>" placeholder="Apartment / Landmark">
            </div>
            <div class="form-group">
                <label>City</label>
                <input type="text" name="city" value="<?= htmlspecialchars($city) ?>" required>
            </div>
            <div class="form-group">
                <label>State</label>
                <input type="text" name="state" value="<?= htmlspecialchars($state) ?>" required>
            </div>
            <div class="form-group">
                <label>Pincode</label>
                <input type="number" name="pincode" value="<?= htmlspecialchars($pincode) ?>" required>
            </div>
            <div class="form-group payment-method-group">
                <label>Payment method</label>

                <!-- hidden radios drive pure-CSS toggles via sibling selectors -->
                <input type="radio" id="pm_cod" class="payment-input" name="payment_method" value="COD" <?= $payment_method === 'COD' ? 'checked' : '' ?>>
                <input type="radio" id="pm_upi" class="payment-input" name="payment_method" value="UPI" <?= $payment_method === 'UPI' ? 'checked' : '' ?>>
                <input type="radio" id="pm_card" class="payment-input" name="payment_method" value="CARD" <?= $payment_method === 'CARD' ? 'checked' : '' ?>>

                <div class="payment-methods">
                    <label class="payment-option" for="pm_cod">
                        <span class="payment-pill">Cash on Delivery</span>
                    </label>
                    <label class="payment-option" for="pm_upi">
                        <span class="payment-pill">UPI (QR)</span>
                    </label>
                    <label class="payment-option" for="pm_card">
                        <span class="payment-pill">Credit / Debit Card</span>
                    </label>
                </div>

                <div class="payment-extra">
                    <div class="payment-qr">
                    <div class="payment-qr-label">Scan to pay</div>
                    <div class="qr-box">
                        <?php for ($row = 0; $row < 7; $row++): ?>
                            <div class="qr-row">
                                <?php for ($col = 0; $col < 7; $col++): ?>
                                    <?php $on = ($row + $col + $row * $col) % 2 === 0; ?>
                                    <span class="qr-dot <?= $on ? 'qr-dot-on' : 'qr-dot-off' ?>"></span>
                                <?php endfor; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                    <small style="display:block; margin-top:0.35rem; color:var(--text-muted);">Fake QR &mdash; for UI only.</small>
                    </div>

                    <div class="card-details">
                        <div class="form-group">
                            <label>Card number</label>
                           <input type="text" name="card_number" placeholder="XXXX XXXX XXXX XXXX" maxlength="19" inputmode="numeric" pattern="[0-9 ]*" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
                        </div>
                        <div class="form-group" style="display:flex; gap:0.75rem;">
                            <div style="flex:1;">
                                <label>Expiry (MM/YY)</label>
                                <input type="text" id="card_expiry" name="card_expiry" placeholder="MM/YY" maxlength="5">
                            </div>
                            <div style="flex:1;">
                                <label>CVV</label>
                                <input type="password" name="card_cvv" placeholder="***" maxlength="4" inputmode="numeric" pattern="[0-9]{3,4}" oninput="this.value=this.value.replace(/[^0-9]/g,'')" >
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Name on card</label>
                            <input type="text" name="card_name" placeholder="As printed on card">
                        </div>
                        <small style="color:var(--text-muted);">Card fields are for demo UI only and are not processed.</small>
                    </div>
                </div>
            </div>
            <button type="submit" class="checkout-btn" style="width:100%;">Place Order</button>
            <a href="cart.php" class="btn btn-ghost" style="display:block; text-align:center; margin-top:0.75rem;">Back to cart</a>
        </form>
    </section>
    <?php include 'footer.php'; ?>

    <script>
document.getElementById("card_expiry").addEventListener("input", function(e) {
    let value = e.target.value.replace(/\D/g, ""); // numbers only

    if (value.length >= 3) {
        value = value.substring(0,2) + "/" + value.substring(2,4);
    }

    e.target.value = value;
});
</script>


</body>
</html>
