<?php
require __DIR__ . '/db_connect.php';

$pageTitle = 'Storefront';

// Fetch distinct active categories for filter dropdown UI
$catResult = mysqli_query($conn, "SELECT DISTINCT category FROM ebook WHERE is_active = 1 ORDER BY category ASC");
$categories = mysqli_fetch_all($catResult, MYSQLI_ASSOC);
mysqli_free_result($catResult);

// Fetch active e-books and average rating summary from EBOOK and REVIEW tables
$bookSql = "SELECT e.ebook_id, e.title, e.author, e.category, e.price, e.format,
                   e.stock_quantity, e.is_bestseller,
                   ROUND(COALESCE(AVG(r.rating), 0), 1) AS avg_rating,
                   COUNT(r.review_id) AS review_count
            FROM ebook e
            LEFT JOIN review r ON e.ebook_id = r.ebook_id
            WHERE e.is_active = 1
            GROUP BY e.ebook_id
            ORDER BY e.is_bestseller DESC, e.created_at DESC";
$bookResult = mysqli_query($conn, $bookSql);
$books = mysqli_fetch_all($bookResult, MYSQLI_ASSOC);
mysqli_free_result($bookResult);

require 'includes/header.php';
?>

<section class="hero-banner">
    <div class="container hero-grid">
        <div class="hero-content">
            <span class="hero-tag">UN SDG 4 &bull; Lifelong Digital Learning</span>
            <h1 class="hero-title anime-hero">Discover Your Next Great Read on KindleStore</h1>
            <p class="hero-subtitle anime-hero">
                Browse academic textbooks, software engineering guides, and bestsellers across EPUB, PDF, and MOBI formats.
            </p>
            <div class="anime-hero">
                <a href="#catalogue" class="btn btn-primary">Explore E-Books</a>
            </div>
        </div>

        <div class="hero-kindle-card anime-kindle">
            <div class="kindle-screen-header">KindleStore Reader Preview</div>
            <h3>Curated Digital Library</h3>
            <p class="kindle-card-desc">
                Accessible educational and leisure e-books ready for instant digital checkout.
            </p>
            <div class="kindle-card-meta">
                <span><?= count($books) ?> Titles Available</span>
                <span class="text-accent">EPUB / PDF / MOBI</span>
            </div>
        </div>
    </div>
</section>

<section class="catalog-section" id="catalogue">
    <div class="container">
        <!-- Basic Filter Bar UI (IDs reserved for Member 3 live search integration) -->
        <div class="filter-panel">
            <form id="filterForm" class="filter-controls" method="GET" action="index.php">
                <input type="text" id="searchKeyword" name="keyword" class="form-control"
                       placeholder="Search by book title or author...">

                <select id="categoryFilter" name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= htmlspecialchars($cat['category'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($cat['category'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="formatFilter" name="format" class="form-control">
                    <option value="">All Formats</option>
                    <option value="EPUB">EPUB</option>
                    <option value="PDF">PDF</option>
                    <option value="MOBI">MOBI</option>
                </select>

                <button type="reset" id="resetFiltersBtn" class="btn btn-secondary">Reset</button>
            </form>

            <div class="quick-tabs" id="quickTabs">
                <button type="button" class="tab-btn active" data-filter="">All Books</button>
                <button type="button" class="tab-btn" data-filter="bestsellers">Bestsellers</button>
                <button type="button" class="tab-btn" data-filter="new_releases">New Releases</button>
            </div>
        </div>

        <div class="status-bar">
            <span id="resultCount">Showing <?= count($books) ?> e-book(s)</span>
        </div>

        <!-- E-Book Card Grid (data-ebook-id reserved for Member 3 dynamic cart integration) -->
        <div class="book-grid" id="bookGrid">
            <?php foreach ($books as $book): ?>
                <article class="book-card">
                    <div class="book-cover-art">
                        <div class="cover-badges">
                            <span class="badge-format"><?= htmlspecialchars($book['format'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if ((int)$book['is_bestseller'] === 1): ?>
                                <span class="badge-bestseller">Bestseller</span>
                            <?php endif; ?>
                        </div>
                        <h3 class="cover-title"><?= htmlspecialchars($book['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    </div>

                    <div class="book-body">
                        <span class="book-category"><?= htmlspecialchars($book['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        <p class="book-author">by <?= htmlspecialchars($book['author'], ENT_QUOTES, 'UTF-8') ?></p>
                        <div class="book-rating">
                            &#9733; <?= number_format((float)$book['avg_rating'], 1) ?>
                            <span class="review-count-text">(<?= (int)$book['review_count'] ?> reviews)</span>
                        </div>

                        <div class="book-footer">
                            <div class="book-price">RM <?= number_format((float)$book['price'], 2) ?></div>
                            <div class="book-actions">
                                <a href="ebook_detail.php?ebook_id=<?= (int)$book['ebook_id'] ?>" class="btn btn-secondary btn-sm">Details</a>
                                <button type="button"
                                        class="btn btn-primary btn-sm add-to-cart-btn"
                                        data-ebook-id="<?= (int)$book['ebook_id'] ?>"
                                        <?= (int)$book['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
                                    <?= (int)$book['stock_quantity'] > 0 ? 'Add to Cart' : 'Out of Stock' ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require 'includes/footer.php'; ?>