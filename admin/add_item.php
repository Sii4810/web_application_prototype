<?php
require_once __DIR__ . '/../db_connect.php';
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
            $_SESSION['success_message'] = 'New eBook added successfully!';
            $stmt->close();
            header('Location: items.php');
            exit;
        } else {
            $error = 'Failed to add eBook.';
            $stmt->close();
        }
    }
}

$pageTitle = 'Add New eBook';
require_once __DIR__ . '/../includes/header.php';
?>

    <style>
        .dashboard-container {
            width: 92%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 25px 0;
        }

        .form-container {
            background: white;
            max-width: 650px;
            margin: 0 auto;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
            box-sizing: border-box;
        }

        input, textarea, select {
            width: 100%;
            padding: 11px 12px;
            margin: 8px 0 18px;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: #d97706;
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.12);
        }

        .form-container button {
            background: #d97706;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .form-container button:hover {
            background: #b45309;
        }

        .form-container a {
            color: #d97706;
            text-decoration: none;
            font-weight: 600;
        }

        .form-container a:hover {
            color: #b45309;
            text-decoration: underline;
        }

        .error {
            color: red;
        }
    </style>

<div class="dashboard-container">
    <div class="form-container">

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
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
