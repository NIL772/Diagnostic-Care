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
$editLabTestId = (int)($_GET['edit'] ?? 0);
$prefillDiscountLabTestId = (int)($_GET['discount'] ?? 0);

// Load test data for editing if requested
$editTest = null;
if ($editLabTestId > 0) {
    $stmt = $pdo->prepare('SELECT lab_test_id, test_id, price, availability_status FROM lab_tests WHERE lab_test_id = ? AND lab_id = ?');
    $stmt->execute([$editLabTestId, $labId]);
    $editTest = $stmt->fetch();
    if (!$editTest) {
        $editLabTestId = 0;
    }
}

// Handle adding test
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_test'])) {
    $testId = (int)($_POST['test_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $availability = trim($_POST['availability_status'] ?? 'Available');

    if ($testId <= 0 || $price <= 0) {
        $errors[] = 'Please select a test and enter a valid price.';
    } else {
        $stmt = $pdo->prepare('SELECT lab_test_id FROM lab_tests WHERE lab_id = ? AND test_id = ?');
        $stmt->execute([$labId, $testId]);
        
        if ($stmt->fetch()) {
            $errors[] = 'This test is already added to your lab.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO lab_tests (lab_id, test_id, price, availability_status) VALUES (?, ?, ?, ?)');
            $stmt->execute([$labId, $testId, $price, $availability]);
            flash('success', 'Test added successfully.');
            redirect('lab_tests_management.php');
        }
    }
}

// Handle updating test
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_test'])) {
    $labTestId = (int)($_POST['lab_test_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $availability = trim($_POST['availability_status'] ?? 'Available');

    if ($labTestId <= 0 || $price <= 0) {
        $errors[] = 'Invalid test or price.';
    } else {
        $stmt = $pdo->prepare('UPDATE lab_tests SET price = ?, availability_status = ? WHERE lab_test_id = ? AND lab_id = ?');
        $stmt->execute([$price, $availability, $labTestId, $labId]);
        flash('success', 'Test updated successfully.');
        redirect('lab_tests_management.php');
    }
}

// Handle adding discount
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_discount'])) {
    $labTestId = (int)($_POST['lab_test_id'] ?? 0);
    $discountPercentage = (float)($_POST['discount_percentage'] ?? 0);
    $startDate = trim($_POST['start_date'] ?? '');
    $endDate = trim($_POST['end_date'] ?? '');

    if ($labTestId <= 0 || $discountPercentage <= 0 || $discountPercentage > 100) {
        $errors[] = 'Please enter a valid test and discount percentage (1-100).';
    } else {
        // Keep only one active discount per test.
        $stmt = $pdo->prepare('UPDATE test_discounts SET is_active = 0 WHERE lab_test_id = ?');
        $stmt->execute([$labTestId]);

        $stmt = $pdo->prepare('INSERT INTO test_discounts (lab_test_id, discount_percentage, start_date, end_date, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$labTestId, $discountPercentage, $startDate ?: null, $endDate ?: null]);
        flash('success', 'Discount added successfully.');
        redirect('lab_tests_management.php');
    }
}

// Handle clearing active discount
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_discount'])) {
    $labTestId = (int)($_POST['lab_test_id'] ?? 0);

    if ($labTestId <= 0) {
        $errors[] = 'Invalid test for discount removal.';
    } else {
        $stmt = $pdo->prepare('UPDATE test_discounts td
                               INNER JOIN lab_tests lt ON lt.lab_test_id = td.lab_test_id
                               SET td.is_active = 0
                               WHERE td.lab_test_id = ? AND lt.lab_id = ?');
        $stmt->execute([$labTestId, $labId]);
        flash('success', 'Active discount cleared for this test.');
        redirect('lab_tests_management.php');
    }
}

// Handle removing test from lab
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_test'])) {
    $labTestId = (int)($_POST['lab_test_id'] ?? 0);

    if ($labTestId <= 0) {
        $errors[] = 'Invalid test selection.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM lab_tests WHERE lab_test_id = ? AND lab_id = ?');
        $stmt->execute([$labTestId, $labId]);
        flash('success', 'Test removed from your lab.');
        redirect('lab_tests_management.php');
    }
}

// Get all tests
$allTests = $pdo->query('SELECT test_id, test_name FROM tests ORDER BY test_name')->fetchAll();

// Get lab tests with discounts
$stmt = $pdo->prepare('
    SELECT lt.lab_test_id, lt.test_id, t.test_name, lt.price, lt.availability_status, 
        MAX(td.discount_id) AS active_discount_id,
        MAX(td.discount_percentage) AS active_discount_percentage
    FROM lab_tests lt
    INNER JOIN tests t ON t.test_id = lt.test_id
    LEFT JOIN test_discounts td ON td.lab_test_id = lt.lab_test_id AND td.is_active = 1
    WHERE lt.lab_id = ?
    GROUP BY lt.lab_test_id
    ORDER BY t.test_name
');
$stmt->execute([$labId]);
$labTests = $stmt->fetchAll();

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Test & Pricing Management</h1>
    <p class="muted">Add tests to your lab, set prices, and manage discounts.</p>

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
            <h2>Add New Test</h2>
            <form method="post">
                <input type="hidden" name="add_test" value="1">
                <label>Select Test</label>
                <select name="test_id" required>
                    <option value="">Choose a test</option>
                    <?php foreach ($allTests as $test): ?>
                        <option value="<?= (int)$test['test_id'] ?>"><?= e($test['test_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <label>Price (৳)</label>
                <input type="number" name="price" placeholder="Price" step="0.01" min="0" required>
                <label>Status</label>
                <select name="availability_status">
                    <option value="Available">Available</option>
                    <option value="Limited">Limited</option>
                    <option value="Unavailable">Unavailable</option>
                </select>
                <button type="submit">Add Test</button>
            </form>
        </div>

        <div>
            <h2>Your Tests</h2>
            <?php if (!$labTests): ?>
                <p class="muted">No tests added yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Test Name</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Discount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($labTests as $row): ?>
                            <tr>
                                <td><?= e($row['test_name']) ?></td>
                                <td>৳<?= number_format((float)$row['price'], 2) ?></td>
                                <td><?= e($row['availability_status']) ?></td>
                                <td><?= $row['active_discount_percentage'] !== null ? e((string)$row['active_discount_percentage']) . '%' : 'None' ?></td>
                                <td>
                                    <a href="lab_tests_management.php?edit=<?= (int)$row['lab_test_id'] ?>#edit-test-form">Edit</a> |
                                    <a href="lab_tests_management.php?discount=<?= (int)$row['lab_test_id'] ?>#discount-form">Discount</a>
                                    <?php if ($row['active_discount_id'] !== null): ?>
                                        |
                                        <form method="post" style="display:inline;">
                                            <input type="hidden" name="clear_discount" value="1">
                                            <input type="hidden" name="lab_test_id" value="<?= (int)$row['lab_test_id'] ?>">
                                            <button type="submit" style="padding:2px 6px;">Clear Discount</button>
                                        </form>
                                    <?php endif; ?>
                                    |
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="remove_test" value="1">
                                        <input type="hidden" name="lab_test_id" value="<?= (int)$row['lab_test_id'] ?>">
                                        <button type="submit" style="padding:2px 6px;" onclick="return confirm('Remove this test from your lab?');">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div style="margin-top: 40px;" id="edit-test-form">
        <h2>Edit Test & Pricing</h2>
        <p class="muted">Update the price and availability of an existing test.</p>
        <?php if ($editTest): ?>
            <?php
            $selectedEditTestId = (int)$editTest['test_id'];
            ?>
            <form method="post" class="grid">
                <input type="hidden" name="update_test" value="1">
                <input type="hidden" name="lab_test_id" value="<?= (int)$editTest['lab_test_id'] ?>">
                <div>
                    <label>Test</label>
                    <input type="text" value="<?= e((string)array_values(array_filter($allTests, fn($t) => (int)$t['test_id'] === $selectedEditTestId))[0]['test_name'] ?? '') ?>" disabled>
                </div>
                <div>
                    <label>Price (৳)</label>
                    <input type="number" name="price" step="0.01" min="0" value="<?= e((string)$editTest['price']) ?>" required>
                </div>
                <div>
                    <label>Status</label>
                    <select name="availability_status">
                        <option value="Available" <?= $editTest['availability_status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                        <option value="Limited" <?= $editTest['availability_status'] === 'Limited' ? 'selected' : '' ?>>Limited</option>
                        <option value="Unavailable" <?= $editTest['availability_status'] === 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
                    </select>
                </div>
                <div>
                    <label>&nbsp;</label>
                    <button type="submit">Save Changes</button>
                </div>
            </form>
        <?php else: ?>
            <p class="muted">Choose <strong>Edit</strong> from the test list above to load a test here.</p>
        <?php endif; ?>
    </div>

    <div style="margin-top: 40px;">
        <h2 id="discount-form">Add Discount</h2>
        <p class="muted">Apply time-limited discounts to tests.</p>
        <form method="post" class="grid">
            <input type="hidden" name="add_discount" value="1">
            <div>
                <label>Select Test</label>
                <select name="lab_test_id" required>
                    <option value="">Choose a test</option>
                    <?php foreach ($labTests as $test): ?>
                        <option value="<?= (int)$test['lab_test_id'] ?>" <?= $prefillDiscountLabTestId === (int)$test['lab_test_id'] ? 'selected' : '' ?>><?= e($test['test_name']) ?> - ৳<?= number_format((float)$test['price'], 2) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Discount (%)</label>
                <input type="number" name="discount_percentage" placeholder="Discount percentage" step="0.01" min="1" max="100" required>
            </div>
            <div>
                <label>Start Date (optional)</label>
                <input type="date" name="start_date">
            </div>
            <div>
                <label>End Date (optional)</label>
                <input type="date" name="end_date">
            </div>
            <div>
                <label>&nbsp;</label>
                <button type="submit">Add Discount</button>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
