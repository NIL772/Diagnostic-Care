<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $errors[] = 'Invalid email or password.';
    } else {
        $_SESSION['user'] = [
            'user_id' => $user['user_id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'address' => $user['address'],
            'role' => $user['role'],
        ];

        flash('success', 'Welcome back, ' . $user['full_name'] . '.');
        
        // Redirect based on role
        if ($user['role'] === 'lab') {
            redirect('lab_dashboard.php');
        } elseif ($user['role'] === 'admin') {
            redirect('admin_dashboard.php');
        } else {
            redirect('dashboard.php');
        }
    }
}

require __DIR__ . '/header.php';
?>

<div class="login-wrapper">
    <section class="login-card panel">
        <div class="login-top">
            <div class="login-logo">DC</div>
            <div>
                <h1>Welcome Back</h1>
                <p class="muted">Sign in to access your account.</p>
            </div>
        </div>

        <?php if ($message = flash('success')): ?>
            <div class="notice success"><?= e($message) ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="notice error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form method="post">
            <input type="email" name="email" placeholder="Email address" value="<?= e($_POST['email'] ?? '') ?>">
            <input type="password" name="password" placeholder="Password">
            <div class="login-row">
                <label><input type="checkbox" name="remember"> Remember me</label>
                <a href="register.php" class="muted">Create account</a>
            </div>
            <button type="submit" class="btn">Login</button>
            <div class="login-footer muted">Forgot password? <a href="#">Reset</a></div>
        </form>
    </section>
</div>

<?php require __DIR__ . '/footer.php'; ?>
