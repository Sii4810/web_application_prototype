<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['role'] ?? 'guest';
$userName = $_SESSION['name'] ?? '';

$isAdminPage = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
$basePath = $isAdminPage ? '../' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') . ' | ' : '' ?>KindleStore E-Book Shop</title>
    <link rel="stylesheet" href="<?= $basePath ?>css/style.css">
    <link rel="stylesheet" href="<?= $basePath ?>css/store.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrapper">
        <a href="<?= $basePath ?>index.php" class="brand-logo">
            <span class="brand-icon">K</span>
            <span class="brand-text">Kindle<strong>Store</strong></span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">&#9776;</button>

        <nav class="main-nav" id="mainNav">
            <a href="<?= $basePath ?>index.php" class="nav-link">Storefront</a>

            <?php if ($role !== 'admin'): ?>
                <a href="<?= $basePath ?>cart.php" class="nav-link">
                    Cart <span class="cart-badge" id="navCartBadge">0</span>
                </a>
            <?php endif; ?>

            <?php if ($role === 'member'): ?>
                <a href="<?= $basePath ?>member_dashboard.php" class="nav-link">My Dashboard</a>
                <span class="user-pill"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
                <a href="<?= $basePath ?>logout.php" class="btn btn-outline btn-sm">Logout</a>
            <?php elseif ($role === 'admin'): ?>
                <a href="<?= $basePath ?>admin/dashboard.php" class="nav-link">Admin Dashboard</a>
                <a href="<?= $basePath ?>admin/members.php" class="nav-link">Manage Members</a>
                <a href="<?= $basePath ?>admin/items.php" class="nav-link">Manage eBooks</a>
                <span class="user-pill admin-pill"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
                <a href="<?= $basePath ?>logout.php" class="btn btn-outline btn-sm">Logout</a>
            <?php else: ?>
                <a href="<?= $basePath ?>login.php" class="nav-link">Sign In</a>
                <a href="<?= $basePath ?>register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="main-content">