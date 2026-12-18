<?php
require_once __DIR__ . '/../db_connect.php';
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

$pageTitle = 'Manage eBooks';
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

        .add-btn {
            display: inline-block;
            background: #d97706;
            color: white;
            padding: 10px 15px;
            border-radius: 5px;
            text-decoration: none;
        }

        .add-btn:hover {
            background: #b45309;
            transition: background 0.2s ease;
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
            min-width: 900px;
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
            color: #d97706;
            text-decoration: none;
            font-weight: 600;
            margin-right: 8px;
        }

        .action a:hover {
            color: #b45309;
            text-decoration: underline;
        }

        .action button {
            background: #dc2626;
            color: white;
            border: none;
            padding: 5px 9px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
        }

        .action button:hover {
            background: #b91c1c;
        }

        .action {
            min-width: 85px;
        }

        .action form {
            margin-top: 5px;
        }

        body {
            overflow-y: scroll;
        }

    </style>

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

    <h2>Manage eBooks</h2>

    <a href="add_item.php" class="add-btn">+ Add New eBook</a>

    <div class="table-responsive">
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
                        No eBooks found.
                    </td>
                </tr>

            <?php endif; ?>

        </table>
    </div>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
    const toast = document.querySelector('.toast');

    if (toast) {
        if (typeof anime !== 'undefined') {
            anime({
                targets: toast,
                translateX: [40, 0],
                opacity: [0, 1],
                duration: 250,
                easing: 'easeOutQuad'
            });
        }

        setTimeout(() => toast.remove(), 2600);
    }
</script>