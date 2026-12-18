
<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../auth_check.php';

start_secure_session();
requireRole('admin');

// Redirect destination
$redirect = 'items.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $redirect");
    exit;
}

// Verify CSRF token
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    $_SESSION['error_message'] = 'Invalid security token. Please try again.';
    header("Location: $redirect");
    exit;
}

// Validate eBook ID
$ebook_id = filter_input(INPUT_POST, 'ebook_id', FILTER_VALIDATE_INT);

if (!$ebook_id || $ebook_id <= 0) {
    $_SESSION['error_message'] = 'Invalid eBook ID.';
    header("Location: $redirect");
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

    // Check deletion result
    if ($stmt->affected_rows > 0) {
        $_SESSION['success_message'] = 'eBook deleted successfully!';
    } else {
        $_SESSION['error_message'] = 'eBook not found.';
    }

    $stmt->close();

} catch (mysqli_sql_exception $e) {

    // Save detailed error in server log
    error_log(
        "Delete eBook Error: " . $e->getMessage()
    );

    // Handle foreign key restriction
    if ($e->getCode() == 1451) {
        $_SESSION['error_message'] =
            'Cannot delete this eBook because it is linked to existing orders.';
    } else {
        $_SESSION['error_message'] =
            'Unable to delete eBook. Please try again.';
    }
}

// Return to eBook management page
header("Location: $redirect");
exit;
?>

