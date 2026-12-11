<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
require_once __DIR__ . '/config/db.php';
require_auth();

$canManageBooks = in_array(
    strtolower((string) ($_SESSION['user_role'] ?? '')),
    ['admin', 'owner'],
    true
);

// ── Search & Filter ────────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');

// ── Fetch books from bookhub.book table ───────────────────────────
$books = [];
try {
    $pdo = db();
    $sql = "SELECT * FROM book WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (title LIKE ? OR author LIKE ? OR ISBN LIKE ? OR publisher LIKE ?)";
        $like = "%$search%";
        $params = [$like, $like, $like, $like];
    }

    $sql .= " ORDER BY createdAt DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $books = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Inventory error: " . $e->getMessage());
}

$pageTitle  = 'Inventory — ' . APP_NAME;
$activeNav  = 'inventory';
$breadcrumb = 'Master List';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-wrapper">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <div>
                <h1 style="margin-bottom:4px;">Master Inventory List</h1>
                <span style="color:var(--ink-faint);font-size:12px;">Direct live feed from <code>bookhub.book</code> table</span>
            </div>
            <button class="btn btn-primary" onclick="openModal('modal-add-sku')">+ Add Book / SKU</button>
        </div>

        <?php
        $bookNotice = match ($_GET['book'] ?? '') {
            'updated' => 'Book information updated.',
            'archived' => 'Book dropped from active listings.',
            'restored' => 'Book restored to active listings.',
            default => '',
        };
        ?>
        <?php if ($bookNotice !== ''): ?>
            <div class="alert-success" role="status"><?= escape_html($bookNotice) ?></div>
        <?php endif; ?>

        <div class="panel">
            <!-- Toolbar / Filters -->
            <form method="GET" action="<?= url('/inventory.php') ?>">
                <div class="toolbar">
                    <div class="toolbar-left">
                        <input type="text" name="q" class="form-control" placeholder="Search title, author, ISBN..."
                               style="width:300px" value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-default btn-sm">Search</button>
                        <?php if ($search !== ''): ?>
                            <a href="<?= url('/inventory.php') ?>" class="btn btn-ghost btn-sm">Clear</a>
                        <?php endif; ?>
                    </div>
                    <div class="toolbar-right">
                        <span style="font-size:12px;color:var(--ink-faint);">Total: <?= count($books) ?> books</span>
                    </div>
                </div>
            </form>

            <div class="panel-body">
                <table>
                    <thead>
                        <tr>
                            <th>ISBN / Code</th>
                            <th>Title &amp; Author</th>
                            <th>Publisher</th>
                            <th class="num">Price</th>
                            <th class="num">Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($books as $b):
                            $threshold = (int)($b['lowStock'] ?? 5);
                            $stock     = (int)$b['stockQuantity'];
                            $isActive  = (int) ($b['isActive'] ?? 1) === 1;
                        ?>
                        <tr>
                            <td class="fraunces" style="font-size:12.5px;"><?= htmlspecialchars($b['ISBN']) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($b['title']) ?></strong><br>
                                <span style="color:var(--ink-faint)"><?= htmlspecialchars($b['author']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($b['publisher'] ?: '—') ?></td>
                            <td class="num">$<?= number_format((float)$b['price'], 2) ?></td>
                            <td class="num" style="<?= $stock <= $threshold ? 'color:var(--danger);font-weight:600;' : '' ?>">
                                <?= $stock ?>
                            </td>
                            <td><?= $isActive ? stock_stamp($stock, $threshold) : '<span class="stamp neutral">Archived</span>' ?></td>
                            <td>
                                <?php if ($isActive): ?>
                                    <button type="button" class="btn btn-ghost btn-sm js-adjust-stock"
                                            data-isbn="<?= escape_html($b['ISBN']) ?>"
                                            data-title="<?= escape_html($b['title']) ?>"
                                            data-stock="<?= $stock ?>">
                                        Adjust
                                    </button>
                                <?php endif; ?>
                                <?php if ($canManageBooks): ?>
                                    <button type="button" class="btn btn-ghost btn-sm js-edit-book"
                                            data-isbn="<?= escape_html($b['ISBN']) ?>"
                                            data-title="<?= escape_html($b['title']) ?>"
                                            data-author="<?= escape_html($b['author']) ?>"
                                            data-publisher="<?= escape_html($b['publisher'] ?? '') ?>"
                                            data-price="<?= escape_html((string) $b['price']) ?>"
                                            data-low-stock="<?= $threshold ?>"
                                            data-photo="<?= escape_html($b['photo'] ?? '') ?>">
                                        Edit
                                    </button>
                                    <button type="button" class="btn <?= $isActive ? 'btn-danger' : 'btn-ghost' ?> btn-sm js-archive-book"
                                            data-isbn="<?= escape_html($b['ISBN']) ?>"
                                            data-title="<?= escape_html($b['title']) ?>"
                                            data-active="<?= $isActive ? '1' : '0' ?>">
                                        <?= $isActive ? 'Drop Book' : 'Restore' ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($books)): ?>
                        <tr><td colspan="7" style="text-align:center;color:var(--ink-faint);padding:32px">No books found in database. Click "+ Add Book / SKU" above to add one!</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Add Book / SKU Modal -->
<div class="modal hidden" id="modal-add-sku">
            <form action="<?= url('/api/v1/skus.php') ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="modal-header">Add Book to Ledger</div>
        <div class="modal-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">ISBN (Primary Key)</label>
                    <input type="text" name="ISBN" class="form-control" placeholder="e.g. 978-0-123456-78-9" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Price (RM)</label>
                    <input type="number" step="0.01" name="price" class="form-control" placeholder="0.00" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Title</label>
                <input type="text" name="title" class="form-control" required placeholder="Book title">
            </div>
            <div class="form-group">
                <label class="form-label" for="book-cover">Book Cover</label>
                <input
                    type="file"
                    id="book-cover"
                    name="photo"
                    class="form-control"
                    accept="image/jpeg,image/png,image/webp"
                    onchange="previewBookCover(event)"
                    required
                >
                <small style="color:var(--ink-faint);">JPG, PNG or WEBP. Maximum 5 MB.</small>
                <img
                    id="book-cover-preview"
                    alt="Selected book cover preview"
                    hidden
                    style="display:none;max-height:180px;max-width:130px;object-fit:contain;margin-top:12px;border:1px solid var(--line);padding:4px;"
                >
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Author</label>
                    <input type="text" name="author" class="form-control" required placeholder="Author name">
                </div>
                <div class="form-group">
                    <label class="form-label">Publisher</label>
                    <input type="text" name="publisher" class="form-control" placeholder="Publisher">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Initial Stock</label>
                    <input type="number" name="stockQuantity" class="form-control" value="10" min="0" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Low-Stock Alert Level</label>
                    <input type="number" name="lowStock" class="form-control" value="5" min="0" required>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-add-sku')">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Book &amp; Cover</button>
        </div>
    </form>
</div>

<!-- Edit Book Modal -->
<div class="modal hidden" id="modal-edit-book">
    <form action="<?= url('/api/v1/books.php') ?>" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <div class="modal-header">Edit Book Information</div>
        <div class="modal-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="edit-book-isbn">ISBN (cannot be changed)</label>
                    <input type="text" id="edit-book-isbn" name="ISBN" class="form-control" readonly required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="edit-book-price">Price (RM)</label>
                    <input type="number" id="edit-book-price" name="price" class="form-control" min="0" step="0.01" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="edit-book-title">Title</label>
                <input type="text" id="edit-book-title" name="title" class="form-control" maxlength="255" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="edit-book-author">Author</label>
                    <input type="text" id="edit-book-author" name="author" class="form-control" maxlength="150" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="edit-book-publisher">Publisher</label>
                    <input type="text" id="edit-book-publisher" name="publisher" class="form-control" maxlength="150">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="edit-book-low-stock">Low-Stock Alert Level</label>
                <input type="number" id="edit-book-low-stock" name="lowStock" class="form-control" min="0" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="edit-book-photo">Replace Book Cover (optional)</label>
                <input type="file" id="edit-book-photo" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                <small style="color:var(--ink-faint);">Leave empty to keep the current cover. JPG, PNG or WEBP; maximum 5 MB.</small>
                <img id="edit-book-cover-preview" alt="Current book cover" hidden
                     style="display:none;max-height:180px;max-width:130px;object-fit:contain;margin-top:12px;border:1px solid var(--line);padding:4px;">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-edit-book')">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</div>

<!-- Drop / Restore Book Modal -->
<div class="modal hidden" id="modal-archive-book">
    <form action="<?= url('/api/v1/books.php') ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
        <input type="hidden" name="ISBN" id="archive-book-isbn">
        <input type="hidden" name="action" id="archive-book-action">
        <div class="modal-header" id="archive-book-heading">Drop Book</div>
        <div class="modal-body">
            <p id="archive-book-message"></p>
            <p style="color:var(--ink-faint);font-size:13px;">The book and its order and stock history will remain in the database. It will no longer appear in the marketplace simulators while archived.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-archive-book')">Cancel</button>
            <button type="submit" class="btn btn-danger" id="archive-book-submit">Drop Book</button>
        </div>
    </form>
</div>

<!-- Adjust Stock Modal -->
<div class="modal hidden" id="modal-adjust-stock">
    <form onsubmit="submitStockAdjust(event)">
        <input type="hidden" name="ISBN" id="adj-sku-id">
        <div class="modal-header">Update Stock Level</div>
        <div class="modal-body">
            <div id="adj-sku-info" style="background:var(--bg);padding:12px;border-radius:2px;margin-bottom:20px;font-size:13px;"></div>
            <div class="form-group">
                <label class="form-label">Adjustment Type</label>
                <select name="type" class="form-control" required>
                    <option value="in">Stock In (+)</option>
                    <option value="out">Stock Out (-)</option>
                    <option value="correction">Stocktake Correction (set actual count)</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Quantity / counted stock</label>
                <input type="number" name="qty" class="form-control" min="0" required placeholder="Whole number">
            </div>
            <div class="form-group">
                <label class="form-label">Audit Note <span style="color:var(--ink-faint)">(Recorded in movement history)</span></label>
                <input type="text" name="note" class="form-control" required placeholder="e.g. Supplier delivery, damaged unit, inventory count">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-ghost" onclick="closeModal('modal-adjust-stock')">Cancel</button>
            <button type="submit" class="btn btn-primary">Confirm Adjustment</button>
        </div>
    </form>
</div>

<script>
function previewBookCover(event) {
    const preview = document.getElementById('book-cover-preview');
    const file = event.target.files[0];

    if (!file) {
        preview.removeAttribute('src');
        preview.hidden = true;
        preview.style.display = 'none';
        return;
    }

    preview.src = URL.createObjectURL(file);
    preview.hidden = false;
    preview.style.display = 'block';
}

document.querySelectorAll('.js-edit-book').forEach(button => {
    button.addEventListener('click', () => openEditBook(button.dataset));
});

document.querySelectorAll('.js-adjust-stock').forEach(button => {
    button.addEventListener('click', () => {
        openStockAdjust(button.dataset.isbn, button.dataset.title, Number(button.dataset.stock));
    });
});

document.querySelectorAll('.js-archive-book').forEach(button => {
    button.addEventListener('click', () => {
        openBookArchive(
            button.dataset.isbn,
            button.dataset.title,
            button.dataset.active === '1'
        );
    });
});

document.getElementById('edit-book-photo').addEventListener('change', event => {
    const preview = document.getElementById('edit-book-cover-preview');
    const file = event.target.files[0];
    if (!file) return;
    preview.src = URL.createObjectURL(file);
    preview.hidden = false;
    preview.style.display = 'block';
});

function openEditBook(book) {
    document.getElementById('edit-book-isbn').value = book.isbn || '';
    document.getElementById('edit-book-title').value = book.title || '';
    document.getElementById('edit-book-author').value = book.author || '';
    document.getElementById('edit-book-publisher').value = book.publisher || '';
    document.getElementById('edit-book-price').value = book.price || '0.00';
    document.getElementById('edit-book-low-stock').value = book.lowStock || '0';
    document.getElementById('edit-book-photo').value = '';

    const preview = document.getElementById('edit-book-cover-preview');
    const photoPath = book.photo || '';
    if (photoPath.startsWith('assets/images/books/')) {
        preview.src = <?= json_encode(url('/shopee-simulator/')) ?> + photoPath;
        preview.hidden = false;
        preview.style.display = 'block';
    } else {
        preview.removeAttribute('src');
        preview.hidden = true;
        preview.style.display = 'none';
    }

    openModal('modal-edit-book');
}

function openBookArchive(isbn, title, isActive) {
    document.getElementById('archive-book-isbn').value = isbn;
    document.getElementById('archive-book-action').value = isActive ? 'archive' : 'restore';
    document.getElementById('archive-book-heading').textContent = isActive ? 'Drop Book' : 'Restore Book';
    document.getElementById('archive-book-message').textContent = isActive
        ? 'Archive "' + title + '" from the active inventory and marketplace listings?'
        : 'Restore "' + title + '" to the active inventory and marketplace listings?';
    document.getElementById('archive-book-submit').textContent = isActive ? 'Drop Book' : 'Restore Book';
    document.getElementById('archive-book-submit').classList.toggle('btn-danger', isActive);
    document.getElementById('archive-book-submit').classList.toggle('btn-primary', !isActive);
    openModal('modal-archive-book');
}

function openStockAdjust(isbn, title, currentStock) {
    document.getElementById('adj-sku-id').value = isbn;
    const info = document.getElementById('adj-sku-info');
    info.replaceChildren();
    const name = document.createElement('strong'); name.textContent = title;
    const isbnLine = document.createElement('div'); isbnLine.textContent = 'ISBN: ' + isbn;
    const stockLine = document.createElement('div'); stockLine.textContent = 'Current stock: ' + currentStock;
    info.append(name, isbnLine, stockLine);
    openModal('modal-adjust-stock');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
