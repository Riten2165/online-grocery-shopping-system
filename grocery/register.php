<?php
require_once 'config.php';

if (isLoggedIn()) {
    $go = isset($_GET['return']) && $_GET['return'] !== '' ? $_GET['return'] : 'index.php';
    header('Location: ' . $go);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = 'All fields required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");
            $stmt->execute([$name, $email, $hash]);
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['role'] = 'user';
            $redirect = isset($_POST['return']) && $_POST['return'] !== '' ? $_POST['return'] : 'index.php';
            header('Location: ' . $redirect);
            exit;
        }
    }
}

$return = isset($_GET['return']) ? $_GET['return'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - FreshCart</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <section class="hero" style="padding-top: 10rem;">
        <div class="auth-box" style="margin: 0 auto;">
            <h2>Create Account</h2>
            <?php if ($error): ?>
                <div class="auth-msg error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="post" action="register.php">
                <?php if ($return): ?>
                    <input type="hidden" name="return" value="<?= htmlspecialchars($return) ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" required placeholder="Your name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" required placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required minlength="6" placeholder="Min 6 characters">
                </div>
                <button type="submit" class="auth-submit">Register</button>
            </form>
            <p style="text-align:center; margin-top:1rem; color:var(--text-muted)">
                Already have an account? <a href="login.php<?= $return ? '?return=' . urlencode($return) : '' ?>" style="color:var(--primary)">Login</a>
            </p>
        </div>
    </section>
    <?php include 'footer.php'; ?>
</body>
</html>
