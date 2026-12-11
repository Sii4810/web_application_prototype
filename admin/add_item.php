
<?php
require_once '../db_connect.php';
require_once '../auth_check.php';

start_secure_session();
requireRole('admin');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die('Invalid security token. Please go back and try again.');
    }

    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $format = trim($_POST['format'] ?? 'EPUB');
    $stock = $_POST['stock_quantity'] ?? '100';

    if ($title === '' || $author === '' || $category === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!is_numeric($price) || $price < 0) {
        $error = 'Please enter a valid price.';
    } elseif (filter_var($stock, FILTER_VALIDATE_INT) === false || $stock < 0) {
        $error = 'Please enter a valid stock quantity.';
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO ebook
            (title, author, category, description, price, format, stock_quantity)
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $price = (float)$price;
        $stock = (int)$stock;

        $stmt->bind_param(
            "ssssdsi",
            $title,
            $author,
            $category,
            $description,
            $price,
            $format,
            $stock
        );

        if ($stmt->execute()) {
            $stmt->close();
            header('Location: items.php');
            exit;
        } else {
            $error = 'Failed to add eBook.';
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add eBook</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 20px;
        }

        .container {
            background: white;
            max-width: 600px;
            margin: auto;
            padding: 25px;
            border-radius: 8px;
        }

        input, textarea, select {
            width: 100%;
            padding: 10px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }

        button {
            background: #263238;
            color: white;
            padding: 12px 20px;
            border: none;
            cursor: pointer;
        }

        a {
            color: #1565c0;
            text-decoration: none;
        }

        .error {
            color: red;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Add New eBook</h1>

    <p><a href="items.php">Back to eBook List</a></p>

    <?php if ($error !== ''): ?>
        <p class="error"><?php echo h($error); ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo h(csrf_token()); ?>">

        <label>Title *</label>
        <input type="text" name="title" required>

        <label>Author *</label>
        <input type="text" name="author" required>

        <label>Category *</label>
        <input type="text" name="category" required>

        <label>Description</label>
        <textarea name="description" rows="4"></textarea>

        <label>Price (RM) *</label>
        <input type="number" name="price" min="0" step="0.01" required>

        <label>Format</label>
        <select name="format">
            <option value="EPUB">EPUB</option>
            <option value="PDF">PDF</option>
            <option value="Kindle">Kindle</option>
        </select>

        <label>Stock Quantity</label>
        <input type="number" name="stock_quantity"
               min="0" value="100" required>

        <button type="submit">Add eBook</button>

    </form>

</div>

</body>
</html>
