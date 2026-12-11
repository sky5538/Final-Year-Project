<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
require_once __DIR__ . '/config/db.php';
require_admin();

$today = date('Y-m-d');
$from = $_GET['from'] ?? date('Y-m-d', strtotime('-6 days'));
$to = $_GET['to'] ?? $today;

foreach ([$from, $to] as $date) {
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
        http_response_code(400);
        exit('Invalid report date.');
    }
}

if ($from > $to) {
    http_response_code(400);
    exit('The start date must be before the end date.');
}

$pdo = db();

$salesQuery = $pdo->prepare(
    "SELECT c.platformName AS channel,
            COUNT(o.orderID) AS orderCount,
            COALESCE(SUM(o.totalAmount), 0) AS revenue
     FROM apiconfiguration c
     LEFT JOIN orders o
        ON o.configID = c.configID
       AND DATE(o.orderDate) BETWEEN ? AND ?
       AND o.orderStatus NOT IN ('Cancelled', 'Conflict')
     GROUP BY c.configID, c.platformName
     ORDER BY revenue DESC, c.platformName ASC"
);
$salesQuery->execute([$from, $to]);
$sales = $salesQuery->fetchAll();

$inventoryQuery = $pdo->query(
    "SELECT COUNT(*) AS totalBooks,
            COALESCE(SUM(CASE WHEN stockQuantity = 0 THEN 1 ELSE 0 END), 0) AS outOfStock,
            COALESCE(SUM(CASE WHEN stockQuantity > 0 AND stockQuantity <= lowStock THEN 1 ELSE 0 END), 0) AS lowStock,
            COALESCE(SUM(CASE WHEN stockQuantity > lowStock THEN 1 ELSE 0 END), 0) AS inStock
     FROM book WHERE isActive=1"
);
$inventory = $inventoryQuery->fetch() ?: [
    'totalBooks' => 0,
    'outOfStock' => 0,
    'lowStock' => 0,
    'inStock' => 0,
];

$inventoryTotal = (int) $inventory['totalBooks'];
$inStockShare = $inventoryTotal > 0 ? (int) round((int) $inventory['inStock'] / $inventoryTotal * 100) : 0;
$lowStockShare = $inventoryTotal > 0 ? (int) round((int) $inventory['lowStock'] / $inventoryTotal * 100) : 0;
$outOfStockShare = max(0, 100 - $inStockShare - $lowStockShare);

$slowQuery = $pdo->prepare(
    "SELECT b.ISBN,
            b.title,
            b.author,
            b.stockQuantity,
            COALESCE(SUM(CASE WHEN o.orderID IS NOT NULL THEN oi.quantity ELSE 0 END), 0) AS unitsSold
     FROM book b
     LEFT JOIN orderitems oi ON oi.ISBN = b.ISBN
     LEFT JOIN orders o
        ON o.orderID = oi.orderID
       AND DATE(o.orderDate) BETWEEN ? AND ?
       AND o.orderStatus NOT IN ('Cancelled', 'Conflict')
     WHERE b.isActive=1
     GROUP BY b.ISBN, b.title, b.author, b.stockQuantity
     ORDER BY unitsSold ASC, b.title ASC"
);
$slowQuery->execute([$from, $to]);
$slow = $slowQuery->fetchAll();

$topBooks = array_slice(array_reverse($slow), 0, 8);
$totalOrders = array_sum(array_map(static fn(array $row): int => (int) $row['orderCount'], $sales));
$totalRevenue = array_sum(array_map(static fn(array $row): float => (float) $row['revenue'], $sales));
$totalUnitsSold = array_sum(array_map(static fn(array $row): int => (int) $row['unitsSold'], $slow));
$maxRevenue = max(0.01, ...array_map(static fn(array $row): float => (float) $row['revenue'], $sales));
$maxUnitsSold = max(1, ...array_map(static fn(array $row): int => (int) $row['unitsSold'], $topBooks));

if (isset($_GET['export'])) {
    $kind = $_GET['export'];
    if (!in_array($kind, ['sales', 'slow'], true)) {
        http_response_code(400);
        exit('Unknown report export.');
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="bookhub-' . $kind . '-' . $from . '-' . $to . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['sep=,']);

    if ($kind === 'sales') {
        fputcsv($output, ['Channel', 'Orders', 'Revenue (RM)']);
        foreach ($sales as $row) {
            fputcsv($output, [$row['channel'], $row['orderCount'], $row['revenue']]);
        }
    } else {
        fputcsv($output, ['ISBN', 'Title', 'Author', 'Stock', 'Units sold']);
        foreach ($slow as $row) {
            fputcsv($output, [$row['ISBN'], $row['title'], $row['author'], $row['stockQuantity'], $row['unitsSold']]);
        }
    }

    fclose($output);
    exit;
}

$pageTitle = 'Reports — ' . APP_NAME;
$activeNav = 'reports';
$breadcrumb = 'Reports';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<style>
    .report-heading { display:flex; justify-content:space-between; align-items:flex-end; gap:20px; margin-bottom:20px; }
    .report-heading h1 { margin:0 0 5px; }
    .report-subtitle { margin:0; color:var(--ink-soft); }
    .report-filter { margin-bottom:20px; }
    .report-filter .toolbar { padding:16px 20px; }
    .report-filter .toolbar-left { align-items:flex-end; }
    .report-metrics { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; margin-bottom:20px; }
    .report-metric { background:var(--surface); border:1px solid var(--line); padding:18px 20px; min-width:0; }
    .report-metric-label { color:var(--ink-soft); font-size:12px; margin-bottom:9px; }
    .report-metric-value { font-family:'Fraunces',serif; font-size:25px; line-height:1.2; color:var(--ink); }
    .report-metric-note { margin-top:6px; color:var(--ink-faint); font-size:11px; }
    .report-chart-grid { display:grid; grid-template-columns:minmax(0,1.2fr) minmax(300px,.8fr); gap:20px; align-items:stretch; }
    .report-panel { min-width:0; }
    .report-panel .panel-body { padding:20px 24px; }
    .report-chart-caption { margin:5px 0 20px; color:var(--ink-faint); font-size:12px; }
    .bar-chart { display:flex; flex-direction:column; gap:18px; }
    .bar-row { display:grid; grid-template-columns:minmax(90px,145px) minmax(50px,1fr) auto; gap:12px; align-items:center; }
    .bar-label { min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:var(--ink-soft); }
    .bar-track { height:12px; background:var(--bg); border-radius:8px; overflow:hidden; }
    .bar-fill { display:block; height:100%; min-width:0; border-radius:8px; background:var(--accent); }
    .bar-fill.channel-0 { background:#C1502E; }
    .bar-fill.channel-1 { background:#6A3FA0; }
    .bar-fill.channel-2 { background:#5B8A3A; }
    .bar-fill.channel-3 { background:#7A5A12; }
    .bar-value { text-align:right; white-space:nowrap; font-variant-numeric:tabular-nums; color:var(--ink); font-weight:600; }
    .bar-meta { display:block; color:var(--ink-faint); font-size:11px; font-weight:400; margin-top:3px; }
    .report-empty { padding:28px 12px; text-align:center; color:var(--ink-faint); background:var(--bg); }
    .inventory-chart { display:flex; align-items:center; justify-content:center; gap:24px; min-height:190px; }
    .inventory-donut { width:148px; height:148px; flex:0 0 148px; border-radius:50%; position:relative; }
    .inventory-donut::before { content:''; position:absolute; inset:22px; border-radius:50%; background:var(--surface); }
    .inventory-donut-center { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; z-index:1; }
    .inventory-donut-center strong { font-family:'Fraunces',serif; font-size:24px; }
    .inventory-donut-center span { color:var(--ink-faint); font-size:11px; }
    .inventory-legend { display:flex; flex-direction:column; gap:12px; }
    .legend-item { display:grid; grid-template-columns:10px 1fr auto; align-items:center; gap:8px; color:var(--ink-soft); }
    .legend-dot { width:9px; height:9px; border-radius:50%; }
    .legend-value { color:var(--ink); font-weight:600; font-variant-numeric:tabular-nums; }
    .report-table { overflow-x:auto; }
    .report-table table { min-width:650px; }
    .report-table td:first-child { white-space:nowrap; }
    @media (max-width:1050px) {
        .report-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .report-chart-grid { grid-template-columns:1fr; }
    }
    @media (max-width:600px) {
        .report-heading { align-items:flex-start; flex-direction:column; }
        .report-metrics { gap:10px; }
        .report-metric { padding:14px; }
        .report-metric-value { font-size:21px; }
        .report-panel .panel-body { padding:16px; }
        .bar-row { grid-template-columns:minmax(72px,105px) minmax(36px,1fr) auto; gap:8px; }
        .inventory-chart { gap:14px; }
        .inventory-donut { width:124px; height:124px; flex-basis:124px; }
        .inventory-donut::before { inset:19px; }
    }
</style>

<div class="main-wrapper">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>
    <main class="content">
        <div class="report-heading">
            <div>
                <h1>Reports</h1>
                <p class="report-subtitle">Visual overview from BookHub database records.</p>
            </div>
        </div>

        <section class="panel report-filter" aria-label="Report date range">
            <form method="get" action="<?= url('/reports.php') ?>" class="toolbar">
                <div class="toolbar-left">
                    <label>From <input class="form-control" type="date" name="from" value="<?= escape_html($from) ?>" required></label>
                    <label>To <input class="form-control" type="date" name="to" value="<?= escape_html($to) ?>" required></label>
                    <button class="btn btn-primary btn-sm">Generate report</button>
                </div>
            </form>
        </section>

        <section class="report-metrics" aria-label="Selected period summary">
            <article class="report-metric">
                <div class="report-metric-label">Net sales revenue</div>
                <div class="report-metric-value">RM <?= number_format($totalRevenue, 2) ?></div>
                <div class="report-metric-note">Cancelled and conflict orders excluded</div>
            </article>
            <article class="report-metric">
                <div class="report-metric-label">Valid orders</div>
                <div class="report-metric-value"><?= number_format($totalOrders) ?></div>
                <div class="report-metric-note">Across all configured channels</div>
            </article>
            <article class="report-metric">
                <div class="report-metric-label">Units sold</div>
                <div class="report-metric-value"><?= number_format($totalUnitsSold) ?></div>
                <div class="report-metric-note">For the selected date range</div>
            </article>
            <article class="report-metric">
                <div class="report-metric-label">Books in catalogue</div>
                <div class="report-metric-value"><?= number_format($inventoryTotal) ?></div>
                <div class="report-metric-note">Current inventory status</div>
            </article>
        </section>

        <section class="report-chart-grid" aria-label="Sales and inventory charts">
            <article class="panel report-panel">
                <div class="panel-header">
                    <div>
                        <h2>Revenue by channel</h2>
                        <div class="report-chart-caption">Sales between <?= escape_html($from) ?> and <?= escape_html($to) ?></div>
                    </div>
                    <a class="btn btn-default btn-sm" href="?from=<?= rawurlencode($from) ?>&amp;to=<?= rawurlencode($to) ?>&amp;export=sales">Export CSV</a>
                </div>
                <div class="panel-body">
                    <?php if ($sales): ?>
                        <div class="bar-chart" role="img" aria-label="Revenue by sales channel">
                            <?php foreach ($sales as $index => $row): ?>
                                <?php $revenue = (float) $row['revenue']; $width = $revenue > 0 ? min(100, $revenue / $maxRevenue * 100) : 0; ?>
                                <div class="bar-row">
                                    <div class="bar-label" title="<?= escape_html($row['channel']) ?>"><?= escape_html($row['channel']) ?></div>
                                    <div class="bar-track"><span class="bar-fill channel-<?= $index % 4 ?>" style="width:<?= number_format($width, 2, '.', '') ?>%"></span></div>
                                    <div class="bar-value">RM <?= number_format($revenue, 2) ?><span class="bar-meta"><?= number_format((int) $row['orderCount']) ?> orders</span></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="report-empty">No sales channels are configured yet.</div>
                    <?php endif; ?>
                </div>
            </article>

            <article class="panel report-panel">
                <div class="panel-header">
                    <div>
                        <h2>Current inventory</h2>
                        <div class="report-chart-caption">Grouped by each book's low-stock threshold</div>
                    </div>
                </div>
                <div class="panel-body">
                    <?php if ($inventoryTotal > 0): ?>
                        <div class="inventory-chart">
                            <div class="inventory-donut" role="img" aria-label="Inventory status: <?= number_format((int) $inventory['inStock']) ?> in stock, <?= number_format((int) $inventory['lowStock']) ?> low stock, <?= number_format((int) $inventory['outOfStock']) ?> out of stock" style="background:conic-gradient(var(--success) 0 <?= $inStockShare ?>%, var(--warning) <?= $inStockShare ?>% <?= $inStockShare + $lowStockShare ?>%, var(--danger) <?= $inStockShare + $lowStockShare ?>% 100%)">
                                <div class="inventory-donut-center"><strong><?= number_format($inventoryTotal) ?></strong><span>book titles</span></div>
                            </div>
                            <div class="inventory-legend">
                                <div class="legend-item"><span class="legend-dot" style="background:var(--success)"></span><span>In stock</span><span class="legend-value"><?= number_format((int) $inventory['inStock']) ?></span></div>
                                <div class="legend-item"><span class="legend-dot" style="background:var(--warning)"></span><span>Low stock</span><span class="legend-value"><?= number_format((int) $inventory['lowStock']) ?></span></div>
                                <div class="legend-item"><span class="legend-dot" style="background:var(--danger)"></span><span>Out of stock</span><span class="legend-value"><?= number_format((int) $inventory['outOfStock']) ?></span></div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="report-empty">No books are in the catalogue.</div>
                    <?php endif; ?>
                </div>
            </article>

            <article class="panel report-panel">
                <div class="panel-header">
                    <div>
                        <h2>Top selling books</h2>
                        <div class="report-chart-caption">Units sold between <?= escape_html($from) ?> and <?= escape_html($to) ?></div>
                    </div>
                </div>
                <div class="panel-body">
                    <?php if ($topBooks): ?>
                        <div class="bar-chart" role="img" aria-label="Top selling books by units sold">
                            <?php foreach ($topBooks as $row): ?>
                                <?php $unitsSold = (int) $row['unitsSold']; $width = $unitsSold > 0 ? min(100, $unitsSold / $maxUnitsSold * 100) : 0; ?>
                                <div class="bar-row">
                                    <div class="bar-label" title="<?= escape_html($row['title']) ?>"><?= escape_html($row['title']) ?></div>
                                    <div class="bar-track"><span class="bar-fill" style="width:<?= number_format($width, 2, '.', '') ?>%"></span></div>
                                    <div class="bar-value"><?= number_format($unitsSold) ?><span class="bar-meta">units</span></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="report-empty">No books are in the catalogue.</div>
                    <?php endif; ?>
                </div>
            </article>

            <article class="panel report-panel">
                <div class="panel-header">
                    <div>
                        <h2>Slow-moving inventory</h2>
                        <div class="report-chart-caption">Books with the fewest valid sales in this period</div>
                    </div>
                    <a class="btn btn-default btn-sm" href="?from=<?= rawurlencode($from) ?>&amp;to=<?= rawurlencode($to) ?>&amp;export=slow">Export CSV</a>
                </div>
                <div class="panel-body report-table">
                    <table>
                        <thead><tr><th>ISBN</th><th>Title / Author</th><th class="num">Current stock</th><th class="num">Units sold</th></tr></thead>
                        <tbody>
                            <?php foreach (array_slice($slow, 0, 8) as $row): ?>
                                <tr>
                                    <td><?= escape_html($row['ISBN']) ?></td>
                                    <td><strong><?= escape_html($row['title']) ?></strong><br><small><?= escape_html($row['author']) ?></small></td>
                                    <td class="num"><?= number_format((int) $row['stockQuantity']) ?></td>
                                    <td class="num"><?= number_format((int) $row['unitsSold']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$slow): ?><tr><td colspan="4" class="empty-state">No books found in the database.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    </main>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
