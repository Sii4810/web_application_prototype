<?php
/* Member 3 (102810) - Shopping cart page. The list is drawn by js/store.js from cart_api.php (no page reloads). */
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
start_secure_session();

if (current_role() === 'admin') { header('Location: index.php'); exit; }   // admins do not shop

$pageTitle = 'Shopping Cart';
require 'includes/header.php';
?>
<section class="cart-section">
    <div class="container">
        <h1 class="cart-heading">Your Shopping Cart</h1>
        <?php if (is_guest()): ?>
            <p class="cart-note">You are browsing as a guest. You will be asked to register (or log in) when you check out, and this cart will be kept.</p>
        <?php endif; ?>

        <div id="cartApp" class="cart-app" aria-live="polite">
            <p class="empty-state">Loading your cart...</p>
        </div>
        <noscript><p class="empty-state">Please enable JavaScript to use the shopping cart.</p></noscript>
    </div>
</section>
<?php require 'includes/footer.php'; ?>
