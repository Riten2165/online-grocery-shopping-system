<?php
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$qty = isset($_GET['qty']) ? max(1, (int)$_GET['qty']) : 1;
$ref = isset($_GET['ref']) ? $_GET['ref'] : 'index.php';

if ($id < 1) {
    setFlash('error', 'Invalid product.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    setFlash('error', 'Product not found.');
    header('Location: index.php');
    exit;
}

addToCart($product['id'], $product['name'], $product['price'], $qty);
setFlash('success', $product['name'] . ' added to cart.');

$base = (strpos($ref, 'products') !== false) ? 'products.php' : 'index.php';
$query = parse_url($ref, PHP_URL_QUERY);
header('Location: ' . $base . ($query ? '?' . $query : ''));
exit;
