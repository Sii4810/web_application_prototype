<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';

start_secure_session();
requireRole('member');

$accountId = (int)$_SESSION['account_id'];

$sql = "SELECT co.order_id,
               co.order_date,
               co.total_amount,
               co.order_status,
               p.payment_method,
               p.payment_status,
               COUNT(oi.order_item_id) AS item_count,
               COALESCE(SUM(oi.quantity), 0) AS total_qty
        FROM customer_order co
        LEFT JOIN payment p ON p.order_id = co.order_id
        LEFT JOIN order_item oi ON oi.order_id = co.order_id
        WHERE co.account_id = ?
        GROUP BY co.order_id, co.order_date, co.total_amount, co.order_status, p.payment_method, p.payment_status
        ORDER BY co.order_date DESC, co.order_id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $accountId);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = 'My Order History';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding: 2rem 0;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem;">
        <div>
            <h1 style="margin: 0;">My Order History</h1>
            <p style="margin: 0.25rem 0 0;">View your past e-book orders and open printable receipts.</p>
        </div>
        <a href="index.php" class="btn btn-secondary">Browse Storefront</a>
    </div>

    <?php if (empty($orders)): ?>
        <div style="border: 1px solid #ddd; padding: 2rem; border-radius: 8px; text-align: center;">
            <p style="margin-top: 0;">You haven't placed any orders yet.</p>
            <a href="index.php" class="btn btn-primary">Explore E-Books</a>
        </div>
    <?php else: ?>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="text-align: left; padding: 0.65rem; border-bottom: 2px solid #ccc;">Order ID</th>
                        <th style="text-align: left; padding: 0.65rem; border-bottom: 2px solid #ccc;">Date</th>
                        <th style="text-align: left; padding: 0.65rem; border-bottom: 2px solid #ccc;">Payment Method</th>
                        <th style="text-align: center; padding: 0.65rem; border-bottom: 2px solid #ccc;">Items (Qty)</th>
                        <th style="text-align: right; padding: 0.65rem; border-bottom: 2px solid #ccc;">Total</th>
                        <th style="text-align: center; padding: 0.65rem; border-bottom: 2px solid #ccc;">Status</th>
                        <th style="text-align: right; padding: 0.65rem; border-bottom: 2px solid #ccc;">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td style="padding: 0.65rem; border-bottom: 1px solid #eee;"><strong>#<?= (int)$order['order_id'] ?></strong></td>
                            <td style="padding: 0.65rem; border-bottom: 1px solid #eee;"><?= h($order['order_date']) ?></td>
                            <td style="padding: 0.65rem; border-bottom: 1px solid #eee;"><?= h($order['payment_method'] ?? 'Simulated Payment') ?></td>
                            <td style="text-align: center; padding: 0.65rem; border-bottom: 1px solid #eee;">
                                <?= (int)$order['item_count'] ?> (<?= (int)$order['total_qty'] ?>)
                            </td>
                            <td style="text-align: right; padding: 0.65rem; border-bottom: 1px solid #eee;">
                                <strong>RM <?= number_format((float)$order['total_amount'], 2) ?></strong>
                            </td>
                            <td style="text-align: center; padding: 0.65rem; border-bottom: 1px solid #eee;"><?= h($order['order_status']) ?></td>
                            <td style="text-align: right; padding: 0.65rem; border-bottom: 1px solid #eee;">
                                <a href="receipt.php?order_id=<?= (int)$order['order_id'] ?>" class="btn btn-secondary">View Receipt</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>