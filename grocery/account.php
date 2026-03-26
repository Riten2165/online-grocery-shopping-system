<?php
require_once 'config.php';

requireLogin();

$passwordMessage = '';
$passwordSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['current_password'], $_POST['new_password'], $_POST['new_password_confirm'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['new_password_confirm'];

    if ($new !== $confirm) {
        $passwordMessage = 'New passwords do not match.';
    } elseif (strlen($new) < 6) {
        $passwordMessage = 'New password must be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !password_verify($current, $row['password'])) {
            $passwordMessage = 'Current password is incorrect.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $_SESSION['user_id']]);
            $passwordMessage = 'Password updated successfully.';
            $passwordSuccess = true;
        }
    }
}

$stmt = $pdo->prepare("SELECT name, email, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$userName = $user['name'] ?? $_SESSION['user_name'];
$userEmail = $user['email'] ?? $_SESSION['user_email'];
$createdAt = $user['created_at'] ?? null;

$stmtOrders = $pdo->prepare("SELECT id, total, status, payment_method, discount_code, delivery_name, delivery_eta_minutes, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmtOrders->execute([$_SESSION['user_id']]);
$orders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);

$showPasswordForm = isset($_GET['change_password']) || !empty($passwordMessage);

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Account - FreshCart</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'nav.php'; ?>

    <section class="hero hero-neo hero-account" style="padding-bottom:2rem">
        <div class="hero-bg hero-bg-account">
            <div class="orb orb-1 orb-account-1"></div>
            <div class="orb orb-2 orb-account-2"></div>
            <div class="gridline gridline-account"></div>
            <div class="account-pulse-ring account-pulse-ring-1"></div>
            <div class="account-pulse-ring account-pulse-ring-2"></div>
        </div>
        <div class="hero-inner" style="grid-template-columns: 1fr;">
            <div class="hero-left hero-left-account" style="text-align:center">
                <div class="hero-badge hero-badge-account">Account • Orders • Invoices</div>
                <h1 class="account-glitch">Hi, <?= htmlspecialchars($userName) ?>.</h1>
                <p><?= htmlspecialchars($userEmail) ?></p>
            </div>
        </div>
    </section>

    <?php if ($flash): ?>
        <div class="auth-msg <?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="max-width: 900px; margin: 0 auto 1rem; padding: 0 2rem;">
            <?= htmlspecialchars($flash['message']) ?>
        </div>
    <?php endif; ?>

    <section class="products-section" style="max-width: 1100px; margin: 0 auto 4rem; padding: 0 2rem;">
        <div style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 1.5rem;">
            <!-- Profile & Security -->
            <div class="quick-add">
                <h2>Profile &amp; Security</h2>
                <p style="color: var(--text-muted); margin-bottom: 1rem;">Your details and password.</p>
                <div style="margin-bottom: 1rem;">
                    <div style="font-weight: 700;"><?= htmlspecialchars($userName) ?></div>
                    <div style="color: var(--text-muted); font-size: 0.9rem;"><?= htmlspecialchars($userEmail) ?></div>
                    <?php if ($createdAt): ?>
                        <div style="margin-top: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">Member since <?= date('d M Y', strtotime($createdAt)) ?></div>
                    <?php endif; ?>
                </div>
                <p style="margin-bottom: 0.5rem;"><a href="account.php?change_password=1#password-form" class="footer-link">Change password</a></p>
                <?php if ($showPasswordForm): ?>
                    <div id="password-form">
                        <form method="post">
                            <div class="form-group">
                                <label>Current password</label>
                                <input type="password" name="current_password" required>
                            </div>
                            <div class="form-group">
                                <label>New password</label>
                                <input type="password" name="new_password" minlength="6" required>
                            </div>
                            <div class="form-group">
                                <label>Confirm new password</label>
                                <input type="password" name="new_password_confirm" minlength="6" required>
                            </div>
                            <button type="submit" class="auth-submit">Update password</button>
                        </form>
                        <?php if ($passwordMessage): ?>
                            <div class="auth-msg <?= $passwordSuccess ? 'success' : 'error' ?>" style="margin-top: 0.75rem;">
                                <?= htmlspecialchars($passwordMessage) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Quick links -->
            <div class="quick-add">
                <h2>Quick actions</h2>
                <p style="color: var(--text-muted); margin-bottom: 1rem;">Shortcuts.</p>
                <p><a href="cart.php" class="btn btn-primary" style="display: inline-block; margin-bottom: 0.5rem;">View cart</a></p>
                <p><a href="products.php" class="btn btn-ghost" style="display: inline-block; margin-bottom: 0.5rem;">Browse products</a></p>
                <p><a href="index.php" class="btn btn-ghost" style="display: inline-block;">Back to home</a></p>
            </div>
        </div>

        <!-- Orders -->
        <div class="quick-add" style="margin-top: 1.5rem;">
            <h2>Your orders</h2>
            <p style="color: var(--text-muted); margin-bottom: 1rem;">View invoices and reorder.</p>
            <?php if (empty($orders)): ?>
                <p style="color: var(--text-muted);">No orders yet. <a href="products.php">Start shopping</a>.</p>
            <?php else: ?>
                <div style="display: grid; gap: 0.75rem;">
                    <?php foreach ($orders as $o): ?>
                        <div style="padding: 1rem; border-radius: 14px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.10); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                            <div>
                                <div style="font-weight: 800;">Order #<?= (int)$o['id'] ?> • ₹<?= number_format((float)$o['total'], 2) ?></div>
                                <div style="color: var(--text-muted); font-size: 0.9rem;">
                                    <?= date('d M Y H:i', strtotime($o['created_at'])) ?> • <?= htmlspecialchars($o['status']) ?> • <?= htmlspecialchars($o['payment_method'] ?? '') ?>
                                    <?php if (!empty($o['discount_code'])): ?> • Coupon: <?= htmlspecialchars($o['discount_code']) ?><?php endif; ?>
                                    <?php if (!empty($o['delivery_eta_minutes'])): ?> • ETA ~<?= (int)$o['delivery_eta_minutes'] ?> min<?php endif; ?>
                                </div>
                            </div>
                            <div style="display: flex; gap: 0.5rem;">
                                <a href="view_invoice.php?order_id=<?= (int)$o['id'] ?>" target="_blank" class="add-to-cart">View / Print invoice</a>
                                <a href="order_success.php?order_id=<?= (int)$o['id'] ?>" class="btn btn-ghost" style="padding: 0.6rem 0.9rem;">Order details</a>
                                <a href="products.php" class="btn btn-ghost" style="padding: 0.6rem 0.9rem;">Shop again</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php include 'footer.php'; ?>
</body>
</html>
