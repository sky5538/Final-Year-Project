<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
require_once __DIR__ . '/config/db.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id=(int)($_POST['logID']??0);$status=trim((string)($_POST['status']??''));$notes=trim((string)($_POST['resolutionNotes']??''));
    if($id<1||!in_array($status,['Investigating','Resolved','Dismissed'],true)){http_response_code(400);exit('Invalid conflict update.');}
    $stmt=db()->prepare("UPDATE conflictlogs SET status=?,resolutionNotes=?,resolvedAt=IF(?='Resolved',NOW(),NULL) WHERE logID=?");$stmt->execute([$status,$notes,$status,$id]);
    redirect('/conflicts.php');
}

$conflicts = [];
try {
    $pdo = db();
    $stmt = $pdo->query("
        SELECT 
            cl.*,
            b.title as book_title,
            o.externalOrderRef,
            c.platformName as channel
        FROM conflictlogs cl
        LEFT JOIN book b ON b.ISBN = cl.ISBN
        LEFT JOIN orders o ON o.orderID = cl.orderID
        LEFT JOIN apiconfiguration c ON c.configID = cl.configID
        ORDER BY cl.timestamp DESC
    ");
    $conflicts = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Conflicts error: " . $e->getMessage());
}

$pageTitle  = 'Conflict Log — ' . APP_NAME;
$activeNav  = 'conflicts';
$breadcrumb = 'Conflict Log';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>
<div class="main-wrapper">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>
    <main class="content">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
            <div>
                <h1 style="margin-bottom:4px;">Concurrency Conflict Log</h1>
                <span style="color:var(--ink-faint);font-size:12px;">Audit trail of race conditions from <code>bookhub.conflictlogs</code></span>
            </div>
        </div>

        <div class="panel">
            <div class="panel-body">
                <table>
                    <thead>
                        <tr>
                            <th>Conflict ID</th>
                            <th>Order / Ref</th>
                            <th>Book / ISBN</th>
                            <th>Channel</th>
                            <th>Conflict Type</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Detected At</th>
                            <th>Review</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($conflicts as $c): ?>
                        <tr onclick="<?= $c['orderID'] ? 'openDrawer(' . (int)$c['orderID'] . ')' : '' ?>">
                            <td class="fraunces"><strong>CF-<?= str_pad($c['logID'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                            <td><?= htmlspecialchars($c['externalOrderRef'] ?: ('#' . $c['orderID'])) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($c['book_title'] ?: 'Book') ?></strong><br>
                                <span style="font-size:11.5px;color:var(--ink-faint);"><?= htmlspecialchars($c['ISBN'] ?: '—') ?></span>
                            </td>
                            <td><?= htmlspecialchars($c['channel'] ?: 'Multi-channel') ?></td>
                            <td><span style="font-weight:500;color:var(--danger);"><?= htmlspecialchars($c['conflictType']) ?></span></td>
                            <td style="max-width:260px;font-size:12px;color:var(--ink-soft);"><?= htmlspecialchars($c['description'] ?: '—') ?></td>
                            <td>
                                <span class="stamp <?= strtolower($c['status']) === 'open' ? 'danger' : 'success' ?>">
                                    <?= htmlspecialchars($c['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d M H:i', strtotime($c['timestamp'])) ?></td>
                            <td onclick="event.stopPropagation()">
                                <?php if (!in_array($c['status'], ['Resolved','Dismissed'], true)): ?>
                                <form method="post" action="<?= url('/conflicts.php') ?>" class="conflict-review-form">
                                    <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                                    <input type="hidden" name="logID" value="<?= (int)$c['logID'] ?>">
                                    <select name="status" class="form-control">
                                        <option value="Investigating" <?= $c['status']==='Investigating'?'selected':'' ?>>Investigating</option>
                                        <option value="Resolved">Resolved</option>
                                        <option value="Dismissed">Dismissed</option>
                                    </select>
                                    <input name="resolutionNotes" class="form-control" maxlength="2000" placeholder="Review note" value="<?= escape_html($c['resolutionNotes'] ?? '') ?>">
                                    <button class="btn btn-primary btn-sm">Save</button>
                                </form>
                                <?php else: ?>
                                    <span><?= escape_html($c['resolutionNotes'] ?? '') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($conflicts)): ?>
                        <tr><td colspan="9" style="text-align:center;color:var(--ink-faint);padding:32px">No concurrency conflicts recorded.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
