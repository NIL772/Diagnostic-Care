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

// Get lab
$stmt = $pdo->prepare('SELECT lab_id FROM labs WHERE user_id = ? LIMIT 1');
$stmt->execute([$userId]);
$lab = $stmt->fetch();

if (!$lab) {
    redirect('login.php');
}

$labId = (int)$lab['lab_id'];
$errors = [];
$viewBookingId = (int)($_GET['view'] ?? 0);

// Handle assigning collector
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_collector'])) {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $collectorId = (int)($_POST['collector_id'] ?? 0);

    if ($bookingId <= 0) {
        $errors[] = 'Invalid booking ID.';
    } else {
        $stmt = $pdo->prepare('UPDATE bookings SET collector_id = ?, status = ? WHERE booking_id = ? AND lab_id = ?');
        $stmt->execute([$collectorId ?: null, $collectorId ? 'Assigned' : 'Pending', $bookingId, $labId]);
        flash('success', $collectorId ? 'Collector assigned to booking.' : 'Collector unassigned.');
        redirect('lab_bookings.php');
    }
}

// Handle updating booking status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'Pending');
    $allowedStatuses = ['Pending', 'Assigned', 'Collected', 'Completed', 'Cancelled'];

    if ($bookingId <= 0) {
        $errors[] = 'Invalid booking ID.';
    } elseif (!in_array($status, $allowedStatuses, true)) {
        $errors[] = 'Invalid booking status.';
    } else {
        $stmt = $pdo->prepare('SELECT status, collector_id FROM bookings WHERE booking_id = ? AND lab_id = ? LIMIT 1');
        $stmt->execute([$bookingId, $labId]);
        $bookingRow = $stmt->fetch();

        if (!$bookingRow) {
            $errors[] = 'Booking not found.';
        } else {
            $currentStatus = (string)$bookingRow['status'];
            $collectorId = (int)($bookingRow['collector_id'] ?? 0);

            if ($status === 'Assigned' && $collectorId <= 0) {
                $errors[] = 'Assign a collector before setting status to Assigned.';
            } elseif ($status === 'Collected' && $collectorId <= 0) {
                $errors[] = 'Assign a collector before setting status to Collected.';
            } elseif ($status === 'Completed' && $currentStatus !== 'Collected') {
                $errors[] = 'Booking must be Collected before it can be marked Completed.';
            } else {
                $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE booking_id = ? AND lab_id = ?');
                $stmt->execute([$status, $bookingId, $labId]);
                flash('success', 'Booking status updated.');
                redirect('lab_bookings.php');
            }
        }
    }
}

// Load detailed booking view when requested
$viewBooking = null;
if ($viewBookingId > 0) {
    $stmt = $pdo->prepare('SELECT b.booking_id, b.patient_name, b.phone, b.address, b.preferred_date, b.time_slot, b.status, b.notes, b.created_at,
                                  sc.full_name AS collector_name, l.lab_name,
                                  GROUP_CONCAT(t.test_name SEPARATOR ", ") AS tests
                           FROM bookings b
                           INNER JOIN labs l ON l.lab_id = b.lab_id
                           LEFT JOIN sample_collectors sc ON sc.collector_id = b.collector_id
                           LEFT JOIN booking_tests bt ON bt.booking_id = b.booking_id
                           LEFT JOIN tests t ON t.test_id = bt.test_id
                           WHERE b.booking_id = ? AND b.lab_id = ?
                           GROUP BY b.booking_id');
    $stmt->execute([$viewBookingId, $labId]);
    $viewBooking = $stmt->fetch();
}

// Get bookings for this lab
$stmt = $pdo->prepare('
    SELECT b.booking_id, b.user_id, b.patient_name, b.phone, b.address, b.preferred_date, b.time_slot, b.status, b.collector_id, b.created_at,
           u.full_name as user_name,
           sc.full_name as collector_name,
           GROUP_CONCAT(t.test_name SEPARATOR ", ") as tests
    FROM bookings b
    INNER JOIN users u ON u.user_id = b.user_id
    LEFT JOIN sample_collectors sc ON sc.collector_id = b.collector_id
    LEFT JOIN booking_tests bt ON bt.booking_id = b.booking_id
    LEFT JOIN tests t ON t.test_id = bt.test_id
    WHERE b.lab_id = ?
    GROUP BY b.booking_id
    ORDER BY b.preferred_date DESC
');
$stmt->execute([$labId]);
$bookings = $stmt->fetchAll();

// Get collectors for assignment
$stmt = $pdo->prepare('SELECT collector_id, full_name FROM sample_collectors WHERE lab_id = ? AND status = "Active" ORDER BY full_name');
$stmt->execute([$labId]);
$collectors = $stmt->fetchAll();

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Bookings Management</h1>
    <p class="muted">View all bookings for your lab and assign sample collectors.</p>

    <?php if ($message = flash('success')): ?>
        <div class="notice success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($message = flash('error')): ?>
        <div class="notice error"><?= e($message) ?></div>
    <?php endif; ?>
    <?php foreach ($errors as $error): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <?php if ($viewBooking): ?>
        <div class="panel" style="margin: 14px 0;">
            <h2>Booking #<?= (int)$viewBooking['booking_id'] ?> Details</h2>
            <p><strong>Patient:</strong> <?= e($viewBooking['patient_name']) ?></p>
            <p><strong>Phone:</strong> <?= e($viewBooking['phone']) ?></p>
            <p><strong>Address:</strong> <?= e($viewBooking['address']) ?></p>
            <p><strong>Tests:</strong> <?= e($viewBooking['tests']) ?></p>
            <p><strong>Date/Time:</strong> <?= e($viewBooking['preferred_date']) ?>, <?= e($viewBooking['time_slot']) ?></p>
            <p><strong>Collector:</strong> <?= e($viewBooking['collector_name'] ?: 'Not assigned') ?></p>
            <p><strong>Status:</strong> <?= e($viewBooking['status']) ?></p>
            <p><strong>Notes:</strong> <?= e($viewBooking['notes'] ?: 'None') ?></p>
        </div>
    <?php endif; ?>

    <?php if (!$bookings): ?>
        <p class="muted">No bookings yet.</p>
    <?php else: ?>
        <table style="width: 100%; overflow-x: auto; display: block;">
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Patient</th>
                    <th>Phone</th>
                    <th>Tests</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Collector</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><?= (int)$booking['booking_id'] ?></td>
                        <td><?= e($booking['patient_name']) ?></td>
                        <td><?= e($booking['phone']) ?></td>
                        <td><?= e($booking['tests']) ?></td>
                        <td><?= e($booking['preferred_date']) ?></td>
                        <td><?= e($booking['time_slot']) ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="assign_collector" value="1">
                                <input type="hidden" name="booking_id" value="<?= (int)$booking['booking_id'] ?>">
                                <select name="collector_id" onchange="this.form.submit();">
                                    <option value="">Select collector</option>
                                    <?php foreach ($collectors as $collector): ?>
                                        <option value="<?= (int)$collector['collector_id'] ?>" <?= $booking['collector_id'] === (int)$collector['collector_id'] ? 'selected' : '' ?>>
                                            <?= e($collector['full_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="update_status" value="1">
                                <input type="hidden" name="booking_id" value="<?= (int)$booking['booking_id'] ?>">
                                <select name="status" onchange="this.form.submit();">
                                    <option value="Pending" <?= $booking['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="Assigned" <?= $booking['status'] === 'Assigned' ? 'selected' : '' ?>>Assigned</option>
                                    <option value="Collected" <?= $booking['status'] === 'Collected' ? 'selected' : '' ?>>Collected</option>
                                    <option value="Completed" <?= $booking['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="Cancelled" <?= $booking['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <a href="lab_bookings.php?view=<?= (int)$booking['booking_id'] ?>">Details</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
