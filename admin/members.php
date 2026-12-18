<?php
require_once __DIR__ . '/../db_connect.php';
require_once '../auth_check.php';

start_secure_session();
requireRole('admin');

// Get all registered members
$sql = "SELECT account_id, name, email, role
        FROM account
        WHERE role = 'member'
        ORDER BY account_id DESC";

$result = $conn->query($sql);
$pageTitle = 'Manage Members';
require_once __DIR__ . '/../includes/header.php';
?>

    <style>

        h2 {
            color: #263238;
        }

        .dashboard-container {
            width: 92%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 25px 0;
        }

        .chart-container {
            background: white;
            padding: 25px;
            margin-top: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 5px #ccc;
            width: 100%;
            box-sizing: border-box;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table-responsive table {
            width: 100%;
            min-width: 600px;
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

        .empty {
            text-align: center;
            color: #666;
        }

        body {
            overflow-y: scroll;
        }

    </style>

<div class="dashboard-container">
    <div class="chart-container">

    <h2>Manage Members</h2>

    <div class="table-responsive">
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
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
