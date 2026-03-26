<?php
require_once 'config.php';

if (isLoggedIn()) {
    $go = isset($_GET['return']) && $_GET['return'] !== '' ? $_GET['return'] : (isAdmin() ? 'admin.php' : 'index.php');
    header('Location: ' . $go);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password required.';
    } else {
        $stmt = $pdo->prepare("SELECT id, email, password, name, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $redirect = isset($_POST['return']) && $_POST['return'] !== '' ? $_POST['return'] : (isAdmin() ? 'admin.php' : 'index.php');
            header('Location: ' . $redirect);
            exit;
        }
        $error = 'Invalid email or password.';
    }
}

$return = isset($_GET['return']) ? $_GET['return'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FreshCart</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section class="hero" style="padding-top: 10rem;">
        <div class="auth-box" style="margin: 0 auto;">
            <h2>Login</h2>
            <?php if ($error): ?>
                <div class="auth-msg error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="post" action="login.php">
                <?php if ($return): ?>
                    <input type="hidden" name="return" value="<?= htmlspecialchars($return) ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="auth-submit">Login</button>
            </form>
            <p style="text-align:center; margin-top:1rem; color:var(--text-muted)">
                Don't have an account? <a href="register.php<?= $return ? '?return=' . urlencode($return) : '' ?>" style="color:var(--primary)">Register</a>
            </p>
        </div>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
