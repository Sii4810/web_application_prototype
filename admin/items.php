
<?php
require_once '../db_connect.php';
require_once '../auth_check.php';

start_secure_session();
requireRole('admin');

$successMessage = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

$errorMessage = $_SESSION['error_message'] ?? '';
unset($_SESSION['error_message']);

// Get all eBooks
$sql = "SELECT * FROM ebook ORDER BY ebook_id DESC";
$result = $conn->query($sql);

if (!$result) {
    die("Database query failed: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage eBooks</title>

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

        .add-btn {
            display: inline-block;
            background: #263238;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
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

        .action a {
            margin-right: 8px;
        }
    </style>
</head>

<body>

<?php if ($successMessage !== ''): ?>
    <div class="toast-wrap">
        <div class="toast" role="status">
            <?php echo h($successMessage); ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
    <div class="toast-wrap">
        <div class="toast" role="alert">
            <?php echo h($errorMessage); ?>
        </div>
    </div>
<?php endif; ?>

<div class="dashboard-container">
    <div class="chart-container">

    <h1>Manage eBooks</h1>

    <p>
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

    <a href="add_item.php" class="add-btn">+ Add New eBook</a>

    <table>
        <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Author</th>
            <th>Category</th>
            <th>Price (RM)</th>
            <th>Stock</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php if ($result->num_rows > 0): ?>

            <?php while ($ebook = $result->fetch_assoc()): ?>

                <tr>
                    <td><?php echo h($ebook['ebook_id']); ?></td>
                    <td><?php echo h($ebook['title']); ?></td>
                    <td><?php echo h($ebook['author']); ?></td>
                    <td><?php echo h($ebook['category']); ?></td>
                    <td><?php echo number_format((float)$ebook['price'], 2); ?></td>
                    <td><?php echo h($ebook['stock_quantity']); ?></td>
                    <td>
                        <?php echo $ebook['is_active'] ? 'Active' : 'Inactive'; ?>
                    </td>
                    <td class="action">
                        <a href="edit_item.php?id=<?php echo (int)$ebook['ebook_id']; ?>">Edit</a>

                        <form action="delete_item.php" method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this eBook?');">

                            <input type="hidden" name="ebook_id"
                                   value="<?php echo (int)$ebook['ebook_id']; ?>">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo h(csrf_token()); ?>">

                            <button type="submit">Delete</button>
                        </form>
                    </td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="8" style="text-align:center;">
                    No eBook found.
                </td>
            </tr>

        <?php endif; ?>

    </table>

</div>

</body>
</html>
