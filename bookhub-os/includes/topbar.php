<?php
// $breadcrumb is set by each page (e.g. 'Overview', 'Master List' …)
$breadcrumb = $breadcrumb ?? 'Overview';
$userName   = $_SESSION['user_name'] ?? 'A';
$userInitial = strtoupper(substr($userName, 0, 1));

$activeChannels = 0;
try {
    $activeChannels = (int)db()->query("SELECT COUNT(*) FROM apiconfiguration WHERE LOWER(status) = 'active'")->fetchColumn();
} catch (Exception $e) {}
?>
<header class="topbar">
    <div class="breadcrumb">
        <?= htmlspecialchars(APP_NAME) ?> /
        <span class="breadcrumb-active"><?= htmlspecialchars($breadcrumb) ?></span>
    </div>
    <div class="topbar-right">
        <div class="connection-status"><?= $activeChannels ?> Channel<?= $activeChannels === 1 ? '' : 's' ?> connected</div>
        <div class="avatar" onclick="toggleMenu(event)">
            <?= $userInitial ?>
            <div class="avatar-menu" id="avatar-menu">
                <a href="#" class="avatar-menu-item" onclick="openModal('modal-profile')">Manage Profile</a>
                <a href="<?= url('/logout.php') ?>" class="avatar-menu-item danger">Log out</a>
            </div>
        </div>
    </div>
</header>
