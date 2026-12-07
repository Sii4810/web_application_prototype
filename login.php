<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
start_secure_session();
if (is_logged_in()) { header('Location: index.php'); exit; }

const MAX_ATTEMPTS = 5;
const LOCK_MINUTES = 5;
$error = '';
$email = '';
$info  = isset($_GET['registered']) ? 'Registration successful. Please log in.' : '';
if (!empty($_SESSION['timed_out'])) { $info = 'You were logged out due to inactivity.'; unset($_SESSION['timed_out']); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if (!csrf_verify($_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } else {
        $stmt = $conn->prepare(
            "SELECT account_id, name, password, role, failed_attempts,
                    (lockout_until IS NOT NULL AND lockout_until > NOW()) AS locked
             FROM account WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row && $row['locked']) {
            $error = 'Too many failed attempts. Please try again in ' . LOCK_MINUTES . ' minutes.';
        } else {
            // // Always check the password, even if the email doesn't exist.
            $hash = $row['password'] ?? '$2y$10$usesomesillystringforsaltuyAbXxTnZAbUQZV0m6Vqj5hS0X0Wa';
            $valid = password_verify($pass, $hash) && $row;

            if ($valid) {
                $stmt = $conn->prepare("UPDATE account SET failed_attempts = 0, lockout_until = NULL WHERE account_id = ?");
                $stmt->bind_param('i', $row['account_id']);
                $stmt->execute();
                $stmt->close();

                session_regenerate_id(true);   
                $_SESSION['account_id'] = (int)$row['account_id'];
                $_SESSION['name']       = $row['name'];
                $_SESSION['role']       = $row['role'];
                $_SESSION['last_activity'] = time();

                if ($row['role'] === 'admin') {
                    header('Location: index.php');   // change to admin_dashboard.php when Member 6 is ready
                } else {
                    header('Location: index.php');   // change to member_dashboard.php when Member 4 is ready
                }
                exit;
            }

            if ($row) {
                $n = (int)$row['failed_attempts'] + 1;
                if ($n >= MAX_ATTEMPTS) {
                    $stmt = $conn->prepare("UPDATE account SET failed_attempts = 0, lockout_until = DATE_ADD(NOW(), INTERVAL " . LOCK_MINUTES . " MINUTE) WHERE account_id = ?");
                    $stmt->bind_param('i', $row['account_id']);
                } else {
                    $stmt = $conn->prepare("UPDATE account SET failed_attempts = ? WHERE account_id = ?");
                    $stmt->bind_param('ii', $n, $row['account_id']);
                }
                $stmt->execute();
                $stmt->close();
            }
            $error = 'Incorrect email or password.';   // same message for both cases
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Log in</title>
<style>
 body{font-family:system-ui,sans-serif;background:#f4f6f8;margin:0;padding:16px}
 .card{max-width:420px;margin:40px auto;background:#fff;padding:28px;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
 label{display:block;margin:14px 0 4px;font-weight:600}
 input{width:100%;padding:10px;border:1px solid #bbb;border-radius:8px;box-sizing:border-box;font:inherit}
 button{width:100%;margin-top:20px;padding:12px;background:#1f6f5c;color:#fff;border:0;border-radius:8px;font:inherit;cursor:pointer}
 .err{background:#fde8e8;color:#b3261e;padding:10px;border-radius:8px;margin-bottom:10px}
 .info{background:#e6f4ea;color:#1b7a3d;padding:10px;border-radius:8px;margin-bottom:10px}
</style>
</head>
<body>
<div class="card">
  <h1>Log in</h1>
  <?php if ($info): ?><div class="info"><?= h($info) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="err"><?= h($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="<?= h($email) ?>" required>
    <label for="password">Password</label>
    <input id="password" type="password" name="password" required autocomplete="current-password">
    <button type="submit">Log in</button>
  </form>
  <p>No account yet? <a href="register.php">Register</a></p>
</div>
</body>
</html>
