<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$tests = $pdo->query('SELECT test_id, test_name FROM tests ORDER BY test_name')->fetchAll();
$areas = $pdo->query('SELECT DISTINCT service_area FROM labs ORDER BY service_area')->fetchAll();

$selectedTestId = (int)($_GET['test_id'] ?? 0);
$selectedArea = trim($_GET['service_area'] ?? '');
$collectionFilter = trim($_GET['home_sample_collection'] ?? '');

$sql = 'SELECT lt.lab_id, l.lab_name, l.rating,
           lr.avg_rating,
           COALESCE(lr.review_count, 0) AS review_count,
           l.home_sample_collection, l.service_area, lt.price, lt.availability_status, t.test_name
        FROM lab_tests lt
        INNER JOIN labs l ON l.lab_id = lt.lab_id
        INNER JOIN tests t ON t.test_id = lt.test_id
    LEFT JOIN (
        SELECT lab_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
        FROM lab_reviews
        GROUP BY lab_id
    ) lr ON lr.lab_id = l.lab_id
        WHERE 1=1';
$params = [];

if ($selectedTestId > 0) {
    $sql .= ' AND t.test_id = ?';
    $params[] = $selectedTestId;
}

if ($selectedArea !== '') {
    $sql .= ' AND l.service_area = ?';
    $params[] = $selectedArea;
}

if ($collectionFilter === 'yes') {
    $sql .= ' AND l.home_sample_collection = 1';
} elseif ($collectionFilter === 'no') {
    $sql .= ' AND l.home_sample_collection = 0';
}

$sql .= ' ORDER BY lt.price ASC, l.rating DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Search & Compare Diagnostic Labs</h1>
    <p class="muted">Filter labs by test, service area, and home sample collection, then compare price and rating.</p>

    <form method="get" class="grid">
        <div>
            <label>Test</label>
            <select name="test_id">
                <option value="0">All tests</option>
                <?php foreach ($tests as $test): ?>
                    <option value="<?= (int)$test['test_id'] ?>" <?= $selectedTestId === (int)$test['test_id'] ? 'selected' : '' ?>><?= e($test['test_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Service Area</label>
            <select name="service_area">
                <option value="">All areas</option>
                <?php foreach ($areas as $area): ?>
                    <option value="<?= e($area['service_area']) ?>" <?= $selectedArea === $area['service_area'] ? 'selected' : '' ?>><?= e($area['service_area']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Home Sample Collection</label>
            <select name="home_sample_collection">
                <option value="" <?= $collectionFilter === '' ? 'selected' : '' ?>>Any</option>
                <option value="yes" <?= $collectionFilter === 'yes' ? 'selected' : '' ?>>Yes</option>
                <option value="no" <?= $collectionFilter === 'no' ? 'selected' : '' ?>>No</option>
            </select>
        </div>
        <div>
            <label>&nbsp;</label>
            <button type="submit">Search</button>
        </div>
    </form>
</section>

<section class="panel" style="margin-top: 20px;">
    <h2>Results</h2>
    <?php if (!$results): ?>
        <p class="muted">No labs found for the selected filters.</p>
    <?php else: ?>
        <form method="get" action="compare.php">
            <input type="hidden" name="test_id" value="<?= (int)$selectedTestId ?>">
            <div class="card-list">
                <?php foreach ($results as $row): ?>
                    <div class="card">
                        <label style="display:block; margin-bottom: 10px;">
                            <input type="checkbox" name="labs[]" value="<?= (int)$row['lab_id'] ?>" style="width:auto; margin-right:8px;">
                            Select for comparison
                        </label>
                        <div class="badge"><?= e($row['test_name']) ?></div>
                        <h3><?= e($row['lab_name']) ?></h3>
                        <p><strong>Price:</strong> ৳<?= number_format((float)$row['price'], 2) ?></p>
                        <p><strong>Average Rating:</strong> <?= (int)$row['review_count'] > 0 ? number_format((float)$row['avg_rating'], 1) . '/5' : 'No reviews yet' ?></p>
                        <p><strong>Reviews:</strong> <?= (int)$row['review_count'] ?></p>
                        <p><strong>Home Sample:</strong> <?= (int)$row['home_sample_collection'] === 1 ? 'Available' : 'Not available' ?></p>
                        <p><strong>Service Area:</strong> <?= e($row['service_area']) ?></p>
                        <p><strong>Status:</strong> <?= e($row['availability_status']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="actions" style="margin-top: 16px;">
                <button type="submit">Compare Selected Labs</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
