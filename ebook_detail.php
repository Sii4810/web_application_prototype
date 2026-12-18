<?php
/* Member 3 (102810)- E-book details page (SRS FR-03 / UI-06: "view e-book details, prices and ratings").
   Reached from the "Details" button on the storefront: ebook_detail.php?ebook_id=N
   The Add to Cart button uses the same class/data attribute as the storefront, so js/store.js handles it. */
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth_check.php';
start_secure_session();

// 1. Validate the id from the URL (must be a positive integer, otherwise treated as "not found")
$id = filter_input(INPUT_GET, 'ebook_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$book = null;
$reviews = [];

if ($id) {
    // 2. Prepared statement: the id is never concatenated into the SQL (SQL injection protection)
    $stmt = $conn->prepare(
        "SELECT e.ebook_id, e.title, e.author, e.category, e.description, e.price, e.format,
                e.stock_quantity, e.is_bestseller,
                ROUND(COALESCE(AVG(r.rating), 0), 1) AS avg_rating,
                COUNT(r.review_id) AS review_count
         FROM ebook e
         LEFT JOIN review r ON r.ebook_id = e.ebook_id
         WHERE e.ebook_id = ? AND e.is_active = 1
         GROUP BY e.ebook_id");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($book) {
        $stmt = $conn->prepare(
            "SELECT r.rating, r.review_text, r.review_date, a.name
             FROM review r JOIN account a ON a.account_id = r.account_id
             WHERE r.ebook_id = ? ORDER BY r.review_date DESC LIMIT 10");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

if (!$book) {
    http_response_code(404);
    $pageTitle = 'E-book not found';
    require 'includes/header.php';
    ?>
    <section class="detail-section"><div class="container">
        <div class="empty-state">
            <p>Sorry, this e-book could not be found or is no longer available.</p>
            <a href="index.php" class="btn btn-primary">Back to storefront</a>
        </div>
    </div></section>
    <?php
    require 'includes/footer.php';
    exit;
}

$pageTitle = $book['title'];
$inStock   = (int)$book['stock_quantity'] > 0;
$isAdmin   = current_role() === 'admin';
require 'includes/header.php';
?>
<section class="detail-section">
    <div class="container">
        <a href="index.php" class="detail-back">&larr; Back to storefront</a>

        <div class="detail-layout">
            <div class="detail-cover">
                <div class="cover-badges">
                    <span class="badge-format"><?= h($book['format']) ?></span>
                    <?php if ((int)$book['is_bestseller'] === 1): ?><span class="badge-bestseller">Bestseller</span><?php endif; ?>
                </div>
                <h2 class="cover-title"><?= h($book['title']) ?></h2>
            </div>

            <div class="detail-info">
                <span class="book-category"><?= h($book['category']) ?></span>
                <h1 class="detail-title"><?= h($book['title']) ?></h1>
                <p class="book-author">by <?= h($book['author']) ?></p>
                <div class="book-rating">&#9733; <?= number_format((float)$book['avg_rating'], 1) ?>
                    <span class="review-count-text">(<?= (int)$book['review_count'] ?> reviews)</span></div>

                <p class="detail-desc"><?= nl2br(h($book['description'] ?? 'No description available.')) ?></p>

                <dl class="detail-meta">
                    <div><dt>Format</dt><dd><?= h($book['format']) ?></dd></div>
                    <div><dt>Category</dt><dd><?= h($book['category']) ?></dd></div>
                    <div><dt>Availability</dt><dd><?= $inStock ? 'In stock, instant digital access' : 'Out of stock' ?></dd></div>
                </dl>

                <div class="detail-buy">
                    <div class="book-price">RM <?= number_format((float)$book['price'], 2) ?></div>
                    <?php if ($isAdmin): ?>
                        <p class="cart-note">Administrators manage the catalogue and do not purchase e-books.</p>
                    <?php else: ?>
                        <button type="button" class="btn btn-primary add-to-cart-btn"
                                data-ebook-id="<?= (int)$book['ebook_id'] ?>" <?= $inStock ? '' : 'disabled' ?>>
                            <?= $inStock ? 'Add to Cart' : 'Out of Stock' ?>
                        </button>
                        <a href="cart.php" class="btn btn-secondary">View cart</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="detail-reviews">
            <h2>Reader reviews</h2>
            <?php if (!$reviews): ?>
                <p class="cart-note">No reviews yet.</p>
            <?php else: foreach ($reviews as $rv): ?>
                <article class="review-item">
                    <div class="review-head">
                        <strong><?= h($rv['name']) ?></strong>
                        <span class="book-rating"><?= str_repeat('&#9733;', (int)$rv['rating']) ?></span>
                        <span class="review-count-text"><?= h(date('d M Y', strtotime($rv['review_date']))) ?></span>
                    </div>
                    <?php if (!empty($rv['review_text'])): ?><p><?= nl2br(h($rv['review_text'])) ?></p><?php endif; ?>
                </article>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>
<?php require 'includes/footer.php'; ?>
