<?php
// $activeNav is set by each page (e.g. 'dashboard', 'inventory', 'orders' …)
$activeNav = $activeNav ?? '';

function navLink(string $href, string $label, string $key, string $active, string $extra = ''): string {
    $cls = ($active === $key) ? 'nav-item active' : 'nav-item';
    $cls .= $extra ? " $extra" : '';
    return '<a href="' . $href . '" class="' . $cls . '">' . $label . '</a>';
}
?>
<aside class="sidebar">
    <a href="<?= url('/dashboard.php') ?>" class="sidebar-brand"><?= APP_NAME ?></a>

    <?= navLink(url('/dashboard.php'), '📊 Overview', 'dashboard', $activeNav) ?>

    <div class="nav-group-title">Inventory</div>
    <?= navLink(url('/inventory.php'),       'Master list',    'inventory',       $activeNav, 'indented') ?>
    <?= navLink(url('/stock-movement.php'),  'Stock movement', 'stock-movement',  $activeNav, 'indented') ?>

    <div class="nav-group-title">Orders</div>
    <?= navLink(url('/orders.php'),    'Unified list', 'orders',    $activeNav, 'indented') ?>
    <?= navLink(url('/conflicts.php'), 'Conflict log', 'conflicts', $activeNav, 'indented') ?>

    <?php if (in_array(strtolower((string)($_SESSION['user_role'] ?? '')), ['admin','owner'], true)): ?>
        <div class="nav-group-title">System</div>
        <?= navLink(url('/reports.php'),  '📈 Reports',         'reports',  $activeNav) ?>
        <?= navLink(url('/settings.php'), '⚙️ API & Settings', 'settings', $activeNav) ?>
    <?php endif; ?>
</aside>
