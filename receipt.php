<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';

start_secure_session();
requireRole('member');

$accountId = (int)$_SESSION['account_id'];
$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$isNew = isset($_GET['new']) && $_GET['new'] === '1';

if ($orderId <= 0) {
    header('Location: cart.php');
    exit;
}

$sqlOrder = "SELECT co.order_id, co.account_id, co.total_amount, co.order_status, co.order_date,
                    a.name AS member_name, a.email AS member_email,
                    p.payment_id, p.payment_method, p.payment_status, p.amount AS payment_amount
             FROM customer_order co
             JOIN account a ON a.account_id = co.account_id
             LEFT JOIN payment p ON p.order_id = co.order_id
             WHERE co.order_id = ? AND co.account_id = ?
             LIMIT 1";
$stmtOrder = $conn->prepare($sqlOrder);
$stmtOrder->bind_param('ii', $orderId, $accountId);
$stmtOrder->execute();
$order = $stmtOrder->get_result()->fetch_assoc();
$stmtOrder->close();

if (!$order) {
    header('Location: cart.php');
    exit;
}

$sqlItems = "SELECT oi.quantity, oi.purchase_price, e.title, e.author, e.format
             FROM order_item oi
             JOIN ebook e ON e.ebook_id = oi.ebook_id
             WHERE oi.order_id = ?
             ORDER BY e.title ASC";
$stmtItems = $conn->prepare($sqlItems);
$stmtItems->bind_param('i', $orderId);
$stmtItems->execute();
$resItems = $stmtItems->get_result();

$items = [];
while ($row = $resItems->fetch_assoc()) {
    $qty = (int)$row['quantity'];
    $price = (float)$row['purchase_price'];
    $items[] = [
        'title'      => $row['title'],
        'author'     => $row['author'],
        'format'     => $row['format'],
        'quantity'   => $qty,
        'price'      => $price,
        'line_total' => round($qty * $price, 2),
    ];
}
$stmtItems->close();

$pageTitle = 'Order Receipt #' . $orderId;
require_once __DIR__ . '/includes/header.php';
?>

<style>
@media print {
    .no-print, header, nav, footer {
        display: none !important;
    }
    .receipt-box {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }
}
</style>

<div class="container" style="padding: 2rem 0;">
    <div class="receipt-box" style="max-width: 760px; margin: 0 auto; border: 1px solid #ddd; padding: 2rem; border-radius: 8px;">
        <?php if ($isNew): ?>
            <div class="alert alert-success no-print" style="margin-bottom: 1.5rem;">
                Dummy payment completed successfully! Your order has been recorded.
            </div>
        <?php endif; ?>

        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
            <div>
                <h1 style="margin-top: 0;">Order Receipt</h1>
                <p style="margin: 0.25rem 0;"><strong>Order ID:</strong> #<?= (int)$order['order_id'] ?></p>
                <p style="margin: 0.25rem 0;"><strong>Date:</strong> <?= h($order['order_date']) ?></p>
                <p style="margin: 0.25rem 0;"><strong>Status:</strong> <?= h($order['order_status']) ?></p>
            </div>
            <div style="text-align: right;">
                <p style="margin: 0.25rem 0;"><strong>Member:</strong> <?= h($order['member_name']) ?></p>
                <p style="margin: 0.25rem 0;"><strong>Email:</strong> <?= h($order['member_email']) ?></p>
                <p style="margin: 0.25rem 0;"><strong>Payment Method:</strong> <?= h($order['payment_method'] ?? 'Simulated Payment') ?></p>
                <p style="margin: 0.25rem 0;"><strong>Payment Status:</strong> <?= h($order['payment_status'] ?? 'Success') ?></p>
            </div>
        </div>

        <hr style="margin: 1.5rem 0;">

        <h2>Purchased E-Books</h2>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="text-align: left; padding: 0.5rem; border-bottom: 1px solid #ccc;">Title</th>
                    <th style="text-align: left; padding: 0.5rem; border-bottom: 1px solid #ccc;">Format</th>
                    <th style="text-align: right; padding: 0.5rem; border-bottom: 1px solid #ccc;">Unit Price</th>
                    <th style="text-align: center; padding: 0.5rem; border-bottom: 1px solid #ccc;">Qty</th>
                    <th style="text-align: right; padding: 0.5rem; border-bottom: 1px solid #ccc;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td style="padding: 0.5rem; border-bottom: 1px solid #eee;">
                            <strong><?= h($item['title']) ?></strong><br>
                            <small><?= h($item['author']) ?></small>
                        </td>
                        <td style="padding: 0.5rem; border-bottom: 1px solid #eee;"><?= h($item['format']) ?></td>
                        <td style="text-align: right; padding: 0.5rem; border-bottom: 1px solid #eee;">RM <?= number_format($item['price'], 2) ?></td>
                        <td style="text-align: center; padding: 0.5rem; border-bottom: 1px solid #eee;"><?= (int)$item['quantity'] ?></td>
                        <td style="text-align: right; padding: 0.5rem; border-bottom: 1px solid #eee;">RM <?= number_format($item['line_total'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="text-align: right; margin-top: 1.25rem;">
            <p style="font-size: 1.2rem;"><strong>Total Paid: RM <?= number_format((float)$order['total_amount'], 2) ?></strong></p>
        </div>

        <div class="no-print" style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
            <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
            <a href="orders.php" class="btn btn-secondary">View Order History</a>
            <a href="index.php" class="btn btn-secondary">Continue Browsing</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>