<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
require_once __DIR__ . '/config/db.php';
require_auth();

// ── Fetch live data from bookhub database ──────────────────────────────
$todayOrders    = 0;
$pendingOrders  = 0;
$inventoryValue = '0.00';
$lowStockCount  = 0;
$channelPerf    = [];
$lowStockSkus   = [];
$recentActivity = [];

try {
    $pdo = db();

    // 1. Today's orders
    $todayStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(orderDate) = CURDATE()");
    $todayOrders = (int)$todayStmt->fetchColumn();

    // 2. Pending orders
    $pendingStmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE LOWER(orderStatus) = 'pending'");
    $pendingOrders = (int)$pendingStmt->fetchColumn();

    // 3. Total inventory value from book table
    $valStmt = $pdo->query("SELECT COALESCE(SUM(stockQuantity * price), 0) FROM book WHERE isActive=1");
    $inventoryValue = number_format((float)$valStmt->fetchColumn(), 2);

    // 4. Low stock count from book table
    $lowStmt = $pdo->query("SELECT COUNT(*) FROM book WHERE isActive=1 AND stockQuantity <= lowStock");
    $lowStockCount = (int)$lowStmt->fetchColumn();

    // 5. Channel performance from apiconfiguration & orders
    $chanStmt = $pdo->query("
        SELECT 
            c.platformName as channel,
            COUNT(o.orderID) as orders,
            COALESCE(SUM(o.totalAmount), 0) as revenue,
            c.status as sync_status
        FROM apiconfiguration c
        LEFT JOIN orders o ON o.configID = c.configID
        GROUP BY c.configID, c.platformName, c.status
    ");
    $channelPerf = $chanStmt->fetchAll();

    // 6. Low stock books
    $lowBooksStmt = $pdo->query("
        SELECT ISBN, title, stockQuantity as stock, lowStock
        FROM book
        WHERE isActive=1 AND stockQuantity <= lowStock
        ORDER BY stockQuantity ASC
        LIMIT 5
    ");
    $lowStockSkus = $lowBooksStmt->fetchAll();

    // 7. Recent activity from conflictlogs and stockmovements
    $actStmt = $pdo->query("
        SELECT 
            'conflict' as kind,
            cl.timestamp as event_time,
            cl.conflictType as title,
            CONCAT('Order #', COALESCE(o.externalOrderRef, cl.orderID), ' - ', cl.description) as details,
            'danger' as badge_type
        FROM conflictlogs cl
        LEFT JOIN orders o ON o.orderID = cl.orderID
        UNION ALL
        SELECT 
            'stock' as kind,
            sm.createdAt as event_time,
            CONCAT('Stock ', sm.type) as title,
            CONCAT(b.title, ' (', IF(sm.quantity > 0, '+', ''), sm.quantity, ') by ', sm.operator) as details,
            IF(sm.type = 'in', 'accent', IF(sm.type = 'correction', 'warning', 'success')) as badge_type
        FROM stockmovements sm
        LEFT JOIN book b ON b.ISBN = sm.ISBN
        ORDER BY event_time DESC
        LIMIT 6
    ");
    $recentActivity = $actStmt->fetchAll();

} catch (Exception $e) {
    // If any error, show message
    error_log("Dashboard query error: " . $e->getMessage());
}

$channelDotClass = [
    'Shopee'  => 'shopee',
    'Lazada'  => 'lazada',
    'Website' => 'shopify',
    'Amazon'  => 'amazon'
];

$pageTitle  = 'Overview — ' . APP_NAME;
$activeNav  = 'dashboard';
$breadcrumb = 'Overview';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="main-wrapper">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="content">
        <h1>Overview</h1>

        <!-- Metric Tiles -->
        <div class="metric-row ruled-paper">
            <div class="metric-tile">
                <div class="metric-title">Orders Today</div>
                <div class="metric-value"><?= $todayOrders ?></div>
                <div class="metric-delta delta-up">Live from database</div>
            </div>
            <div class="metric-tile">
                <div class="metric-title">Pending Orders</div>
                <div class="metric-value"><?= $pendingOrders ?></div>
                <div class="metric-delta" style="color:var(--warning)">Needs processing</div>
            </div>
            <div class="metric-tile">
                <div class="metric-title">Total Inventory Value</div>
                <div class="metric-value">RM <?= $inventoryValue ?></div>
                <div class="metric-delta delta-up">Calculated from books</div>
            </div>
            <div class="metric-tile">
                <div class="metric-title">Low-Stock Alerts</div>
                <div class="metric-value"><?= $lowStockCount ?></div>
                <div class="metric-delta delta-down"><?= $lowStockCount > 0 ? 'Action required' : 'Stock healthy' ?></div>
            </div>
        </div>

        <div class="grid-layout">
            <!-- Channel Performance -->
            <div class="panel">
                <div class="panel-header"><h2>Channel Performance</h2></div>
                <div class="panel-body">
                    <table>
                        <thead>
                            <tr><th>Channel</th><th class="num">Orders</th><th class="num">Revenue</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($channelPerf)): ?>
                                <tr><td colspan="4" style="text-align:center;color:var(--ink-faint);padding:24px;">No channels found in apiconfiguration.</td></tr>
                            <?php else: ?>
                                <?php foreach ($channelPerf as $ch): ?>
                                <?php $dot = $channelDotClass[$ch['channel']] ?? 'shopify'; ?>
                                <tr>
                                    <td><span class="channel-badge"><span class="dot <?= $dot ?>"></span> <?= htmlspecialchars($ch['channel']) ?></span></td>
                                    <td class="num"><?= (int)$ch['orders'] ?></td>
                                    <td class="num">RM <?= number_format((float)$ch['revenue'], 2) ?></td>
                                    <td>
                                        <span class="stamp <?= strtolower($ch['sync_status']) === 'active' ? 'success' : 'warning' ?>">
                                            <?= htmlspecialchars(ucfirst($ch['sync_status'] ?: 'Normal')) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div>
                <!-- Low Stock Alerts -->
                <div class="panel">
                    <div class="panel-header">
                        <h2>Low Stock Alerts</h2>
                        <a href="<?= url('/inventory.php') ?>" class="btn btn-ghost btn-sm">View all</a>
                    </div>
                    <div class="panel-body">
                        <table>
                            <tbody>
                                <?php if (empty($lowStockSkus)): ?>
                                    <tr><td colspan="3" style="text-align:center;color:var(--ink-faint);padding:16px;">All book stocks are sufficient.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($lowStockSkus as $sku): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($sku['title']) ?></strong><br>
                                            <span style="font-size:11px;color:var(--ink-faint)"><?= htmlspecialchars($sku['ISBN']) ?></span>
                                        </td>
                                        <td class="num" style="color:var(--danger)"><?= (int)$sku['stock'] ?> left</td>
                                        <td><?= stock_stamp((int)$sku['stock'], (int)$sku['lowStock']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="panel">
                    <div class="panel-header"><h2>Recent Activity &amp; Logs</h2></div>
                    <div class="panel-body padded" style="font-size:12.5px;line-height:1.6;">
                        <?php if (empty($recentActivity)): ?>
                            <p style="color:var(--ink-faint)">No recent activities logged yet.</p>
                        <?php else: ?>
                            <?php foreach ($recentActivity as $act): ?>
                            <div style="margin-bottom:12px;">
                                <span style="color:var(--ink-faint)"><?= date('h:i A', strtotime($act['event_time'])) ?></span> •
                                <span class="stamp <?= htmlspecialchars($act['badge_type']) ?>">
                                    <?= htmlspecialchars($act['title']) ?>
                                </span>
                                <?= htmlspecialchars($act['details']) ?>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
