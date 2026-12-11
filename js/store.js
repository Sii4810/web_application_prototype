/* Member 3 (102810) - Public catalogue (live search/filter), AJAX cart, cart page.
   Talks to catalog_api.php and cart_api.php with fetch(); the page never reloads. */
(() => {
    'use strict';
    const CART_API = 'cart_api.php';
    const CAT_API  = 'catalog_api.php';

    const $ = (sel, root = document) => root.querySelector(sel);
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));   // XSS-safe rendering
    const money = n => 'RM ' + Number(n).toFixed(2);

    /* ---------- toast pop-up ---------- */
    function toast(msg, type = 'ok') {
        let wrap = $('.toast-wrap');
        if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-wrap'; document.body.appendChild(wrap); }
        const t = document.createElement('div');
        t.className = 'toast' + (type === 'error' ? ' error' : '');
        t.setAttribute('role', 'status');
        t.textContent = msg;
        wrap.appendChild(t);
        if (typeof anime !== 'undefined') anime({ targets: t, translateX: [40, 0], opacity: [0, 1], duration: 250, easing: 'easeOutQuad' });
        setTimeout(() => t.remove(), 2600);
    }

    /* ---------- cart badge in the navbar ---------- */
    function setBadge(count) {
        const b = $('#navCartBadge');
        if (!b) return;
        b.textContent = count;
        if (typeof anime !== 'undefined') anime({ targets: b, scale: [1.5, 1], duration: 300, easing: 'easeOutBack' });
    }

    /* ---------- cart API helpers ---------- */
    let csrfPromise = null;
    const getCsrf = () => csrfPromise ||= fetch(CART_API + '?action=csrf', { credentials: 'same-origin' })
        .then(r => r.json()).then(d => d.csrf);

    async function cartCall(action, data = {}, retry = true) {
        const body = new URLSearchParams({ action, csrf: await getCsrf(), ...data });
        const res = await fetch(CART_API, { method: 'POST', body, credentials: 'same-origin' });
        if (res.status === 403 && retry) { csrfPromise = null; return cartCall(action, data, false); }   // token refreshed (e.g. after login/timeout)
        try { return await res.json(); } catch { return { success: false, message: 'Server error. Please try again.' }; }
    }
    async function cartGet(action) {
        const res = await fetch(CART_API + '?action=' + action, { credentials: 'same-origin' });
        return res.json();
    }

    /* ---------- Add to cart: one handler for the storefront cards AND the e-book details page ---------- */
    document.addEventListener('click', async e => {
        const btn = e.target.closest('.add-to-cart-btn');
        if (!btn || btn.disabled) return;
        const label = btn.textContent.trim();
        btn.disabled = true;
        const r = await cartCall('add', { ebook_id: btn.dataset.ebookId });
        if (r.success) { setBadge(r.count); toast(r.message); btn.textContent = 'Added \u2713'; }
        else { toast(r.message || 'Could not add to cart.', 'error'); }
        setTimeout(() => { btn.textContent = label; btn.disabled = false; }, 900);
    });

    /* =========================================================
       CATALOGUE PAGE (index.php)
       ========================================================= */
    const grid = $('#bookGrid');
    if (grid) {
        const kw = $('#searchKeyword'), cat = $('#categoryFilter'), fmt = $('#formatFilter');
        const tabsBox = $('#quickTabs'), form = $('#filterForm'), countEl = $('#resultCount');
        let tab = '', timer = null, reqId = 0;

        const cardHtml = b => `
            <article class="book-card">
                <div class="book-cover-art">
                    <div class="cover-badges">
                        <span class="badge-format">${esc(b.format)}</span>
                        ${b.is_bestseller === 1 ? '<span class="badge-bestseller">Bestseller</span>' : ''}
                    </div>
                    <h3 class="cover-title">${esc(b.title)}</h3>
                </div>
                <div class="book-body">
                    <span class="book-category">${esc(b.category)}</span>
                    <p class="book-author">by ${esc(b.author)}</p>
                    <div class="book-rating">&#9733; ${b.avg_rating.toFixed(1)}
                        <span class="review-count-text">(${b.review_count} reviews)</span></div>
                    <div class="book-footer">
                        <div class="book-price">${money(b.price)}</div>
                        <div class="book-actions">
                            <a href="ebook_detail.php?ebook_id=${b.ebook_id}" class="btn btn-secondary btn-sm">Details</a>
                            <button type="button" class="btn btn-primary btn-sm add-to-cart-btn"
                                    data-ebook-id="${b.ebook_id}" ${b.stock_quantity <= 0 ? 'disabled' : ''}>
                                ${b.stock_quantity > 0 ? 'Add to Cart' : 'Out of Stock'}</button>
                        </div>
                    </div>
                </div>
            </article>`;

        function renderBooks(books) {
            grid.innerHTML = books.length
                ? books.map(cardHtml).join('')
                : '<p class="empty-state">No e-books match your search. Try a different keyword or reset the filters.</p>';
            countEl.textContent = `Showing ${books.length} e-book(s)`;
            if (typeof anime !== 'undefined' && books.length)
                anime({ targets: '#bookGrid .book-card', translateY: [14, 0], opacity: [0, 1], delay: anime.stagger(40), duration: 350, easing: 'easeOutCubic' });
        }

        async function loadBooks() {
            const id = ++reqId;                       // ignore out-of-order responses while typing fast
            const params = new URLSearchParams({ keyword: kw.value.trim(), category: cat.value, format: fmt.value, filter: tab });
            grid.classList.add('is-loading');
            try {
                const res = await fetch(CAT_API + '?' + params, { credentials: 'same-origin' });
                const data = await res.json();
                if (id !== reqId) return;
                if (!data.success) throw new Error();
                renderBooks(data.books);
            } catch {
                if (id === reqId) toast('Could not load e-books. Please try again.', 'error');
            } finally {
                if (id === reqId) grid.classList.remove('is-loading');
            }
        }

        kw.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(loadBooks, 300); });   // live search (debounced)
        cat.addEventListener('change', loadBooks);
        fmt.addEventListener('change', loadBooks);
        form.addEventListener('submit', e => { e.preventDefault(); loadBooks(); });
        form.addEventListener('reset', () => {
            tab = '';
            tabsBox.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.filter === ''));
            setTimeout(loadBooks, 0);                // wait until the browser has cleared the fields
        });
        tabsBox.addEventListener('click', e => {
            const btn = e.target.closest('.tab-btn');
            if (!btn) return;
            tab = btn.dataset.filter;
            tabsBox.querySelectorAll('.tab-btn').forEach(b => b.classList.toggle('active', b === btn));
            loadBooks();
        });
    }

    /* =========================================================
       CART PAGE (cart.php)
       ========================================================= */
    const app = $('#cartApp');
    if (app) {
        let state = { items: [], count: 0, total: 0 };

        function renderCart() {
            setBadge(state.count);
            if (!state.items.length) {
                app.innerHTML = `<div class="empty-state"><p>Your cart is empty.</p>
                    <a href="index.php" class="btn btn-primary">Browse e-books</a></div>`;
                return;
            }
            const rows = state.items.map(i => `
                <div class="cart-row" data-id="${i.ebook_id}">
                    <div>
                        <div class="cart-row-title">${esc(i.title)}</div>
                        <div class="cart-row-meta">${esc(i.author)} &bull; ${esc(i.format)} &bull; ${money(i.price)} each</div>
                    </div>
                    <div class="qty-control">
                        <button type="button" data-act="dec" aria-label="Decrease quantity">&minus;</button>
                        <span>${i.quantity}</span>
                        <button type="button" data-act="inc" aria-label="Increase quantity" ${i.quantity >= i.max_qty ? 'disabled' : ''}>+</button>
                    </div>
                    <div class="cart-line-total">${money(i.line_total)}</div>
                    <button type="button" class="link-danger" data-act="remove">Remove</button>
                </div>`).join('');
            app.innerHTML = `
                <div class="cart-layout">
                    <div class="cart-list">${rows}</div>
                    <aside class="cart-summary">
                        <h2>Order summary</h2>
                        <div class="summary-line"><span>Items</span><span>${state.count}</span></div>
                        <div class="summary-line summary-total"><span>Total</span><span>${money(state.total)}</span></div>
                        <a href="checkout_gate.php" class="btn btn-primary">Proceed to checkout</a>
                        <button type="button" class="btn btn-secondary" data-act="clear">Clear cart</button>
                    </aside>
                </div>`;
        }

        async function run(action, data) {
            const r = await cartCall(action, data);
            if (r.items) state = { items: r.items, count: r.count, total: r.total };
            if (r.message) toast(r.message, r.success ? 'ok' : 'error');
            renderCart();
        }

        app.addEventListener('click', e => {
            const btn = e.target.closest('[data-act]');
            if (!btn || btn.disabled) return;
            const act = btn.dataset.act;
            if (act === 'clear') { if (window.confirm('Remove all items from your cart?')) run('clear'); return; }
            const row = btn.closest('.cart-row');
            const id = row.dataset.id;
            const item = state.items.find(i => String(i.ebook_id) === id);
            if (act === 'remove') run('remove', { ebook_id: id });
            if (act === 'inc')    run('update', { ebook_id: id, quantity: item.quantity + 1 });
            if (act === 'dec')    run('update', { ebook_id: id, quantity: item.quantity - 1 });   // 0 removes the item
        });

        cartGet('list').then(r => { state = { items: r.items || [], count: r.count || 0, total: r.total || 0 }; renderCart(); })
            .catch(() => { app.innerHTML = '<p class="empty-state">Could not load your cart. Please refresh.</p>'; });
    } else {
        // every other page: just keep the navbar badge correct
        cartGet('count').then(r => { const b = $('#navCartBadge'); if (b && r.success) b.textContent = r.count; }).catch(() => {});
    }
})();
