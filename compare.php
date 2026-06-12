<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$labIds = array_values(array_filter(array_map('intval', $_GET['labs'] ?? [])));
$selectedTestId = (int)($_GET['test_id'] ?? 0);

$testName = 'All Tests';
if ($selectedTestId > 0) {
    $stmt = $pdo->prepare('SELECT test_name FROM tests WHERE test_id = ?');
    $stmt->execute([$selectedTestId]);
    $testName = $stmt->fetchColumn() ?: $testName;
}

$labs = [];
if ($labIds) {
    if ($selectedTestId > 0) {
        // Compare specific test across labs
        $placeholders = implode(',', array_fill(0, count($labIds), '?'));
        $sql = 'SELECT l.lab_id, l.lab_name, l.rating,
                   lr.avg_rating,
                       COALESCE(lr.review_count, 0) AS review_count,
                       l.home_sample_collection, l.service_area, l.contact_phone, l.address,
                       t.test_name, lt.price, lt.availability_status
                FROM lab_tests lt
                INNER JOIN labs l ON l.lab_id = lt.lab_id
                INNER JOIN tests t ON t.test_id = lt.test_id
                LEFT JOIN (
                    SELECT lab_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                    FROM lab_reviews
                    GROUP BY lab_id
                ) lr ON lr.lab_id = l.lab_id
                WHERE lt.test_id = ? AND l.lab_id IN (' . $placeholders . ')
                ORDER BY lt.price ASC, l.rating DESC';
        $params = array_merge([$selectedTestId], $labIds);
    } else {
        // Show all tests for selected labs when no specific test chosen
        $placeholders = implode(',', array_fill(0, count($labIds), '?'));
        $sql = 'SELECT l.lab_id, l.lab_name, l.rating,
                   lr.avg_rating,
                       COALESCE(lr.review_count, 0) AS review_count,
                       l.home_sample_collection, l.service_area, l.contact_phone, l.address,
                       t.test_name, lt.price, lt.availability_status
                FROM lab_tests lt
                INNER JOIN labs l ON l.lab_id = lt.lab_id
                INNER JOIN tests t ON t.test_id = lt.test_id
                LEFT JOIN (
                    SELECT lab_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                    FROM lab_reviews
                    GROUP BY lab_id
                ) lr ON lr.lab_id = l.lab_id
                WHERE l.lab_id IN (' . $placeholders . ')
                ORDER BY lt.price ASC, l.rating DESC';
        $params = $labIds;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $labs = $stmt->fetchAll();
}

require __DIR__ . '/header.php';
?>

<section class="panel">
    <h1>Comparison View</h1>
    <p class="muted">Comparing labs for: <?= e($testName) ?></p>

    <?php if (!$labs && !$labIds): ?>
        <p class="muted">Choose one or more labs from the search page to compare.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Lab</th>
                    <th>Price</th>
                    <th>Rating</th>
                    <th>Home Sample</th>
                    <th>Service Area</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($labs as $lab): ?>
                    <tr>
                        <td>
                            <strong><?= e($lab['lab_name']) ?></strong><br>
                            <?= e($lab['address']) ?><br>
                            <?= e($lab['contact_phone']) ?>
                        </td>
                        <td>৳<?= number_format((float)$lab['price'], 2) ?></td>
                        <td>
                            <?php if ((int)$lab['review_count'] > 0): ?>
                                <?= number_format((float)$lab['avg_rating'], 1) ?>/5<br><small><?= (int)$lab['review_count'] ?> reviews</small>
                            <?php else: ?>
                                No reviews yet
                            <?php endif; ?>
                        </td>
                        <td><?= (int)$lab['home_sample_collection'] === 1 ? 'Yes' : 'No' ?></td>
                        <td><?= e($lab['service_area']) ?></td>
                        <td><?= e($lab['availability_status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/footer.php'; ?>
