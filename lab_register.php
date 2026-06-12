<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['lab_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $serviceArea = trim($_POST['service_area'] ?? '');
    $homeSample = (int)($_POST['home_sample_collection'] ?? 0);
    $password = (string)($_POST['password'] ?? '');

    if ($fullName === '' || $email === '' || $phone === '' || $address === '' || $serviceArea === '' || $password === '') {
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
            // Create user with lab role
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, phone, address, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $fullName,
                $email,
                $phone,
                $address,
                password_hash($password, PASSWORD_DEFAULT),
                'lab',
            ]);
            
            $userId = (int)$pdo->lastInsertId();

            // Create lab profile linked to the user
            $stmt = $pdo->prepare('INSERT INTO labs (user_id, lab_name, contact_phone, email, address, service_area, home_sample_collection) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $userId,
                $fullName,
                $phone,
                $email,
                $address,
                $serviceArea,
                $homeSample,
            ]);

            flash('success', 'Lab registration completed. You can now log in.');
            redirect('login.php');
        }
    }
}

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Register Lab</h1>
    <p class="muted">Register your diagnostic lab on the platform to manage tests, pricing, and sample collection.</p>

    <?php foreach ($errors as $error): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <input type="text" name="lab_name" placeholder="Lab name" value="<?= e($_POST['lab_name'] ?? '') ?>" required>
        <input type="email" name="email" placeholder="Email address" value="<?= e($_POST['email'] ?? '') ?>" required>
        <input type="text" name="phone" placeholder="Contact phone number" value="<?= e($_POST['phone'] ?? '') ?>" required>
        <textarea name="address" rows="3" placeholder="Lab address"><?= e($_POST['address'] ?? '') ?></textarea>
        <input type="text" name="service_area" placeholder="Service area (e.g., Dhaka North)" value="<?= e($_POST['service_area'] ?? '') ?>" required>
        
        <div style="margin: 12px 0;">
            <label>
                <input type="checkbox" name="home_sample_collection" value="1">
                Offer home sample collection
            </label>
        </div>

        <input type="password" name="password" placeholder="Password (min 6 characters)" required>
        <button type="submit">Register Lab</button>
    </form>
</section>

<?php require __DIR__ . '/footer.php'; ?>
