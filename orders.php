<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
require_once __DIR__ . '/config/db.php';
require_auth();

$search       = trim($_GET['q'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

$orders = [];
try {
    $pdo = db();
    $sql = "
        SELECT 
            o.*,
            COALESCE(c.platformName, 'Direct') as channel
        FROM orders o
        LEFT JOIN apiconfiguration c ON c.configID = o.configID
        WHERE 1=1
    ";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (o.externalOrderRef LIKE ? OR o.customerName LIKE ? OR o.contactNo LIKE ?)";
        $like = "%$search%";
        $params = [$like, $like, $like];
    }

    if ($filterStatus !== '' && $filterStatus !== 'All Status') {
        $sql .= " AND LOWER(o.orderStatus) = ?";
        $params[] = strtolower($filterStatus);
    }

    $sql .= " ORDER BY o.orderDate DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Orders error: " . $e->getMessage());
}

$channelDotClass = [
    'Shopee'  => 'shopee',
    'Lazada'  => 'lazada',
    'Website' => 'shopify',
    'Amazon'  => 'amazon'
];

$pageTitle  = 'Orders — ' . APP_NAME;
$activeNav  = 'orders';
$breadcrumb = 'Unified List';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="main-wrapper">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>
    <main class="content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <div>
                <h1 style="margin-bottom:4px;">Unified Orders List</h1>
                <span style="color:var(--ink-faint);font-size:12px;">Aggregated across channels from <code>bookhub.orders</code></span>
            </div>
        </div>

        <div class="panel">
            <form method="GET" action="<?= url('/orders.php') ?>">
                <div class="toolbar">
                    <div class="toolbar-left">
                        <input type="text" name="q" class="form-control" placeholder="Search order ref, customer..." style="width:240px" value="<?= htmlspecialchars($search) ?>">
                        <select name="status" class="form-control" style="width:140px" onchange="this.form.submit()">
                            <option>All Status</option>
                            <?php foreach (['Pending','Processing','Completed','Cancelled','Conflict'] as $s): ?>
                            <option value="<?= strtolower($s) ?>" <?= strtolower($filterStatus) === strtolower($s) ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-default btn-sm">Filter</button>
                        <?php if ($search !== '' || $filterStatus !== ''): ?>
                            <a href="<?= url('/orders.php') ?>" class="btn btn-ghost btn-sm">Clear</a>
                        <?php endif; ?>
                    </div>
                    <div class="toolbar-right">
                        <span style="font-size:12px;color:var(--ink-faint);">Total: <?= count($orders) ?> orders</span>
                    </div>
                </div>
            </form>
            <div class="panel-body">
                <table>
                    <thead>
                        <tr>
                            <th>Order No.</th>
                            <th>Channel</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Order Time</th>
                            <th class="num">Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order):
                            $dot = $channelDotClass[$order['channel']] ?? 'shopify';
                        ?>
                        <tr onclick="openDrawer(<?= $order['orderID'] ?>)">
                            <td class="fraunces"><strong><?= htmlspecialchars($order['externalOrderRef'] ?: ('#' . $order['orderID'])) ?></strong></td>
                            <td><span class="channel-badge"><span class="dot <?= $dot ?>"></span> <?= htmlspecialchars($order['channel']) ?></span></td>
                            <td><?= htmlspecialchars($order['customerName'] ?: 'Guest') ?></td>
                            <td style="color:var(--ink-soft);font-size:12px;"><?= htmlspecialchars($order['contactNo'] ?: '—') ?></td>
                            <td><?= date('d M, h:i A', strtotime($order['orderDate'])) ?></td>
                            <td class="num">RM <?= number_format((float)$order['totalAmount'], 2) ?></td>
                            <td><?= order_stamp($order['orderStatus']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?>
                        <tr><td colspan="7" style="text-align:center;color:var(--ink-faint);padding:32px">No orders found in database.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
