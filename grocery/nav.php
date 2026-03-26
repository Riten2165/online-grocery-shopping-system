<?php
$cartCount = function_exists('getCartCount') ? getCartCount() : 0;
?>
<nav class="navbar" id="navbar">
    <div class="nav-content">
        <a href="index.php" class="logo">FreshCart</a>
        <input type="checkbox" id="nav-toggle" class="nav-toggle-input" aria-label="Toggle menu">
        <label for="nav-toggle" class="nav-toggle-label" aria-hidden="true">
            <span></span><span></span><span></span>
        </label>
        <div class="nav-links">
            <a href="index.php">Home</a>
            <a href="products.php">Products</a>
            <?php if (isLoggedIn()): ?>
                <?php if (isAdmin()): ?>
                    <a href="admin.php">Admin</a>
                <?php endif; ?>
                <div class="user-menu">
                    <span class="user-avatar" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.35rem 0.7rem;">
                        <span class="avatar-initial"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></span>
                        <span class="avatar-caret">▼</span>
                    </span>
                    <div class="user-dropdown">
                        <div class="user-summary">
                            <div class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
                            <div class="user-email"><?= htmlspecialchars($_SESSION['user_email']) ?></div>
                        </div>
                        <a href="account.php">Profile &amp; Settings</a>
                        <a href="logout.php">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="cart-btn">Login</a>
                <a href="register.php" class="cart-btn" style="background: var(--bg-elevated);">Register</a>
            <?php endif; ?>
            <a href="cart.php" class="cart-btn">🛒 Cart <?php if ($cartCount > 0): ?><span class="cart-count"><?= $cartCount ?></span><?php endif; ?></a>
        </div>
    </div>
</nav>
