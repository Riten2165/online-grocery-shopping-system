<?php
require_once 'config.php';

$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Handle add-to-cart without redirect by posting back to the same page
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $id = (int)$_POST['product_id'];
    $qty = isset($_POST['qty']) ? max(1, (int)$_POST['qty']) : 1;

    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($product) {
            addToCart($product['id'], $product['name'], $product['price'], $qty);
            setFlash('success', $product['name'] . ' added to cart.');
        } else {
            setFlash('error', 'Product not found.');
        }
    } else {
        setFlash('error', 'Invalid product.');
    }
}

$products = appGetProducts($category, $search);
$categories = appGetCategories();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FreshCart - Grocery Online Shopping</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'nav.php'; ?>

    <section class="hero hero-neo" id="hero">
        <div class="hero-bg">
            <div class="orb orb-1"></div>
            <div class="orb orb-2"></div>
            <div class="orb orb-3"></div>
            <div class="gridline"></div>
        </div>
        <div class="hero-inner">
            <div class="hero-left">
                <div class="hero-badge">New • 60 min delivery • Fresh guarantee</div>
                <h1>Shop groceries like it’s the future.</h1>
                <p>Add to cart, checkout with address and coupon, get GST invoice and delivery tracking.</p>
                <div class="hero-cta">
                    <a class="btn btn-primary" href="#categories">Explore categories</a>
                    <a class="btn btn-ghost" href="products.php">Search all products</a>
                </div>
                <div class="hero-stats">
                    <div class="stat"><div class="stat-num">10K+</div><div class="stat-label">happy shoppers</div></div>
                    <div class="stat"><div class="stat-num"><?= count($products) ?>+</div><div class="stat-label">products</div></div>
                    <div class="stat"><div class="stat-num">18%</div><div class="stat-label">GST invoice</div></div>
                </div>
            </div>
        </div>
    </section>

    <section class="category-section" id="categories">
        <div class="section-head">
            <h2>Browse by category</h2>
            <p>Select a category to filter products.</p>
        </div>
        <div class="category-strip">
            <a href="index.php" class="cat-chip <?= $category === '' ? 'active' : '' ?>">✨ All</a>
            <?php foreach ($categories as $c): ?>
                <a href="index.php?category=<?= urlencode($c) ?>" class="cat-chip <?= $category === $c ? 'active' : '' ?>"><?= htmlspecialchars($c) ?></a>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="search-section">
        <form method="get" action="index.php" style="display:flex; gap:0.5rem; flex-wrap:wrap; width:100%; max-width: 800px; margin: 0 auto;">
            <?php if ($category !== ''): ?>
                <input type="hidden" name="category" value="<?= htmlspecialchars($category) ?>">
            <?php endif; ?>
            <input type="text" name="search" class="search-box" placeholder="Search products..." value="<?= htmlspecialchars($search) ?>">
            <select name="category" class="category-filter" style="min-width:180px;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= htmlspecialchars($c) ?>" <?= $category === $c ? 'selected' : '' ?>><?= htmlspecialchars($c) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="cart-btn">Search</button>
        </form>
    </div>

    <?php if ($flash): ?>
        <div class="auth-msg <?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="max-width: 800px; margin: 0 auto 1rem; padding: 0 2rem;">
            <?= htmlspecialchars($flash['message']) ?>
        </div>
    <?php endif; ?>

    <section class="products-section" id="products">
        <div class="products-grid">
            <?php foreach ($products as $p): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?= htmlspecialchars(productImageSrc($p['image_url'] ?? '')) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
                    </div>
                    <div class="product-info">
                        <span class="product-category"><?= htmlspecialchars($p['category']) ?></span>
                        <h3 class="product-name"><?= htmlspecialchars($p['name']) ?></h3>
                        <p class="product-desc"><?= htmlspecialchars($p['description'] ?? '') ?></p>
                        <div class="product-footer">
                            <span class="product-price">₹<?= number_format((float)$p['price'], 2) ?></span>
                            <form method="post" action="index.php" style="margin:0;">
                                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit" class="add-to-cart">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if (empty($products)): ?>
            <p style="color: var(--text-muted); text-align: center; padding: 2rem;">No products found.</p>
        <?php endif; ?>
    </section>

    <?php include 'footer.php'; ?>
</body>
</html>
