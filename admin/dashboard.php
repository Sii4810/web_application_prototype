
<?php
require_once '../db_connect.php';
require_once '../auth_check.php';

start_secure_session();
requireRole('admin');

// Count registered members
$memberQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM account WHERE role = 'member'"
);
$totalMembers = $memberQuery->fetch_assoc()['total'];

// Count all eBooks
$ebookQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM ebook"
);
$totalEbooks = $ebookQuery->fetch_assoc()['total'];

// Count active eBooks
$activeQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM ebook WHERE is_active = 1"
);
$activeEbooks = $activeQuery->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f4f4;
        }

        header {
            background: #263238;
            color: white;
            padding: 20px;
        }

        nav {
            background: #37474f;
            padding: 15px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        .container {
            padding: 25px;
        }

        .cards {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            min-width: 180px;
            box-shadow: 0 2px 5px #ccc;
        }

        .card h2 {
            font-size: 30px;
            color: #263238;
        }
    </style>
</head>
<body>

<header>
    <h1>Admin Dashboard</h1>
    <p>Welcome, <?php echo h($_SESSION['name'] ?? 'Admin'); ?>!</p>
</header>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="members.php">Manage Members</a>
    <a href="items.php">Manage eBooks</a>
    <a href="../logout.php">Logout</a>
</nav>

<div class="container">
    <h2>Dashboard Overview</h2>

    <div class="cards">
        <div class="card">
            <h3>Total Members</h3>
            <h2><?php echo $totalMembers; ?></h2>
        </div>

        <div class="card">
            <h3>Total eBooks</h3>
            <h2><?php echo $totalEbooks; ?></h2>
        </div>

        <div class="card">
            <h3>Active eBooks</h3>
            <h2><?php echo $activeEbooks; ?></h2>
        </div>
    </div>
</div>

</body>
</html>
