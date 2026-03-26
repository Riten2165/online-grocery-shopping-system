<?php
require_once 'config.php';

requireLogin();

$cart = getCart();
if (empty($cart)) {
    setFlash('error', 'Your cart is empty.');
    header('Location: cart.php');
    exit;
}

$paymentMethod = trim($_POST['payment_method'] ?? 'COD');
$phone = trim($_POST['phone'] ?? '');
$address1 = trim($_POST['address_line1'] ?? '');
$address2 = trim($_POST['address_line2'] ?? '');
$city = trim($_POST['city'] ?? '');
$state = trim($_POST['state'] ?? '');
$pincode = trim($_POST['pincode'] ?? '');
$couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));


$allowedPayments = ['COD', 'UPI', 'CARD'];
if (!in_array($paymentMethod, $allowedPayments, true)) {
    setFlash('error', 'Invalid payment method.');
    header('Location: checkout.php');
    exit;
}
if ($phone === '' || $address1 === '' || $city === '' || $state === '' || $pincode === '') {
    setFlash('error', 'Please fill phone, address, city, state and pincode.');
    $_SESSION['checkout_form'] = $_POST;
    header('Location: checkout.php');
    exit;
}

$pdo->beginTransaction();
try {
    $subtotal = 0;
    $productIds = array_column($cart, 'id');
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stmt = $pdo->prepare("SELECT id, price FROM products WHERE id IN ($placeholders)");
    $stmt->execute($productIds);
    $prices = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $prices[$row['id']] = $row['price'];
    }

    foreach ($cart as $item) {
        $subtotal += ($prices[$item['id']] ?? 0) * $item['quantity'];
    }

    $discountAmount = 0;
    $discountCodeToStore = null;
    if ($couponCode !== '') {
        if ($couponCode === 'NEW10') {
            $discountAmount = min(round($subtotal * 0.10, 2), 150);
            $discountCodeToStore = $couponCode;
        } elseif ($couponCode === 'SAVE50' && $subtotal >= 499) {
            $discountAmount = 50;
            $discountCodeToStore = $couponCode;
        } elseif ($couponCode === 'BBGROCER20' && $subtotal >= 999) {
            $discountAmount = min(round($subtotal * 0.20, 2), 300);
            $discountCodeToStore = $couponCode;
        } else {
            $pdo->rollBack();
            setFlash('error', 'Invalid or ineligible coupon. Check minimum order and code.');
            $_SESSION['checkout_form'] = $_POST;
            header('Location: checkout.php');
            exit;
        }
    }

    $effectiveSubtotal = max($subtotal - $discountAmount, 0);
    $gstRate = 18;
    $gstAmount = round($effectiveSubtotal * ($gstRate / 100), 2);
    $total = $effectiveSubtotal + $gstAmount;

    $partners = ['Rajesh - BlinkCart Rider', 'Anjali - TurboExpress', 'Irfan - FreshRunner', 'Meera - CityDash', 'Karan - QuickKart'];
    $deliveryName = $partners[array_rand($partners)];
    $etaMinutes = rand(18, 42);

    $stmt = $pdo->prepare("INSERT INTO orders (user_id, subtotal, gst_rate, gst_amount, total, payment_method, phone, address_line1, address_line2, city, state, pincode, discount_code, discount_amount, delivery_name, delivery_eta_minutes, delivery_status, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'assigned', 'confirmed')");
    $stmt->execute([
        $_SESSION['user_id'],
        $subtotal,
        $gstRate,
        $gstAmount,
        $total,
        $paymentMethod,
        $phone,
        $address1,
        $address2,
        $city,
        $state,
        $pincode,
        $discountCodeToStore,
        $discountAmount,
        $deliveryName,
        $etaMinutes
    ]);
    $orderId = $pdo->lastInsertId();

    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    foreach ($cart as $item) {
        $price = $prices[$item['id']] ?? 0;
        $stmt->execute([$orderId, $item['id'], $item['quantity'], $price]);
    }

    $pdo->commit();
    clearCart();
    setFlash('success', 'Order placed successfully!');
    header('Location: order_success.php?order_id=' . $orderId);
    exit;

} catch (PDOException $e) {
    $pdo->rollBack();
    $msg = $e->getMessage();
    if (strpos($msg, 'Unknown column') !== false) {
        setFlash('error', 'Order failed: database is missing columns. Please run setup.php once to update the database, then try again.');
    } else {
        setFlash('error', 'Order failed. ' . htmlspecialchars($msg));
    }
    header('Location: checkout.php');
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash('error', 'Order failed. Please try again.');
    header('Location: checkout.php');
    exit;
}
