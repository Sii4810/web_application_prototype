<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/mailer.php';
start_secure_session();
requireRole('member');

$accountId = (int)$_SESSION['account_id'];
$errors = [];
$selectedMethod = $_POST['payment_method'] ?? 'Simulated Online Banking';
$allowedMethods = [
    'Simulated Online Banking',
    'Simulated Credit / Debit Card',
    'Simulated E-Wallet'
];

function getMemberCartItems(mysqli $conn, int $accountId): array {
    $sql = "SELECT ci.cart_item_id, ci.ebook_id, ci.quantity,
                   e.title, e.author, e.format, e.price, e.stock_quantity, e.is_active
            FROM cart c
            JOIN cart_item ci ON ci.cart_id = c.cart_id
            JOIN ebook e ON e.ebook_id = ci.ebook_id
            WHERE c.account_id = ?
            ORDER BY e.title ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $res = $stmt->get_result();

    $items = [];
    while ($row = $res->fetch_assoc()) {
        $qty = (int)$row['quantity'];
        $price = (float)$row['price'];
        $lineTotal = round($price * $qty, 2);
        $items[] = [
            'cart_item_id'   => (int)$row['cart_item_id'],
            'ebook_id'       => (int)$row['ebook_id'],
            'title'          => $row['title'],
            'author'         => $row['author'],
            'format'         => $row['format'],
            'price'          => $price,
            'quantity'       => $qty,
            'line_total'     => $lineTotal,
            'stock_quantity' => (int)$row['stock_quantity'],
            'is_active'      => (int)$row['is_active'],
        ];
    }
    $stmt->close();
    return $items;
}

$cartItems = getMemberCartItems($conn, $accountId);

if (empty($cartItems) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? '')) {
        $errors[] = 'Your session token expired. Please refresh and try again.';
    }

    if (!in_array($selectedMethod, $allowedMethods, true)) {
        $errors[] = 'Please select a valid dummy payment method.';
    }

    if (empty($cartItems)) {
        $errors[] = 'Your cart is empty.';
    }

    foreach ($cartItems as $item) {
        if ($item['is_active'] !== 1) {
            $errors[] = '"' . $item['title'] . '" is no longer available.';
        } elseif ($item['quantity'] <= 0 || $item['quantity'] > $item['stock_quantity']) {
            $errors[] = 'Insufficient stock for "' . $item['title'] . '". Please update your cart.';
        }
    }

    if (empty($errors)) {
        $totalAmount = 0.0;
        foreach ($cartItems as $item) {
            $totalAmount = round($totalAmount + $item['line_total'], 2);
        }

        try {
            $conn->begin_transaction();

            $stmtOrder = $conn->prepare(
                "INSERT INTO customer_order (account_id, total_amount, order_status) VALUES (?, ?, 'Completed')"
            );
            $stmtOrder->bind_param('id', $accountId, $totalAmount);
            $stmtOrder->execute();
            $orderId = (int)$stmtOrder->insert_id;
            $stmtOrder->close();

            $stmtItem = $conn->prepare(
                "INSERT INTO order_item (order_id, ebook_id, quantity, purchase_price) VALUES (?, ?, ?, ?)"
            );
            $stmtStock = $conn->prepare(
                "UPDATE ebook SET stock_quantity = stock_quantity - ?
                 WHERE ebook_id = ? AND is_active = 1 AND stock_quantity >= ?"
            );

            foreach ($cartItems as $item) {
                $ebookId = $item['ebook_id'];
                $qty = $item['quantity'];
                $unitPrice = $item['price'];

                $stmtStock->bind_param('iii', $qty, $ebookId, $qty);
                $stmtStock->execute();
                if ($stmtStock->affected_rows !== 1) {
                    throw new RuntimeException('Stock changed during checkout for ' . $item['title']);
                }

                $stmtItem->bind_param('iiid', $orderId, $ebookId, $qty, $unitPrice);
                $stmtItem->execute();
            }
            $stmtStock->close();
            $stmtItem->close();

            $stmtPay = $conn->prepare(
                "INSERT INTO payment (order_id, amount, payment_status, payment_method)
                 VALUES (?, ?, 'Success', ?)"
            );
            $stmtPay->bind_param('ids', $orderId, $totalAmount, $selectedMethod);
            $stmtPay->execute();
            $stmtPay->close();

            $stmtClear = $conn->prepare(
                "DELETE ci FROM cart_item ci
                 JOIN cart c ON c.cart_id = ci.cart_id
                 WHERE c.account_id = ?"
            );
            $stmtClear->bind_param('i', $accountId);
            $stmtClear->execute();
            $stmtClear->close();

            $conn->commit();
            /* Get member email */
            $stmtUser = $conn->prepare("
                SELECT name, email
                FROM account
                WHERE account_id = ?
            ");
            $stmtUser->bind_param('i', $accountId);
            $stmtUser->execute();
            $user = $stmtUser->get_result()->fetch_assoc();
            $stmtUser->close();

            if ($user) {
                send_order_email(
                    $user['email'],
                    $user['name'],
                    $orderId,
                    $totalAmount
                );
            }

            header('Location: receipt.php?order_id=' . $orderId . '&new=1');
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Checkout error: ' . $e->getMessage());
            $errors[] = 'Could not complete checkout. Please review your cart and try again.';
        }
    }
}

$subtotal = 0.0;
foreach ($cartItems as $item) {
    $subtotal = round($subtotal + $item['line_total'], 2);
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding: 2rem 0;">
    <h1>Checkout</h1>
    <p>Simulated demo checkout — no real payment card or banking credentials are processed.</p>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= h($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="checkout-layout" style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
        <section>
            <h2>Order Summary</h2>
            <table class="cart-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="text-align: left; padding: 0.5rem;">E-Book</th>
                        <th style="text-align: left; padding: 0.5rem;">Format</th>
                        <th style="text-align: right; padding: 0.5rem;">Price</th>
                        <th style="text-align: center; padding: 0.5rem;">Qty</th>
                        <th style="text-align: right; padding: 0.5rem;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <tr>
                            <td style="padding: 0.5rem;">
                                <strong><?= h($item['title']) ?></strong><br>
                                <small><?= h($item['author']) ?></small>
                            </td>
                            <td style="padding: 0.5rem;"><?= h($item['format']) ?></td>
                            <td style="text-align: right; padding: 0.5rem;">RM <?= number_format($item['price'], 2) ?></td>
                            <td style="text-align: center; padding: 0.5rem;"><?= (int)$item['quantity'] ?></td>
                            <td style="text-align: right; padding: 0.5rem;">RM <?= number_format($item['line_total'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p style="margin-top: 1rem;"><a class="detail-back" href="cart.php">&larr; Back to Cart</a></p>
        </section>

        <aside>
            <h2>Dummy Payment</h2>
            <form method="POST" action="checkout.php">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">

                <p><strong>Member:</strong> <?= h($_SESSION['name'] ?? '') ?></p>
                <p><strong>Total Payable:</strong> RM <?= number_format($subtotal, 2) ?></p>

                <fieldset style="border: 1px solid #ccc; padding: 1rem; margin: 1rem 0;">
                    <legend>Select Payment Method (Demo)</legend>
                    <?php foreach ($allowedMethods as $method): ?>
                        <label style="display: block; margin-bottom: 0.5rem;">
                            <input type="radio" name="payment_method" value="<?= h($method) ?>"
                                <?= $selectedMethod === $method ? 'checked' : '' ?>>
                            <?= h($method) ?>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Confirm Dummy Payment (RM <?= number_format($subtotal, 2) ?>)
                </button>
            </form>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
