<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'lab') {
    redirect('login.php');
}

$userId = (int)$_SESSION['user']['user_id'];

// Get lab information
$stmt = $pdo->prepare('SELECT l.*, lr.avg_rating,
                              COALESCE(lr.review_count, 0) AS review_count
                       FROM labs l
                       LEFT JOIN (
                           SELECT lab_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                           FROM lab_reviews
                           GROUP BY lab_id
                       ) lr ON lr.lab_id = l.lab_id
                       WHERE l.user_id = ? LIMIT 1');
$stmt->execute([$userId]);
$lab = $stmt->fetch();

if (!$lab) {
    flash('error', 'Lab profile not found.');
    redirect('dashboard.php');
}

$labId = (int)$lab['lab_id'];
$errors = [];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $labName = trim($_POST['lab_name'] ?? '');
    $contactPhone = trim($_POST['contact_phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $serviceArea = trim($_POST['service_area'] ?? '');
    $homeSample = (int)($_POST['home_sample_collection'] ?? 0);

    if ($labName === '' || $contactPhone === '' || $email === '' || $address === '' || $serviceArea === '') {
        $errors[] = 'All fields are required.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE labs SET lab_name = ?, contact_phone = ?, email = ?, address = ?, service_area = ?, home_sample_collection = ? WHERE lab_id = ?');
        $stmt->execute([$labName, $contactPhone, $email, $address, $serviceArea, $homeSample, $labId]);

        $_SESSION['user']['full_name'] = $labName;
        flash('success', 'Lab profile updated successfully.');
        redirect('lab_dashboard.php');
    }
}

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Lab Dashboard</h1>
    <p class="muted">Manage your lab profile, tests, pricing, and sample collectors.</p>

    <?php if ($message = flash('error')): ?>
        <div class="notice error"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($message = flash('success')): ?>
        <div class="notice success"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="grid" style="margin-top: 20px;">
        <div>
            <h2>Lab Profile</h2>
            <?php foreach ($errors as $error): ?>
                <div class="notice error"><?= e($error) ?></div>
            <?php endforeach; ?>
            
            <form method="post">
                <input type="hidden" name="update_profile" value="1">
                <input type="text" name="lab_name" placeholder="Lab name" value="<?= e($lab['lab_name']) ?>" required>
                <input type="email" name="email" placeholder="Email" value="<?= e($lab['email']) ?>" required>
                <input type="text" name="contact_phone" placeholder="Contact phone" value="<?= e($lab['contact_phone']) ?>" required>
                <textarea name="address" rows="3" placeholder="Address"><?= e($lab['address']) ?></textarea>
                <input type="text" name="service_area" placeholder="Service area" value="<?= e($lab['service_area']) ?>" required>
                
                <div style="margin: 12px 0;">
                    <label>
                        <input type="checkbox" name="home_sample_collection" value="1" <?= (int)$lab['home_sample_collection'] === 1 ? 'checked' : '' ?>>
                        Offer home sample collection
                    </label>
                </div>
                
                <button type="submit">Save Changes</button>
            </form>
        </div>

        <div>
            <h2>Quick Stats</h2>
            <p><strong>Lab ID:</strong> <?= (int)$lab['lab_id'] ?></p>
            <p><strong>Average Rating:</strong> <?= (int)$lab['review_count'] > 0 ? number_format((float)$lab['avg_rating'], 1) . '/5' : 'No reviews yet' ?></p>
            <p><strong>Reviews:</strong> <?= (int)$lab['review_count'] ?></p>
            <p><strong>Created:</strong> <?= e($lab['created_at']) ?></p>
            
            <h3 style="margin-top: 20px;">Management Links</h3>
            <ul style="list-style: none; padding: 0;">
                <li><a href="lab_tests_management.php">Manage Tests & Pricing</a></li>
                <li><a href="sample_collectors_management.php">Manage Sample Collectors</a></li>
                <li><a href="lab_bookings.php">View Bookings</a></li>
            </ul>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
