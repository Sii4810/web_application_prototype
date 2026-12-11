<?php
/* Member 3 (102810) - Live search / filter endpoint (JSON). Used by js/store.js on index.php.
   GET ?keyword=&category=&format=&filter=(bestsellers|new_releases) */
require_once __DIR__ . '/db_connect.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

try {
    $keyword  = mb_substr(trim((string)($_GET['keyword']  ?? '')), 0, 100);
    $category = mb_substr(trim((string)($_GET['category'] ?? '')), 0, 100);
    $format   = strtoupper(trim((string)($_GET['format']  ?? '')));
    $filter   = (string)($_GET['filter'] ?? '');

    $where = ['e.is_active = 1'];
    $types = '';
    $params = [];

    if ($keyword !== '') {
        $like = '%' . addcslashes($keyword, '\\%_') . '%';   // treat % and _ typed by the user as normal characters
        $where[] = '(e.title LIKE ? OR e.author LIKE ?)';
        $types .= 'ss';
        array_push($params, $like, $like);
    }
    if ($category !== '') { $where[] = 'e.category = ?'; $types .= 's'; $params[] = $category; }
    if (in_array($format, ['EPUB', 'PDF', 'MOBI'], true)) { $where[] = 'e.format = ?'; $types .= 's'; $params[] = $format; }
    if ($filter === 'bestsellers') $where[] = 'e.is_bestseller = 1';

    $order = 'e.is_bestseller DESC, e.created_at DESC';
    $limit = '';
    if ($filter === 'new_releases') { $order = 'e.created_at DESC'; $limit = ' LIMIT 4'; }

    $sql = "SELECT e.ebook_id, e.title, e.author, e.category, e.price, e.format,
                   e.stock_quantity, e.is_bestseller,
                   ROUND(COALESCE(AVG(r.rating), 0), 1) AS avg_rating,
                   COUNT(r.review_id) AS review_count
            FROM ebook e
            LEFT JOIN review r ON r.ebook_id = e.ebook_id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY e.ebook_id
            ORDER BY $order$limit";

    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $books = [];
    while ($r = $res->fetch_assoc()) {
        $books[] = [
            'ebook_id' => (int)$r['ebook_id'], 'title' => $r['title'], 'author' => $r['author'],
            'category' => $r['category'], 'price' => (float)$r['price'], 'format' => $r['format'],
            'stock_quantity' => (int)$r['stock_quantity'], 'is_bestseller' => (int)$r['is_bestseller'],
            'avg_rating' => (float)$r['avg_rating'], 'review_count' => (int)$r['review_count']
        ];
    }
    $stmt->close();
    echo json_encode(['success' => true, 'count' => count($books), 'books' => $books]);
} catch (Throwable $t) {
    error_log('catalog_api: ' . $t->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not load e-books.']);
}
