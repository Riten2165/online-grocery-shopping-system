<?php
require_once 'config.php';

$ref = 'cart.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $qty = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

    if ($id >= 1) {
        if ($action === 'remove') {
            removeFromCart($id);
            setFlash('success', 'Item removed from cart.');
        } elseif ($action === 'update' && $qty >= 0) {
            updateCartQty($id, $qty);
            setFlash('success', 'Cart updated.');
        }
    }
}

header('Location: ' . $ref);
exit;
