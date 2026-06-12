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

// Handle adding collector
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_collector'])) {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($fullName === '' || $phone === '') {
        $errors[] = 'Name and phone are required.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO sample_collectors (lab_id, full_name, phone, email, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$labId, $fullName, $phone, $email ?: null, 'Active']);
        flash('success', 'Sample collector added successfully.');
        redirect('sample_collectors_management.php');
    }
}

// Handle updating collector status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $collectorId = (int)($_POST['collector_id'] ?? 0);
    $status = trim($_POST['status'] ?? 'Active');

    if ($collectorId <= 0) {
        $errors[] = 'Invalid collector ID.';
    } else {
        $stmt = $pdo->prepare('UPDATE sample_collectors SET status = ? WHERE collector_id = ? AND lab_id = ?');
        $stmt->execute([$status, $collectorId, $labId]);
        flash('success', 'Collector status updated.');
        redirect('sample_collectors_management.php');
    }
}

// Handle deleting collector
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_collector'])) {
    $collectorId = (int)($_POST['collector_id'] ?? 0);

    if ($collectorId <= 0) {
        $errors[] = 'Invalid collector ID.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM sample_collectors WHERE collector_id = ? AND lab_id = ?');
        $stmt->execute([$collectorId, $labId]);
        flash('success', 'Sample collector deleted.');
        redirect('sample_collectors_management.php');
    }
}

// Get collectors
$stmt = $pdo->prepare('SELECT * FROM sample_collectors WHERE lab_id = ? ORDER BY created_at DESC');
$stmt->execute([$labId]);
$collectors = $stmt->fetchAll();

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Sample Collectors Management</h1>
    <p class="muted">Add and manage sample collectors who will be assigned to home collection bookings.</p>

    <?php if ($message = flash('success')): ?>
        <div class="notice success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($message = flash('error')): ?>
        <div class="notice error"><?= e($message) ?></div>
    <?php endif; ?>
    <?php foreach ($errors as $error): ?>
        <div class="notice error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <div class="grid" style="margin-top: 20px;">
        <div>
            <h2>Add New Collector</h2>
            <form method="post">
                <input type="hidden" name="add_collector" value="1">
                <input type="text" name="full_name" placeholder="Full name" required>
                <input type="text" name="phone" placeholder="Phone number" required>
                <input type="email" name="email" placeholder="Email (optional)">
                <button type="submit">Add Collector</button>
            </form>
        </div>

        <div>
            <h2>Your Collectors</h2>
            <?php if (!$collectors): ?>
                <p class="muted">No sample collectors added yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($collectors as $collector): ?>
                            <tr>
                                <td><?= e($collector['full_name']) ?></td>
                                <td><?= e($collector['phone']) ?></td>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="update_status" value="1">
                                        <input type="hidden" name="collector_id" value="<?= (int)$collector['collector_id'] ?>">
                                        <select name="status" onchange="this.form.submit();">
                                            <option value="Active" <?= $collector['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                                            <option value="Inactive" <?= $collector['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                                            <option value="On Leave" <?= $collector['status'] === 'On Leave' ? 'selected' : '' ?>>On Leave</option>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="delete_collector" value="1">
                                        <input type="hidden" name="collector_id" value="<?= (int)$collector['collector_id'] ?>">
                                        <button type="submit" onclick="return confirm('Are you sure?');">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
