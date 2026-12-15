<?php
require_once __DIR__ . '/../db_connect.php';
require_once '../auth_check.php';

start_secure_session();
requireRole('admin');

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    die('Invalid eBook ID.');
}

$ebook_id = (int) $_GET['id'];

// Get existing eBook details
$stmt = $conn->prepare("SELECT * FROM ebook WHERE ebook_id = ?");
$stmt->bind_param("i", $ebook_id);
$stmt->execute();

$result = $stmt->get_result();
$ebook = $result->fetch_assoc();
$stmt->close();

if (!$ebook) {
    die('eBook not found.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        die('Invalid security token.');
    }

    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = $_POST['price'] ?? '';
    $format = trim($_POST['format'] ?? '');
    $stock = $_POST['stock_quantity'] ?? '';

    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $is_bestseller = isset($_POST['is_bestseller']) ? 1 : 0;

    if ($title === '' || $author === '' || $category === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!is_numeric($price) || $price < 0) {
        $error = 'Please enter a valid price.';
    } elseif (filter_var($stock, FILTER_VALIDATE_INT) === false || $stock < 0) {
        $error = 'Please enter a valid stock quantity.';
    } else {

        $price = (float)$price;
        $stock = (int)$stock;

        $stmt = $conn->prepare(
            "UPDATE ebook
             SET title = ?, author = ?, category = ?, description = ?,
                 price = ?, format = ?, stock_quantity = ?,
                 is_active = ?, is_bestseller = ?
             WHERE ebook_id = ?"
        );

        $stmt->bind_param(
            "ssssdsiiii",
            $title,
            $author,
            $category,
            $description,
            $price,
            $format,
            $stock,
            $is_active,
            $is_bestseller,
            $ebook_id
        );

        if ($stmt->execute()) {
            $_SESSION['success_message'] = 'eBook updated successfully!';
            $stmt->close();
            header('Location: items.php');
            exit;
        } else {
            $error = 'Failed to update eBook.';
            $stmt->close();
        }
    }
}

$pageTitle = 'Edit eBook';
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

        input:not([type="checkbox"]), textarea, select {
            width: 100%;
            padding: 11px 12px;
            margin: 8px 0 18px;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
        }

        input:not([type="checkbox"]):focus, textarea:focus, select:focus {
            outline: none;
            border-color: #d97706;
            box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.12);
        }

        .form-container input[type="checkbox"] {
            width: auto;
            margin: 0 8px 0 0;
            accent-color: #d97706;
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

    <h1>Edit eBook</h1>

    <p><a href="items.php">Back to eBook List</a></p>

    <?php if ($error !== ''): ?>
        <p class="error"><?php echo h($error); ?></p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="csrf_token"
               value="<?php echo h(csrf_token()); ?>">

        <label>Title *</label>
        <input type="text" name="title"
               value="<?php echo h($ebook['title']); ?>" required>

        <label>Author *</label>
        <input type="text" name="author"
               value="<?php echo h($ebook['author']); ?>" required>

        <label>Category *</label>
        <input type="text" name="category"
               value="<?php echo h($ebook['category']); ?>" required>

        <label>Description</label>
        <textarea name="description" rows="4"><?php
            echo h($ebook['description']);
        ?></textarea>

        <label>Price (RM) *</label>
        <input type="number" name="price" min="0" step="0.01"
               value="<?php echo h($ebook['price']); ?>" required>

        <label>Format</label>
        <select name="format">
            <option value="EPUB" <?php echo $ebook['format'] == 'EPUB' ? 'selected' : ''; ?>>EPUB</option>
            <option value="PDF" <?php echo $ebook['format'] == 'PDF' ? 'selected' : ''; ?>>PDF</option>
            <option value="Kindle" <?php echo $ebook['format'] == 'Kindle' ? 'selected' : ''; ?>>Kindle</option>
        </select>

        <label>Stock Quantity</label>
        <input type="number" name="stock_quantity" min="0"
               value="<?php echo h($ebook['stock_quantity']); ?>" required>

        <label>
            <input type="checkbox" name="is_active" value="1"
                <?php echo $ebook['is_active'] ? 'checked' : ''; ?>>
            Active
        </label>

        <br>

        <label>
            <input type="checkbox" name="is_bestseller" value="1"
                <?php echo $ebook['is_bestseller'] ? 'checked' : ''; ?>>
            Bestseller
        </label>

        <br><br>

        <button type="submit">Update eBook</button>

    </form>

    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>