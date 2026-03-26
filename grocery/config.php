<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'grocery_shop');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Database connection failed. Run database.sql first.");
}

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

// ---------- Session cart (no JavaScript) ----------
function getCart() {
    return isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

function getCartCount() {
    $cart = getCart();
    $n = 0;
    foreach ($cart as $item) $n += (int)($item['quantity'] ?? 0);
    return $n;
}

function addToCart($productId, $name, $price, $quantity = 1) {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    $id = (int)$productId;
    foreach ($_SESSION['cart'] as $i => $item) {
        if ((int)$item['id'] === $id) {
            $_SESSION['cart'][$i]['quantity'] = (int)($_SESSION['cart'][$i]['quantity'] ?? 0) + (int)$quantity;
            return;
        }
    }
    $_SESSION['cart'][] = ['id' => $id, 'name' => $name, 'price' => (float)$price, 'quantity' => (int)$quantity];
}

function removeFromCart($productId) {
    if (!isset($_SESSION['cart'])) return;
    $id = (int)$productId;
    $_SESSION['cart'] = array_values(array_filter($_SESSION['cart'], function ($item) use ($id) {
        return (int)$item['id'] !== $id;
    }));
}

function updateCartQty($productId, $quantity) {
    if (!isset($_SESSION['cart'])) return;
    $id = (int)$productId;
    $qty = (int)$quantity;
    foreach ($_SESSION['cart'] as $i => $item) {
        if ((int)$item['id'] === $id) {
            if ($qty <= 0) {
                removeFromCart($id);
            } else {
                $_SESSION['cart'][$i]['quantity'] = $qty;
            }
            return;
        }
    }
}

function clearCart() {
    $_SESSION['cart'] = [];
}

// ---------- Flash messages ----------
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- App logic (replaces app.js: products & categories) ----------
function appGetProducts($category = '', $search = '') {
    global $pdo;
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];
    if ($category !== '') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }
    if ($search !== '') {
        $sql .= " AND (name LIKE ? OR description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $sql .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function appGetCategories() {
    global $pdo;
    $stmt = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ---------- Product image: local src or optional URLs ----------
// Set to true in config to allow old product image URLs (e.g. Pexels). See docs/PRODUCT_IMAGES.md
if (!defined('ALLOW_PRODUCT_IMAGE_URLS')) define('ALLOW_PRODUCT_IMAGE_URLS', false);

function productImageSrc($imageUrl) {
    if (empty($imageUrl)) return 'assets/placeholder.svg';
    $u = trim($imageUrl);
    $isUrl = (strpos($u, 'http://') === 0 || strpos($u, 'https://') === 0);
    if ($isUrl && ALLOW_PRODUCT_IMAGE_URLS) return $u;
    if ($isUrl || strpos($u, 'file://') === 0) return 'assets/placeholder.svg';
    return $u;
}
