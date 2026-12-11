
<?php
require_once '../db_connect.php';
require_once '../auth_check.php';

start_secure_session();
requireRole('admin');

// Get all registered members
$sql = "SELECT account_id, name, email, role
        FROM account
        WHERE role = 'member'
        ORDER BY account_id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Members</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 20px;
        }

        .container {
            background: white;
            padding: 25px;
            border-radius: 8px;
        }

        h1 {
            color: #263238;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background: #263238;
            color: white;
        }

        tr:nth-child(even) {
            background: #f9f9f9;
        }

        a {
            text-decoration: none;
            color: #1565c0;
        }

        .empty {
            text-align: center;
            color: #666;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Manage Members</h1>

    <p>
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

    <table>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
        </tr>

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($member = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo h($member['account_id']); ?></td>
                    <td><?php echo h($member['name']); ?></td>
                    <td><?php echo h($member['email']); ?></td>
                    <td><?php echo h($member['role']); ?></td>
                </tr>
            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="4" class="empty">
                    No registered members found.
                </td>
            </tr>

        <?php endif; ?>

    </table>

</div>

</body>
</html>
