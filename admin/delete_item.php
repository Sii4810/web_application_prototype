
<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../auth_check.php';

start_secure_session();
requireRole('admin');

// Only allow POST requestss
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: items.php');
    exit;
}

// Verify CSRF token
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    $_SESSION['error_message'] = 'Invalid security token. Please try again.';
    header('Location: items.php');
    exit;
}

// Validate eBook IDs
$ebook_id = filter_input(INPUT_POST, 'ebook_id', FILTER_VALIDATE_INT);

if (!$ebook_id || $ebook_id <= 0) {
    $_SESSION['error_message'] = 'Invalid eBook ID.';
    header('Location: items.php');
    exit;
}

try {

    // Prepare DELETE statement
    $stmt = $conn->prepare(
        "DELETE FROM ebook WHERE ebook_id = ?"
    );

    // Bind eBook ID
    $stmt->bind_param("i", $ebook_id);

    // Execute deletion
    $stmt->execute();

    // Check whether the eBook was deleted
    if ($stmt->affected_rows > 0) {
        $_SESSION['success_message'] =
            'eBook deleted successfully!';
    } else {
        $_SESSION['error_message'] =
            'eBook not found.';
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    // Record the actual error in the server error log
    error_log("Delete eBook Error: " . $e->getMessage());

    // Handle foreign key constraint
    if ($e->getCode() == 1451) {
        $_SESSION['error_message'] =
            'Cannot delete this eBook because it is linked to existing orders or records.';
    } else {
        $_SESSION['error_message'] =
            'Unable to delete eBook. Please try again.';
    }
}

// Return to eBook management page
header('Location: items.php');
exit;
?>
