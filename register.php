<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($fullName === '' || $email === '' || $phone === '' || $address === '' || $password === '') {
        $errors[] = 'All fields are required.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters long.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, phone, address, password_hash) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $fullName,
                $email,
                $phone,
                $address,
                password_hash($password, PASSWORD_DEFAULT),
            ]);

            flash('success', 'Registration completed. You can now log in.');
            redirect('login.php');
        }
    }
}

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Create Account</h1>
    <p class="muted">Register as a patient to search and compare diagnostic labs.</p>

    <?php foreach ($errors as $error): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <input type="text" name="full_name" placeholder="Full name" value="<?= e($_POST['full_name'] ?? '') ?>">
        <input type="email" name="email" placeholder="Email address" value="<?= e($_POST['email'] ?? '') ?>">
        <input type="text" name="phone" placeholder="Phone number" value="<?= e($_POST['phone'] ?? '') ?>">
        <textarea name="address" rows="4" placeholder="Address"><?= e($_POST['address'] ?? '') ?></textarea>
        <input type="password" name="password" placeholder="Password">
        <button type="submit">Register</button>
    </form>
</section>

<?php require __DIR__ . '/footer.php'; ?>
