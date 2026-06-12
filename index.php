<?php require __DIR__ . '/header.php'; ?>

<section class="hero">
    <span class="badge">Find trusted labs faster</span>
    <h1>Book, search, and compare diagnostic labs with confidence.</h1>
    <p class="muted">DIAGONISTIC CARE helps patients discover local diagnostic labs, compare services side by side, and move from search to booking with less friction.</p>
    <div class="actions">
        <a class="btn" href="search.php">Search Labs</a>
        <?php if (!$currentUser): ?>
            <a class="btn secondary" href="register.php">Create Account</a>
        <?php else: ?>
            <a class="btn secondary" href="dashboard.php">Go to Dashboard</a>
        <?php endif; ?>
    </div>
</section>

<section class="grid">
    <div class="panel">
        <h2>User Registration & Login</h2>
        <p class="muted">Create an account, log in securely, and keep your booking details organized from one clean dashboard.</p>
    </div>
    <div class="panel">
        <h2>Search & Compare Labs</h2>
        <p class="muted">Search medical tests and compare labs by price, rating, home sample collection, and service area in a few clicks.</p>
    </div>
    <div class="panel">
        <h2>Designed for Clarity</h2>
        <p class="muted">Built for clarity and speed, with a layout that keeps the most important actions visible and easy to reach.</p>
    </div>
</section>

<section class="card-list" style="margin-top: 20px;">
    <div class="card">
        <span class="badge">Smart search</span>
        <h3>Find the right test quickly</h3>
        <p class="muted">Use the search flow to narrow down tests and labs without digging through cluttered pages.</p>
    </div>
    <div class="card">
        <span class="badge">Clear comparison</span>
        <h3>See what matters at a glance</h3>
        <p class="muted">Compare labs side by side on the criteria patients care about most, including price and service options.</p>
    </div>
    <div class="card">
        <span class="badge">Simple booking</span>
        <h3>Move from interest to action</h3>
        <p class="muted">The homepage and navigation guide visitors toward search, registration, and booking without extra steps.</p>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
