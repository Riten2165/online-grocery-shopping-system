<?php
require_once 'config.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'], $_POST['price'])) {
    $name = trim($_POST['name'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category = trim($_POST['category'] ?? 'General');
    $description = trim($_POST['description'] ?? '');

    if ($name !== '' && $price > 0) {
        $stmt = $pdo->prepare("INSERT INTO products (name, description, price, category) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $category]);
        setFlash('success', 'Product added.');
    } else {
        setFlash('error', 'Name and valid price required.');
    }
    header('Location: admin.php');
    exit;
}

$stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmtCat = $pdo->query("SELECT DISTINCT category FROM products ORDER BY category");
$categories = $stmtCat->fetchAll(PDO::FETCH_COLUMN);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - FreshCart</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="admin-page">
        <div class="quick-add">
            <h2>Quick Add Product</h2>
            <?php if ($flash): ?>
                <div class="auth-msg <?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom: 1rem;"><?= htmlspecialchars($flash['message']) ?></div>
            <?php endif; ?>
            <form method="post" class="quick-add-form">
                <div class="form-group">
                    <input type="text" name="name" placeholder="Product name" required>
                </div>
                <div class="form-group">
                    <input type="number" name="price" placeholder="Price (₹)" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <input type="text" name="category" list="catlist" placeholder="Category" value="General">
                    <datalist id="catlist">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <button type="submit" class="add-product-btn">Add</button>
                <div class="form-group" style="grid-column: 1 / -1;">
                    <input type="text" name="description" placeholder="Description (optional)" style="width:100%; padding:0.875rem; border-radius:12px; border:1px solid var(--bg-elevated); background:var(--bg); color:var(--text);">
                </div>
            </form>
        </div>
        <div class="products-section">
            <h2 style="margin-bottom: 1rem;">All products</h2>
            <div class="products-grid">
                <?php foreach ($products as $p): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <img src="<?= htmlspecialchars(productImageSrc($p['image_url'] ?? '')) ?>" alt="<?= htmlspecialchars($p['name'] ?? '') ?>" loading="lazy">
                        </div>
                        <div class="product-info">
                            <span class="product-category"><?= htmlspecialchars($p['category']) ?></span>
                            <h3 class="product-name"><?= htmlspecialchars($p['name']) ?></h3>
                            <p class="product-desc"><?= htmlspecialchars($p['description'] ?? '-') ?></p>
                            <div class="product-footer">
                                <span class="product-price">₹<?= number_format((float)$p['price'], 2) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php include 'footer.php'; ?>
</body>
</html>
