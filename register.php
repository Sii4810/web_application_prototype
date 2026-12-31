<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/mailer.php';   
start_secure_session();
if (is_logged_in()) { header('Location: index.php'); exit; }

$errors = [];
$name = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['confirm_password'] ?? '';

    if (!csrf_verify($_POST['csrf'] ?? '')) $errors[] = 'Session expired. Please try again.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $auth   = new AuthController($conn);
        $result = $auth->register($name, $email, $pass);
        if ($result['success']) {
            // Member 4: welcome email hook
            if (function_exists('send_registration_email')) {
                try {
                    send_registration_email($email, $name);
                } catch (Throwable $t) {
                    error_log($t->getMessage());
                }
            }
            header('Location: login.php?registered=1');
            exit;
        }
        $errors = $result['errors'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register</title>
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
 .hint{font-size:.85rem;color:#b3261e;min-height:1.2em}.ok{color:#1b7a3d}
 .err{background:#fde8e8;color:#b3261e;padding:10px;border-radius:8px;margin-bottom:10px}
</style>
</head>
<body>
<div class="card">
  <h1>Create account</h1>
  <?php foreach ($errors as $er): ?><div class="err"><?= h($er) ?></div><?php endforeach; ?>
  <form method="post" id="regForm" novalidate>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

    <label for="name">Full name</label>
    <input id="name" name="name" value="<?= h($name) ?>" maxlength="100" required>
    <div class="hint" id="nameHint"></div>

    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="<?= h($email) ?>" maxlength="150" required>
    <div class="hint" id="emailHint"></div>

    <label for="password">Password</label>
    <div class="password-control">
      <input id="password" type="password" name="password" maxlength="8" required autocomplete="new-password">
      <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Show password" aria-pressed="false">Show</button>
    </div>
    <div class="hint" id="passHint"></div>

    <label for="confirm_password">Confirm password</label>
    <div class="password-control">
      <input id="confirm_password" type="password" name="confirm_password" maxlength="8" required autocomplete="new-password">
      <button class="password-toggle" type="button" data-password-toggle aria-controls="confirm_password" aria-label="Show confirm password" aria-pressed="false">Show</button>
    </div>
    <div class="hint" id="confirmHint"></div>

    <button type="submit">Register</button>
  </form>
  <p>Already have an account? <a href="login.php">Log in</a></p>
</div>
<script src="js/password-toggle.js"></script>
<script>
// Live validation (no page reload). The server re-checks everything.
const $ = id => document.getElementById(id);
function show(el, msg){ el.textContent = msg || '✓'; el.className = 'hint' + (msg ? '' : ' ok'); return !msg; }
const rules = {
  name:  v => /^[A-Za-z]+(?: [A-Za-z]+)*$/.test(v) ? '' : 'Letters and spaces only.',
  email: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) ? '' : 'Enter a valid email address.',
  password: v => /^(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{6,8}$/.test(v) ? '' : '6-8 chars, 1 uppercase, 1 digit, 1 special char, no spaces.',
  confirm: v => v === $('password').value && v !== '' ? '' : 'Passwords do not match.'
};
const map = [['name','nameHint','name'],['email','emailHint','email'],['password','passHint','password'],['confirm_password','confirmHint','confirm']];
map.forEach(([inp,hint,rule]) => $(inp).addEventListener('input', () => show($(hint), rules[rule]($(inp).value))));
$('regForm').addEventListener('submit', e => {
  let ok = true;
  map.forEach(([inp,hint,rule]) => { if (!show($(hint), rules[rule]($(inp).value))) ok = false; });
  if (!ok) e.preventDefault();
});
</script>
</body>
</html>
