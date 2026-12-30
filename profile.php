<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';

start_secure_session();
requireRole('member');

$accountId = (int)$_SESSION['account_id'];
$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));

    if (!csrf_verify($_POST['csrf'] ?? '')) {
        $errors[] = 'Your session expired. Please refresh and try again.';
    }
    if (!AuthController::validateName($name)) {
        $errors[] = 'Name must contain letters and spaces only.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!$errors) {
        try {
            $stmt = $conn->prepare('UPDATE account SET name = ?, email = ? WHERE account_id = ?');
            $stmt->bind_param('ssi', $name, $email, $accountId);
            $stmt->execute();
            $stmt->close();

            $_SESSION['name'] = $name;
            $_SESSION['email'] = $email;
            $message = 'Profile updated successfully.';
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) {
                $errors[] = 'That email address is already used by another account.';
            } else {
                error_log('Profile update failed: ' . $exception->getMessage());
                $errors[] = 'We could not update your profile. Please try again.';
            }
        }
    }
}

$stmt = $conn->prepare('SELECT name, email FROM account WHERE account_id = ?');
$stmt->bind_param('i', $accountId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$pageTitle = 'Edit Profile';
require __DIR__ . '/includes/header.php';
?>
<section class="profile-section">
    <div class="container profile-container">
        <a class="detail-back" href="member_dashboard.php">&larr; Back to Dashboard</a>
        <div class="profile-card">
            <h1>Edit Profile</h1>
            <p class="profile-intro">Update the name and email address associated with your account.</p>

            <?php if ($message !== ''): ?>
                <p class="profile-alert profile-alert-success" role="status"><?= h($message) ?></p>
            <?php endif; ?>
            <?php foreach ($errors as $error): ?>
                <p class="profile-alert profile-alert-error" role="alert"><?= h($error) ?></p>
            <?php endforeach; ?>

            <form method="post" class="profile-form">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <label for="profileName">Name</label>
                <input class="form-control" id="profileName" type="text" name="name" maxlength="100" value="<?= h($_POST['name'] ?? $user['name']) ?>" required>

                <label for="profileEmail">Email</label>
                <input class="form-control" id="profileEmail" type="email" name="email" maxlength="150" value="<?= h($_POST['email'] ?? $user['email']) ?>" required>

                <button class="btn btn-primary" type="submit">Save Changes</button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
