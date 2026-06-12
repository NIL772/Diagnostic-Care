<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/functions.php';

$currentUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DIAGONISTIC CARE</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
<header class="nav">
    <div class="container nav-inner">
        <div class="brand">DIAGONISTIC CARE</div>
        <nav class="nav-links">
            <a href="index.php">Home</a>
            <a href="search.php">Search Labs</a>
            <?php if ($currentUser): ?>
                <?php if ($currentUser['role'] === 'lab'): ?>
                    <a href="lab_dashboard.php">Lab Dashboard</a>
                    <a href="lab_bookings.php">My Bookings</a>
                    <a href="lab_tests_management.php">Manage Tests</a>
                    <a href="sample_collectors_management.php">Collectors</a>
                    <a href="logout.php">Logout</a>
                <?php elseif ($currentUser['role'] === 'admin'): ?>
                    <a href="admin_dashboard.php">Admin Dashboard</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a href="booking.php">Book Home Sample</a>
                    <a href="dashboard.php">Dashboard</a>
                    <a href="logout.php">Logout</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register (Patient)</a>
                <a href="lab_register.php">Register (Lab)</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container">
