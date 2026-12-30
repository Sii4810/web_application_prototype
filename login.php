<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
start_secure_session();
if (is_logged_in()) { header('Location: index.php'); exit; }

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
        $auth   = new AuthController($conn);
        $result = $auth->login($email, $pass);

        if ($result['success']) {
            // Go back to the page the visitor wanted (only local paths are allowed)
            $target = $_SESSION['redirect_after_auth'] ?? '';
            unset($_SESSION['redirect_after_auth']);
            if ($target !== '' && preg_match('#^/(?!/)[^\r\n\\\\]*$#', $target)) {
                header('Location: ' . $target);
            } elseif ($result['role'] === 'admin') {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: member_dashboard.php');   
            }
            exit;
        }
        $error = $result['error'];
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
 .password-control{position:relative}
 .password-control input{padding-right:58px}
 .password-control .password-toggle{position:absolute;top:50%;right:8px;transform:translateY(-50%);width:auto;margin:0;padding:5px 8px;background:transparent;color:#1f6f5c;font-size:.9rem}
 .password-control .password-toggle:focus-visible{outline:2px solid #1f6f5c;outline-offset:2px}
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
    <div class="password-control">
      <input id="password" type="password" name="password" required autocomplete="current-password">
      <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">Show</button>
    </div>
    <button type="submit">Log in</button>
  </form>
  <p>No account yet? <a href="register.php">Register</a></p>
</div>
<script src="js/password-toggle.js"></script>
</body>
</html>
