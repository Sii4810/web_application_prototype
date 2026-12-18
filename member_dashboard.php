<?php
require_once __DIR__ . '/db_connect.php';
require_once 'auth_check.php';

start_secure_session();
requireLogin();

$pageTitle = 'Member Dashboard';

$userName = $_SESSION['name'];
$email = $_SESSION['email'];
$role = $_SESSION['role'];

require __DIR__ . '/includes/header.php';
?>

<section class="catalog-section">
    <div class="container">

        <div class="filter-panel">

            <span class="hero-tag">Member Dashboard</span>

            <h1 style="margin-bottom:20px;">
                Welcome, <?= htmlspecialchars($userName) ?>
            </h1>

            <p><strong>Name:</strong> <?= htmlspecialchars($userName) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($email) ?></p>

            <br>

            <a href="profile.php" class="btn btn-primary">
                Edit Profile
            </a>

            <a href="orders.php" class="btn btn-secondary">
                Order History
            </a>

        </div>

    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>