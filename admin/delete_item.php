<?php
require_once __DIR__ . '/../db_connect.php';
require_once __DIR__ . '/../auth_check.php';

start_secure_session();
requireRole('admin');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: items.php');
    exit;
}

// Verify CSRF token
if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    die('Invalid security token.');
}

// Validate eBook ID
$ebook_id = filter_input(INPUT_POST, 'ebook_id', FILTER_VALIDATE_INT);

if (!$ebook_id || $ebook_id <= 0) {
    die('Invalid eBook ID.');
}

// Delete eBook
$stmt = $conn->prepare("DELETE FROM ebook WHERE ebook_id = ?");
$stmt->bind_param("i", $ebook_id);
$stmt->execute();

$stmt->close();

// Return to eBook list
header('Location: items.php');
exit;
?>
