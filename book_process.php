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

$userId = (int)$_SESSION['user']['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('booking.php');
}

$labId = (int)($_POST['lab_id'] ?? 0);
$preferredDate = trim($_POST['preferred_date'] ?? '');
$timeSlot = trim($_POST['time_slot'] ?? '');
$tests = array_values(array_unique(array_map('intval', (array)($_POST['tests'] ?? []))));
$patientName = trim($_POST['patient_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$address = trim($_POST['address'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$paymentMethod = trim($_POST['payment_method'] ?? 'Cash on Collection');
$transactionReference = trim($_POST['transaction_reference'] ?? '');

$errors = [];
if ($labId <= 0) $errors[] = 'Please select a lab.';
if (!$preferredDate || strtotime($preferredDate) === false) {
    $errors[] = 'Please select a valid date.';
} elseif ($preferredDate < date('Y-m-d')) {
    $errors[] = 'Preferred date cannot be in the past.';
}
if ($timeSlot === '') $errors[] = 'Please select a time slot.';
if (!$tests) $errors[] = 'Please choose at least one test.';
if ($patientName === '' || $phone === '' || $address === '') $errors[] = 'Patient name, phone and address are required.';

$allowedPaymentMethods = ['Cash on Collection', 'Mobile Banking', 'Card'];
if (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
    $errors[] = 'Please choose a valid payment method.';
}
if (($paymentMethod === 'Mobile Banking' || $paymentMethod === 'Card') && $transactionReference === '') {
    $errors[] = 'Transaction reference is required for Mobile Banking or Card.';
}

if (!$errors) {
    $stmt = $pdo->prepare('SELECT lab_id, home_sample_collection FROM labs WHERE lab_id = ?');
    $stmt->execute([$labId]);
    $lab = $stmt->fetch();

    if (!$lab) {
        $errors[] = 'Selected lab was not found.';
    } elseif ((int)$lab['home_sample_collection'] !== 1) {
        $errors[] = 'Selected lab does not offer home sample collection.';
    }
}

$totalAmount = 0.0;
if (!$errors) {
    $placeholders = implode(',', array_fill(0, count($tests), '?'));
    $sql = 'SELECT lt.test_id,
                   lt.price,
                   COALESCE(MAX(CASE
                       WHEN td.is_active = 1
                        AND (td.start_date IS NULL OR td.start_date <= CURDATE())
                        AND (td.end_date IS NULL OR td.end_date >= CURDATE())
                       THEN td.discount_percentage
                       ELSE NULL
                   END), 0) AS active_discount_percentage
            FROM lab_tests lt
            LEFT JOIN test_discounts td ON td.lab_test_id = lt.lab_test_id
            WHERE lt.lab_id = ? AND lt.test_id IN (' . $placeholders . ')
            GROUP BY lt.test_id, lt.price';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$labId], $tests));
    $pricedTests = $stmt->fetchAll();

    if (count($pricedTests) !== count($tests)) {
        $errors[] = 'One or more selected tests are not available for the chosen lab.';
    } else {
        foreach ($pricedTests as $pricedTest) {
            $price = (float)$pricedTest['price'];
            $discountPct = (float)$pricedTest['active_discount_percentage'];
            $discountPct = max(0.0, min(100.0, $discountPct));
            $totalAmount += $price * (1 - ($discountPct / 100));
        }
    }
}

if ($errors) {
    foreach ($errors as $e) flash('error', $e);
    redirect('booking.php');
}

$pdo->beginTransaction();

try {
    // Insert booking
    $stmt = $pdo->prepare('INSERT INTO bookings (user_id, lab_id, patient_name, phone, address, preferred_date, time_slot, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $labId, $patientName, $phone, $address, $preferredDate, $timeSlot, $notes]);
    $bookingId = (int)$pdo->lastInsertId();

    // Insert booking tests
    $stmt = $pdo->prepare('INSERT INTO booking_tests (booking_id, test_id) VALUES (?, ?)');
    foreach ($tests as $testId) {
        $stmt->execute([$bookingId, $testId]);
    }

    // Insert payment transaction
    $paymentStatus = $paymentMethod === 'Cash on Collection' ? 'Pending' : 'Paid';
    $paidAt = $paymentStatus === 'Paid' ? date('Y-m-d H:i:s') : null;
    $stmt = $pdo->prepare('INSERT INTO payments (booking_id, user_id, amount, payment_method, payment_status, transaction_reference, paid_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $bookingId,
        $userId,
        number_format($totalAmount, 2, '.', ''),
        $paymentMethod,
        $paymentStatus,
        $transactionReference !== '' ? $transactionReference : null,
        $paidAt,
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Could not create booking at this time. Please try again.');
    redirect('booking.php');
}

flash('success', 'Booking created successfully. We will contact you to confirm the slot.');
redirect('dashboard.php');
