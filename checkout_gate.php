<?php
/* Member 3 (102810) - Checkout button target.
   Guest  -> remember checkout.php and send to the Registration page.
   Member -> go to checkout.php (Member 5).
   After register -> login, login.php sends the visitor on to checkout.php using redirect_after_auth. */
   
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
start_secure_session();

if (current_role() === 'admin') { header('Location: index.php'); exit; }

if (is_guest()) {
    if (empty($_SESSION['cart'])) { header('Location: cart.php'); exit; }
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    $_SESSION['redirect_after_auth'] = $base . '/checkout.php';
    header('Location: register.php');
    exit;
}

$acc = (int)$_SESSION['account_id'];
$stmt = $conn->prepare("SELECT COUNT(*) AS n FROM cart c JOIN cart_item ci ON ci.cart_id = c.cart_id WHERE c.account_id = ?");
$stmt->bind_param('i', $acc);
$stmt->execute();
$n = (int)$stmt->get_result()->fetch_assoc()['n'];
$stmt->close();

header('Location: ' . ($n > 0 ? 'checkout.php' : 'cart.php'));
exit;
