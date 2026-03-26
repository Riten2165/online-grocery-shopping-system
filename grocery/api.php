<?php
require_once 'config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'products':
        $category = $_GET['category'] ?? '';
        $search = $_GET['search'] ?? '';
        
        $sql = "SELECT * FROM products WHERE 1=1";
        $params = [];
        
        if ($category) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        if ($search) {
            $sql .= " AND (name LIKE ? OR description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        
        $sql .= " ORDER BY created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'products' => $products]);
        break;
        
    case 'categories':
        $stmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category");
        $categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo json_encode(['success' => true, 'categories' => $categories]);
        break;
        
    case 'add_product':
        requireAdmin();
        $name = trim($_POST['name'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $category = trim($_POST['category'] ?? 'General');
        $description = trim($_POST['description'] ?? '');
        
        if (empty($name) || $price <= 0) {
            echo json_encode(['success' => false, 'message' => 'Name and valid price required']);
            exit;
        }
        
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $category]);
        
        echo json_encode(['success' => true, 'message' => 'Product added', 'id' => $pdo->lastInsertId()]);
        break;
        
    case 'place_order':
        requireLogin();
        $cart = json_decode($_POST['cart'] ?? '[]', true);
        $paymentMethod = trim($_POST['payment_method'] ?? 'COD');
        $phone = trim($_POST['phone'] ?? '');
        $address1 = trim($_POST['address_line1'] ?? '');
        $address2 = trim($_POST['address_line2'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $pincode = trim($_POST['pincode'] ?? '');
        $couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
        
        if (empty($cart)) {
            echo json_encode(['success' => false, 'message' => 'Cart is empty']);
            exit;
        }

        $allowedPayments = ['COD', 'UPI', 'CARD'];
        if (!in_array($paymentMethod, $allowedPayments, true)) {
            echo json_encode(['success' => false, 'message' => 'Invalid payment method']);
            exit;
        }
        if ($phone === '' || $address1 === '' || $city === '' || $state === '' || $pincode === '') {
            echo json_encode(['success' => false, 'message' => 'Please fill address and phone']);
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
            
            // Basic coupon engine (example codes)
            $discountAmount = 0;
            $discountCodeToStore = null;
            if ($couponCode !== '') {
                if ($couponCode === 'NEW10') {
                    // 10% off up to 150
                    $discountAmount = min(round($subtotal * 0.10, 2), 150);
                    $discountCodeToStore = $couponCode;
                } elseif ($couponCode === 'SAVE50' && $subtotal >= 499) {
                    $discountAmount = 50;
                    $discountCodeToStore = $couponCode;
                } elseif ($couponCode === 'BBGROCER20' && $subtotal >= 999) {
                    $discountAmount = min(round($subtotal * 0.20, 2), 300);
                    $discountCodeToStore = $couponCode;
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid or ineligible coupon']);
                    $pdo->rollBack();
                    exit;
                }
            }

            $effectiveSubtotal = max($subtotal - $discountAmount, 0);
            $gstRate = 18;
            $gstAmount = round($effectiveSubtotal * ($gstRate / 100), 2);
            $total = $effectiveSubtotal + $gstAmount;

            // Fake delivery partner assignment
            $partners = ['Rajesh - BlinkCart Rider', 'Anjali - TurboExpress', 'Irfan - FreshRunner', 'Meera - CityDash', 'Karan - QuickKart'];
            $deliveryName = $partners[array_rand($partners)];
            $etaMinutes = rand(18, 42);
            $deliveryStatus = 'assigned';
            
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, subtotal, gst_rate, gst_amount, total, payment_method, phone, address_line1, address_line2, city, state, pincode, discount_code, discount_amount, delivery_name, delivery_eta_minutes, delivery_status, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')");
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
                $etaMinutes,
                $deliveryStatus
            ]);
            $orderId = $pdo->lastInsertId();
            
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($cart as $item) {
                $price = $prices[$item['id']] ?? 0;
                $stmt->execute([$orderId, $item['id'], $item['quantity'], $price]);
            }
            
            $pdo->commit();
            echo json_encode([
                'success' => true,
                'message' => 'Order placed',
                'order_id' => $orderId,
                'invoice' => [
                    'subtotal' => $subtotal,
                    'gst_rate' => $gstRate,
                    'gst_amount' => $gstAmount,
                    'total' => $total,
                    'payment_method' => $paymentMethod,
                    'discount_code' => $discountCodeToStore,
                    'discount_amount' => $discountAmount,
                    'delivery_name' => $deliveryName,
                    'delivery_eta_minutes' => $etaMinutes
                ]
            ]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Order failed']);
        }
        break;
        
    case 'order_details':
        requireLogin();
        $orderId = intval($_GET['order_id'] ?? 0);
        
        $stmt = $pdo->prepare("SELECT o.*, oi.product_id, oi.quantity, oi.price, p.name as product_name 
            FROM orders o 
            JOIN order_items oi ON o.id = oi.order_id 
            JOIN products p ON oi.product_id = p.id 
            WHERE o.id = ? AND o.user_id = ?");
        $stmt->execute([$orderId, $_SESSION['user_id']]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($items)) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        
        $order = [
            'id' => $items[0]['id'],
            'subtotal' => $items[0]['subtotal'],
            'gst_rate' => $items[0]['gst_rate'],
            'gst_amount' => $items[0]['gst_amount'],
            'total' => $items[0]['total'],
            'payment_method' => $items[0]['payment_method'] ?? null,
            'phone' => $items[0]['phone'] ?? null,
            'address_line1' => $items[0]['address_line1'] ?? null,
            'address_line2' => $items[0]['address_line2'] ?? null,
            'city' => $items[0]['city'] ?? null,
            'state' => $items[0]['state'] ?? null,
            'pincode' => $items[0]['pincode'] ?? null,
            'discount_code' => $items[0]['discount_code'] ?? null,
            'discount_amount' => $items[0]['discount_amount'] ?? 0,
            'delivery_name' => $items[0]['delivery_name'] ?? null,
            'delivery_eta_minutes' => $items[0]['delivery_eta_minutes'] ?? null,
            'delivery_status' => $items[0]['delivery_status'] ?? null,
            'created_at' => $items[0]['created_at'],
            'items' => array_map(function($i) {
                return [
                    'product_name' => $i['product_name'],
                    'quantity' => $i['quantity'],
                    'price' => $i['price'],
                    'subtotal' => $i['quantity'] * $i['price']
                ];
            }, $items)
        ];
        
        echo json_encode(['success' => true, 'order' => $order]);
        break;

    case 'my_orders':
        requireLogin();
        $stmt = $pdo->prepare("SELECT id, total, status, payment_method, discount_code, discount_amount, delivery_name, delivery_eta_minutes, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
        $stmt->execute([$_SESSION['user_id']]);
        echo json_encode(['success' => true, 'orders' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
