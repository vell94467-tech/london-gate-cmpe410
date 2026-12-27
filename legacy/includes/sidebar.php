<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));

$menuItems = [
    ['url' => APP_URL . '/admin/dashboard.php', 'icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard', 'page' => 'dashboard.php', 'dir' => 'admin'],
    ['url' => APP_URL . '/admin/tickets/list.php', 'icon' => 'fas fa-plane', 'label' => 'Tickets', 'dir' => 'tickets'],
    ['url' => APP_URL . '/admin/visa_admin.php', 'icon' => 'fas fa-passport', 'label' => 'Visa Manager', 'page' => 'visa_admin.php', 'dir' => 'admin'],
    ['url' => APP_URL . '/admin/visas/services.php', 'icon' => 'fas fa-list', 'label' => 'Visa Services (Old)', 'dir' => 'visas'],
    ['url' => APP_URL . '/admin/visa_applications/list.php', 'icon' => 'fas fa-file-signature', 'label' => 'Visa Applications', 'dir' => 'visa_applications'],
    ['url' => APP_URL . '/admin/hotels/list.php', 'icon' => 'fas fa-hotel', 'label' => 'Hotels', 'dir' => 'hotels'],
    ['url' => APP_URL . '/admin/transfers/list.php', 'icon' => 'fas fa-shuttle-van', 'label' => 'Transfers', 'dir' => 'transfers'],
    ['url' => APP_URL . '/admin/travel_groups/list.php', 'icon' => 'fas fa-users-rectangle', 'label' => 'Travel Groups', 'dir' => 'travel_groups'],
    ['url' => APP_URL . '/admin/customers/list.php', 'icon' => 'fas fa-users', 'label' => 'Customers', 'dir' => 'customers'],
    ['url' => APP_URL . '/admin/suppliers/list.php', 'icon' => 'fas fa-building', 'label' => 'Suppliers', 'dir' => 'suppliers'],
    ['url' => APP_URL . '/admin/payments/list.php', 'icon' => 'fas fa-credit-card', 'label' => 'Payments', 'dir' => 'payments'],
    ['url' => APP_URL . '/admin/expenses/list.php', 'icon' => 'fas fa-money-bill-wave', 'label' => 'Expenses', 'dir' => 'expenses'],
    ['url' => APP_URL . '/admin/invoices/create.php', 'icon' => 'fas fa-file-invoice', 'label' => 'Invoices', 'dir' => 'invoices'],
    ['url' => APP_URL . '/admin/capital/investments.php', 'icon' => 'fas fa-university', 'label' => 'Capital', 'dir' => 'capital'],
    ['url' => APP_URL . '/admin/reports/monthly.php', 'icon' => 'fas fa-chart-bar', 'label' => 'Reports', 'dir' => 'reports'],
    ['url' => APP_URL . '/admin/currency/index.php', 'icon' => 'fas fa-coins', 'label' => 'Currency', 'dir' => 'currency'],
    ['url' => APP_URL . '/admin/reminders/unpaid.php', 'icon' => 'fas fa-bell', 'label' => 'Reminders', 'dir' => 'reminders'],
];
?>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-plane-departure"></i>
        <span><?= APP_NAME ?></span>
    </div>
    <div class="sidebar-user">
        <div class="user-avatar"><i class="fas fa-user-circle"></i></div>
        <div class="user-info">
            <span class="user-name"><?= lg_sanitize($_SESSION['full_name'] ?? 'Admin') ?></span>
            <span class="user-role"><?= lg_sanitize($_SESSION['role'] ?? 'admin') ?></span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <ul>
            <?php foreach ($menuItems as $item): ?>
                <?php $isActive = ($currentDir === $item['dir']) || (isset($item['page']) && $currentPage === $item['page']); ?>
                <li class="<?= $isActive ? 'active' : '' ?>">
                    <a href="<?= $item['url'] ?>">
                        <i class="<?= $item['icon'] ?>"></i>
                        <span><?= $item['label'] ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <a href="<?= APP_URL ?>/admin/logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
        </a>
    </div>
</aside>
