<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
require_once __DIR__ . '/config/db.php';
require_auth();

$searchSku  = trim($_GET['q'] ?? '');
$filterType = trim($_GET['type'] ?? '');

$movements = [];
try {
    $pdo = db();
    $sql = "
        SELECT sm.*, b.title, b.author 
        FROM stockmovements sm 
        LEFT JOIN book b ON b.ISBN = sm.ISBN 
        WHERE 1=1
    ";
    $params = [];

    if ($searchSku !== '') {
        $sql .= " AND (sm.ISBN LIKE ? OR b.title LIKE ?)";
        $like = "%$searchSku%";
        $params[] = $like;
        $params[] = $like;
    }

    if ($filterType !== '' && $filterType !== 'All Types') {
        $sql .= " AND sm.type = ?";
        $params[] = strtolower($filterType);
    }

    $sql .= " ORDER BY sm.createdAt DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $movements = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Stock movement error: " . $e->getMessage());
}

$typeStamp = [
    'in'         => 'accent',
    'out'        => 'neutral',
    'order'      => 'success',
    'correction' => 'warning'
];

$pageTitle  = 'Stock Movement — ' . APP_NAME;
$activeNav  = 'stock-movement';
$breadcrumb = 'Stock Movement';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="main-wrapper">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>
    <main class="content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <div>
                <h1 style="margin-bottom:4px;">Stock Movement History</h1>
                <span style="color:var(--ink-faint);font-size:12px;">Traceable stock ledger from <code>bookhub.stockmovements</code></span>
            </div>
        </div>

        <div class="panel">
            <form method="GET" action="<?= url('/stock-movement.php') ?>">
                <div class="toolbar">
                    <div class="toolbar-left">
                        <input type="text" name="q" class="form-control" placeholder="Search ISBN or title..." style="width:220px" value="<?= htmlspecialchars($searchSku) ?>">
                        <select name="type" class="form-control" style="width:160px" onchange="this.form.submit()">
                            <option>All Types</option>
                            <option value="in" <?= $filterType === 'in' ? 'selected' : '' ?>>Stock In (+)</option>
                            <option value="out" <?= $filterType === 'out' ? 'selected' : '' ?>>Stock Out (-)</option>
                            <option value="order" <?= $filterType === 'order' ? 'selected' : '' ?>>Order Fulfillment</option>
                            <option value="correction" <?= $filterType === 'correction' ? 'selected' : '' ?>>Correction</option>
                        </select>
                        <button type="submit" class="btn btn-default btn-sm">Filter</button>
                        <?php if ($searchSku !== '' || $filterType !== ''): ?>
                            <a href="<?= url('/stock-movement.php') ?>" class="btn btn-ghost btn-sm">Clear</a>
                        <?php endif; ?>
                    </div>
                    <div class="toolbar-right">
                        <span style="font-size:12px;color:var(--ink-faint);">Total: <?= count($movements) ?> movements</span>
                    </div>
                </div>
            </form>
            <div class="panel-body">
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Book / ISBN</th>
                            <th>Type</th>
                            <th class="num">Quantity Change</th>
                            <th>Operator / Source</th>
                            <th>Audit Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($movements as $m):
                            $qty   = (int)$m['quantity'];
                            $cls   = $typeStamp[$m['type']] ?? 'neutral';
                            $color = $qty > 0 ? 'var(--success)' : 'var(--danger)';
                        ?>
                        <tr>
                            <td><?= date('d/m/Y H:i', strtotime($m['createdAt'])) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($m['title'] ?: 'Book') ?></strong><br>
                                <span style="font-size:11.5px;color:var(--ink-faint)"><?= htmlspecialchars($m['ISBN']) ?></span>
                            </td>
                            <td><span class="stamp <?= $cls ?>"><?= htmlspecialchars(ucfirst($m['type'])) ?></span></td>
                            <td class="num" style="color:<?= $color ?>;font-weight:600;"><?= ($qty > 0 ? '+' : '') . $qty ?></td>
                            <td><?= htmlspecialchars($m['operator']) ?></td>
                            <td><?= htmlspecialchars($m['note'] ?? '—') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($movements)): ?>
                        <tr><td colspan="6" style="text-align:center;color:var(--ink-faint);padding:32px">No stock movements recorded yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
