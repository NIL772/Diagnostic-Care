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

$labs = $pdo->query('SELECT lab_id, lab_name FROM labs WHERE home_sample_collection = 1 ORDER BY lab_name')->fetchAll();
$tests = $pdo->query('SELECT test_id, test_name FROM tests ORDER BY test_name')->fetchAll();

$user = $_SESSION['user'];

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Book Home Sample Collection</h1>
    <p class="muted">Select a lab, choose tests, pick a date and time slot for home collection.</p>

    <?php if ($message = flash('error')): ?>
        <div class="notice error"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($message = flash('success')): ?>
        <div class="notice success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if (!$labs): ?>
        <div class="notice error">No labs currently offer home sample collection.</div>
    <?php endif; ?>

    <form method="post" action="book_process.php">
        <div class="grid">
            <div>
                <label>Choose Lab</label>
                <select name="lab_id" required <?= !$labs ? 'disabled' : '' ?>>
                    <option value="">Select a lab</option>
                    <?php foreach ($labs as $lab): ?>
                        <option value="<?= (int)$lab['lab_id'] ?>"><?= e($lab['lab_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Preferred Date</label>
                <input type="date" name="preferred_date" required min="<?= date('Y-m-d') ?>">
            </div>
            <div>
                <label>Time Slot</label>
                <select name="time_slot" required>
                    <option value="09:00-11:00">09:00 - 11:00</option>
                    <option value="11:00-13:00">11:00 - 13:00</option>
                    <option value="14:00-16:00">14:00 - 16:00</option>
                    <option value="16:00-18:00">16:00 - 18:00</option>
                </select>
            </div>
        </div>

        <h3>Choose Tests</h3>
        <div class="card-list">
            <?php foreach ($tests as $test): ?>
                <div class="card">
                    <label>
                        <input type="checkbox" name="tests[]" value="<?= (int)$test['test_id'] ?>">
                        <?= e($test['test_name']) ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </div>

        <h3>Patient Details</h3>
        <div class="grid">
            <div>
                <label>Name</label>
                <input type="text" name="patient_name" value="<?= e($user['full_name']) ?>" required>
            </div>
            <div>
                <label>Phone</label>
                <input type="text" name="phone" value="<?= e($user['phone']) ?>" required>
            </div>
            <div style="grid-column: 1 / -1;">
                <label>Address</label>
                <textarea name="address" rows="3" required><?= e($user['address']) ?></textarea>
            </div>
        </div>

        <div style="margin-top:12px;">
            <label>Notes (optional)</label>
            <textarea name="notes" rows="3"></textarea>
        </div>

        <h3>Payment Method</h3>
        <div class="grid">
            <div>
                <label>Choose Payment Method</label>
                <select name="payment_method" required>
                    <option value="Cash on Collection">Cash on Collection</option>
                    <option value="Mobile Banking">Mobile Banking</option>
                    <option value="Card">Card</option>
                </select>
            </div>
            <div>
                <label>Transaction Reference (for Mobile Banking/Card)</label>
                <input type="text" name="transaction_reference" placeholder="Optional reference number">
            </div>
        </div>

        <div style="margin-top:14px;">
            <button type="submit" <?= !$labs ? 'disabled' : '' ?>>Book Home Sample</button>
        </div>
    </form>
</section>

<?php require __DIR__ . '/footer.php';
