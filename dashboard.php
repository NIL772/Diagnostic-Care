<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    redirect('login.php');
}

$errors = [];
$userId = (int)$_SESSION['user']['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $feedback = trim($_POST['feedback'] ?? '');

    if ($bookingId <= 0 || $rating < 1 || $rating > 5) {
        $errors[] = 'Please provide a valid booking and rating (1-5).';
    } else {
        $stmt = $pdo->prepare('SELECT booking_id, lab_id, status FROM bookings WHERE booking_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$bookingId, $userId]);
        $bookingForReview = $stmt->fetch();

        if (!$bookingForReview) {
            $errors[] = 'Booking not found for review.';
        } elseif ($bookingForReview['status'] !== 'Completed') {
            $errors[] = 'Only completed bookings can be reviewed.';
        } else {
            $stmt = $pdo->prepare('SELECT review_id FROM lab_reviews WHERE booking_id = ? LIMIT 1');
            $stmt->execute([$bookingId]);
            if ($stmt->fetch()) {
                $errors[] = 'Review already submitted for this booking.';
            } else {
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare('INSERT INTO lab_reviews (booking_id, user_id, lab_id, rating, feedback) VALUES (?, ?, ?, ?, ?)');
                    $stmt->execute([$bookingId, $userId, (int)$bookingForReview['lab_id'], $rating, $feedback !== '' ? $feedback : null]);

                    $stmt = $pdo->prepare('UPDATE labs l
                                           SET l.rating = (
                                               SELECT COALESCE(ROUND(AVG(r.rating), 1), 0)
                                               FROM lab_reviews r
                                               WHERE r.lab_id = l.lab_id
                                           )
                                           WHERE l.lab_id = ?');
                    $stmt->execute([(int)$bookingForReview['lab_id']]);

                    $pdo->commit();
                    flash('success', 'Thank you. Your rating has been submitted.');
                    redirect('dashboard.php');
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $errors[] = 'Could not submit review right now. Please try again.';
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['submit_review'])) {
        // Review submission handled above.
    } else {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($fullName === '' || $phone === '' || $address === '') {
        $errors[] = 'Name, phone, and address are required.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, phone = ?, address = ? WHERE user_id = ?');
        $stmt->execute([$fullName, $phone, $address, $userId]);

        $_SESSION['user']['full_name'] = $fullName;
        $_SESSION['user']['phone'] = $phone;
        $_SESSION['user']['address'] = $address;

        flash('success', 'Profile updated successfully.');
        redirect('dashboard.php');
    }
    }
}

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Dashboard</h1>
    <?php if ($message = flash('success')): ?>
        <div class="notice success"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="grid">
        <div>
            <h2>Your Profile</h2>
            <p><strong>Name:</strong> <?= e($_SESSION['user']['full_name']) ?></p>
            <p><strong>Email:</strong> <?= e($_SESSION['user']['email']) ?></p>
            <p><strong>Phone:</strong> <?= e($_SESSION['user']['phone']) ?></p>
            <p><strong>Address:</strong> <?= e($_SESSION['user']['address']) ?></p>
        </div>
        <div>
            <h2>Update Information</h2>
            <?php foreach ($errors as $error): ?>
                <div class="notice error"><?= e($error) ?></div>
            <?php endforeach; ?>
            <form method="post">
                <input type="text" name="full_name" value="<?= e($_SESSION['user']['full_name']) ?>">
                <input type="text" name="phone" value="<?= e($_SESSION['user']['phone']) ?>">
                <textarea name="address" rows="4"><?= e($_SESSION['user']['address']) ?></textarea>
                <button type="submit">Save Changes</button>
            </form>
        </div>
    </div>
</section>

<section class="panel">
    <h2>Your Bookings</h2>
    <?php
    $stmt = $pdo->prepare('SELECT b.booking_id, b.preferred_date, b.time_slot, b.status, b.created_at, l.lab_name, sc.full_name AS collector_name,
                                  p.amount, p.payment_method, p.payment_status,
                                  lr.review_id,
                                  GROUP_CONCAT(t.test_name SEPARATOR ", ") AS tests
                           FROM bookings b
                           INNER JOIN labs l ON l.lab_id = b.lab_id
                           LEFT JOIN sample_collectors sc ON sc.collector_id = b.collector_id
                           LEFT JOIN payments p ON p.booking_id = b.booking_id
                           LEFT JOIN lab_reviews lr ON lr.booking_id = b.booking_id
                           LEFT JOIN booking_tests bt ON bt.booking_id = b.booking_id
                           LEFT JOIN tests t ON t.test_id = bt.test_id
                           WHERE b.user_id = ?
                           GROUP BY b.booking_id
                           ORDER BY b.created_at DESC');
    $stmt->execute([$userId]);
    $bookings = $stmt->fetchAll();
    ?>

    <?php if (!$bookings): ?>
        <p class="muted">You have no bookings yet. Use Book Home Sample to create one.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Lab</th>
                    <th>Tests</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Collector</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Review</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><?= e($b['lab_name']) ?></td>
                        <td><?= e($b['tests']) ?></td>
                        <td><?= e($b['preferred_date']) ?></td>
                        <td><?= e($b['time_slot']) ?></td>
                        <td><?= e($b['collector_name'] ?: 'Not assigned yet') ?></td>
                        <td>
                            <?= e($b['payment_method'] ?? 'N/A') ?><br>
                            ৳<?= number_format((float)($b['amount'] ?? 0), 2) ?> (<?= e($b['payment_status'] ?? 'N/A') ?>)
                        </td>
                        <td><?= e($b['status']) ?></td>
                        <td>
                            <?php if ($b['status'] === 'Completed' && !$b['review_id']): ?>
                                <form method="post" style="min-width:220px; display:grid; gap:6px;">
                                    <input type="hidden" name="submit_review" value="1">
                                    <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
                                    <select name="rating" required>
                                        <option value="">Rate lab</option>
                                        <option value="5">5 Stars</option>
                                        <option value="4">4 Stars</option>
                                        <option value="3">3 Stars</option>
                                        <option value="2">2 Stars</option>
                                        <option value="1">1 Star</option>
                                    </select>
                                    <textarea name="feedback" rows="2" placeholder="Share feedback (optional)"></textarea>
                                    <button type="submit">Submit Review</button>
                                </form>
                            <?php elseif ($b['review_id']): ?>
                                <span class="badge">Reviewed</span>
                            <?php else: ?>
                                <span class="muted">Available after completion</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
