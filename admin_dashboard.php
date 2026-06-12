<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('login.php');
}

// Summary metrics
$totalBookings = (int)$pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$completedBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Completed'")->fetchColumn();
$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'Paid'")->fetchColumn();
$pendingRevenue = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'Pending'")->fetchColumn();

// Booking status breakdown
$bookingStatusRows = $pdo->query('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status ORDER BY total DESC')->fetchAll();

// Most popular tests
$popularTests = $pdo->query("SELECT t.test_name, COUNT(*) AS total_booked
                             FROM booking_tests bt
                             INNER JOIN tests t ON t.test_id = bt.test_id
                             INNER JOIN bookings b ON b.booking_id = bt.booking_id
                             GROUP BY bt.test_id, t.test_name
                             ORDER BY total_booked DESC, t.test_name ASC
                             LIMIT 10")->fetchAll();

// Top-rated labs from reviews
$topRatedLabs = $pdo->query("SELECT l.lab_name,
                                    ROUND(AVG(r.rating), 1) AS avg_rating,
                                    COUNT(r.review_id) AS total_reviews
                             FROM labs l
                             LEFT JOIN lab_reviews r ON r.lab_id = l.lab_id
                             GROUP BY l.lab_id, l.lab_name, l.rating
                             ORDER BY COALESCE(AVG(r.rating), 0) DESC, total_reviews DESC, l.lab_name ASC
                             LIMIT 10")->fetchAll();

// Payment method report
$paymentMethodRows = $pdo->query("SELECT payment_method,
                                         COUNT(*) AS total_transactions,
                                         COALESCE(SUM(amount), 0) AS total_amount
                                  FROM payments
                                  GROUP BY payment_method
                                  ORDER BY total_amount DESC")->fetchAll();

// Recent transactions
$recentPayments = $pdo->query("SELECT p.payment_id, p.amount, p.payment_method, p.payment_status, p.created_at,
                                      b.booking_id, u.full_name AS patient_name
                               FROM payments p
                               INNER JOIN bookings b ON b.booking_id = p.booking_id
                               INNER JOIN users u ON u.user_id = p.user_id
                               ORDER BY p.created_at DESC
                               LIMIT 15")->fetchAll();

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Admin Dashboard & Reporting</h1>
    <p class="muted">Monitor platform activity, revenue, most popular tests, and top-rated labs.</p>

    <div class="grid" style="margin-top: 16px;">
        <div class="panel">
            <h3>Total Bookings</h3>
            <p style="font-size: 1.8rem; margin: 0;"><?= number_format($totalBookings) ?></p>
        </div>
        <div class="panel">
            <h3>Completed Bookings</h3>
            <p style="font-size: 1.8rem; margin: 0;"><?= number_format($completedBookings) ?></p>
        </div>
        <div class="panel">
            <h3>Total Revenue (Paid)</h3>
            <p style="font-size: 1.8rem; margin: 0;">৳<?= number_format($totalRevenue, 2) ?></p>
        </div>
        <div class="panel">
            <h3>Pending Collection</h3>
            <p style="font-size: 1.8rem; margin: 0;">৳<?= number_format($pendingRevenue, 2) ?></p>
        </div>
    </div>
</section>

<section class="grid" style="margin-top: 20px;">
    <div class="panel">
        <h2>Booking Status Report</h2>
        <?php if (!$bookingStatusRows): ?>
            <p class="muted">No booking status data available.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookingStatusRows as $row): ?>
                        <tr>
                            <td><?= e($row['status']) ?></td>
                            <td><?= (int)$row['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Payment Method Report</h2>
        <?php if (!$paymentMethodRows): ?>
            <p class="muted">No payment records yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Method</th>
                        <th>Transactions</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($paymentMethodRows as $row): ?>
                        <tr>
                            <td><?= e($row['payment_method']) ?></td>
                            <td><?= (int)$row['total_transactions'] ?></td>
                            <td>৳<?= number_format((float)$row['total_amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<section class="grid" style="margin-top: 20px;">
    <div class="panel">
        <h2>Most Popular Tests</h2>
        <?php if (!$popularTests): ?>
            <p class="muted">No test bookings available.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Test</th>
                        <th>Booked Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($popularTests as $test): ?>
                        <tr>
                            <td><?= e($test['test_name']) ?></td>
                            <td><?= (int)$test['total_booked'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2>Top-Rated Labs</h2>
        <?php if (!$topRatedLabs): ?>
            <p class="muted">No labs available.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Lab</th>
                        <th>Average Rating</th>
                        <th>Reviews</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topRatedLabs as $lab): ?>
                        <tr>
                            <td><?= e($lab['lab_name']) ?></td>
                            <td>
                                <?php if ((int)$lab['total_reviews'] > 0): ?>
                                    <?= number_format((float)$lab['avg_rating'], 1) ?>/5
                                <?php else: ?>
                                    No reviews yet
                                <?php endif; ?>
                            </td>
                            <td><?= (int)$lab['total_reviews'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<section class="panel" style="margin-top: 20px;">
    <h2>Recent Transactions</h2>
    <?php if (!$recentPayments): ?>
        <p class="muted">No recent transactions available.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Booking</th>
                    <th>Patient</th>
                    <th>Method</th>
                    <th>Status</th>
                    <th>Amount</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentPayments as $payment): ?>
                    <tr>
                        <td><?= (int)$payment['payment_id'] ?></td>
                        <td>#<?= (int)$payment['booking_id'] ?></td>
                        <td><?= e($payment['patient_name']) ?></td>
                        <td><?= e($payment['payment_method']) ?></td>
                        <td><?= e($payment['payment_status']) ?></td>
                        <td>৳<?= number_format((float)$payment['amount'], 2) ?></td>
                        <td><?= e($payment['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
