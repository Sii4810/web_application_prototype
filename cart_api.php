<?php
/* Member 3 (102810) - Cart API (JSON, called by js/store.js with fetch/AJAX).
   Guests  -> cart kept in $_SESSION['cart'] = [ebook_id => quantity]  (format expected by syncGuestCartToDb in auth_check.php)
   Members -> cart kept in the database tables CART and CART_ITEM.
   GET  ?action=csrf | count | list
   POST action=add | update | remove | clear   (+ csrf token) */
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
start_secure_session();

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

const MAX_QTY_PER_ITEM = 10;

function respond(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

/* ebook_id => quantity for the current visitor */
function cart_map(mysqli $conn): array {
    $map = [];
    if (is_logged_in()) {
        $acc = (int)$_SESSION['account_id'];
        $stmt = $conn->prepare("SELECT ci.ebook_id, ci.quantity
                                FROM cart c JOIN cart_item ci ON ci.cart_id = c.cart_id
                                WHERE c.account_id = ?");
        $stmt->bind_param('i', $acc);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) $map[(int)$r['ebook_id']] = (int)$r['quantity'];
        $stmt->close();
        return $map;
    }
    foreach (($_SESSION['cart'] ?? []) as $eid => $q) {
        if (is_array($q)) $q = $q['quantity'] ?? 0;
        if ((int)$q > 0) $map[(int)$eid] = (int)$q;
    }
    return $map;
}

/* qty <= 0 removes the item */
function set_qty(mysqli $conn, int $ebookId, int $qty): void {
    if (!is_logged_in()) {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart'] = [];
        if ($qty <= 0) unset($_SESSION['cart'][$ebookId]); else $_SESSION['cart'][$ebookId] = $qty;
        return;
    }
    $acc = (int)$_SESSION['account_id'];
    if ($qty <= 0) {
        $stmt = $conn->prepare("DELETE ci FROM cart_item ci JOIN cart c ON c.cart_id = ci.cart_id
                                WHERE c.account_id = ? AND ci.ebook_id = ?");
        $stmt->bind_param('ii', $acc, $ebookId);
        $stmt->execute();
        $stmt->close();
        return;
    }
    $stmt = $conn->prepare("INSERT IGNORE INTO cart (account_id) VALUES (?)");
    $stmt->bind_param('i', $acc);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE account_id = ?");
    $stmt->bind_param('i', $acc);
    $stmt->execute();
    $cartId = (int)$stmt->get_result()->fetch_assoc()['cart_id'];
    $stmt->close();

    $stmt = $conn->prepare("INSERT INTO cart_item (cart_id, ebook_id, quantity) VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)");
    $stmt->bind_param('iii', $cartId, $ebookId, $qty);
    $stmt->execute();
    $stmt->close();
}

function clear_cart(mysqli $conn): void {
    if (!is_logged_in()) { $_SESSION['cart'] = []; return; }
    $acc = (int)$_SESSION['account_id'];
    $stmt = $conn->prepare("DELETE ci FROM cart_item ci JOIN cart c ON c.cart_id = ci.cart_id WHERE c.account_id = ?");
    $stmt->bind_param('i', $acc);
    $stmt->execute();
    $stmt->close();
}

/* Full cart state, always calculated on the server (never trust prices from the browser) */
function snapshot(mysqli $conn): array {
    $map = cart_map($conn);
    $items = [];
    $count = 0;
    $total = 0.0;
    if ($map) {
        $ids = array_keys($map);
        $ph  = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $conn->prepare("SELECT ebook_id, title, author, format, price, stock_quantity
                                FROM ebook WHERE is_active = 1 AND ebook_id IN ($ph) ORDER BY title");
        $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $id    = (int)$r['ebook_id'];
            $qty   = $map[$id];
            $price = (float)$r['price'];
            $line  = round($price * $qty, 2);
            $items[] = [
                'ebook_id' => $id, 'title' => $r['title'], 'author' => $r['author'],
                'format' => $r['format'], 'price' => $price, 'quantity' => $qty,
                'line_total' => $line, 'max_qty' => min(MAX_QTY_PER_ITEM, (int)$r['stock_quantity'])
            ];
            $count += $qty;
            $total += $line;
        }
        $stmt->close();
    }
    return ['count' => $count, 'total' => round($total, 2), 'items' => $items];
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    if ($method === 'GET') {
        if ($action === 'csrf') respond(['csrf' => csrf_token()]);
        if ($action === 'count' || $action === 'list') respond(['success' => true] + snapshot($conn));
        respond(['success' => false, 'message' => 'Unknown action.'], 400);
    }
    if ($method !== 'POST') respond(['success' => false, 'message' => 'Method not allowed.'], 405);

    if (!csrf_verify($_POST['csrf'] ?? ''))
        respond(['success' => false, 'message' => 'Session expired. Please refresh the page.'], 403);
    if (current_role() === 'admin')
        respond(['success' => false, 'message' => 'Administrators cannot use the shopping cart.'], 403);

    if ($action === 'clear') {
        clear_cart($conn);
        respond(['success' => true, 'message' => 'Cart cleared.'] + snapshot($conn));
    }

    if (!in_array($action, ['add', 'update', 'remove'], true))
        respond(['success' => false, 'message' => 'Unknown action.'], 400);

    $ebookId = filter_var($_POST['ebook_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$ebookId) respond(['success' => false, 'message' => 'Invalid e-book.'], 400);

    if ($action === 'remove') {
        set_qty($conn, $ebookId, 0);
        respond(['success' => true, 'message' => 'Item removed.'] + snapshot($conn));
    }

    // add / update: the book must exist, be active and in stock
    $stmt = $conn->prepare("SELECT title, stock_quantity FROM ebook WHERE ebook_id = ? AND is_active = 1");
    $stmt->bind_param('i', $ebookId);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$book) respond(['success' => false, 'message' => 'This e-book is no longer available.'], 404);
    if ((int)$book['stock_quantity'] <= 0) respond(['success' => false, 'message' => 'This e-book is out of stock.'], 409);

    $current = cart_map($conn)[$ebookId] ?? 0;
    $wanted  = ($action === 'add') ? $current + 1 : (int)($_POST['quantity'] ?? 0);
    $max     = min(MAX_QTY_PER_ITEM, (int)$book['stock_quantity']);
    $message = $action === 'add' ? 'Added to cart.' : 'Cart updated.';
    if ($wanted > $max) { $wanted = $max; $message = "Maximum of $max per e-book."; }

    set_qty($conn, $ebookId, $wanted);
    respond(['success' => true, 'message' => $message] + snapshot($conn));

} catch (Throwable $t) {
    error_log('cart_api: ' . $t->getMessage());
    respond(['success' => false, 'message' => 'Something went wrong. Please try again.'], 500);
}
