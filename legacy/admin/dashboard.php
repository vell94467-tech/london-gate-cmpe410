<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
lg_requireLogin();

$pageTitle = 'Dashboard';
$stats = lg_getDashboardStats();
$reminders = lg_getUnpaidReminders();
$reminderCount = count($reminders['tickets']) + count($reminders['visas']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= APP_NAME ?> Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-bar">
            <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
            <h1>Dashboard</h1>
            <div class="top-bar-right">
                <a href="<?= APP_URL ?>/admin/reminders/unpaid.php" title="Reminders">
                    <i class="fas fa-bell"></i>
                    <?php if ($reminderCount > 0): ?>
                        <span class="notification-badge"><?= $reminderCount ?></span>
                    <?php endif; ?>
                </a>
                <span>Welcome, <?= lg_sanitize($_SESSION['full_name']) ?></span>
            </div>
        </div>

        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-plane"></i></div>
                    <div class="stat-info">
                        <h3><?= $stats['total_tickets'] ?></h3>
                        <p>Total Tickets</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-passport"></i></div>
                    <div class="stat-info">
                        <h3><?= $stats['total_visas'] ?></h3>
                        <p>Total Visas</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-hotel"></i></div>
                    <div class="stat-info">
                        <h3><?= $stats['total_hotels'] ?></h3>
                        <p>Total Hotels</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <h3><?= $stats['total_customers'] ?></h3>
                        <p>Customers</p>
                    </div>
                </div>
            </div>

            <!-- Financial Cards -->
            <div class="stats-cards">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-dollar-sign"></i></div>
                    <div class="stat-info">
                        <h3><?= lg_formatMoney($stats['monthly_revenue']) ?></h3>
                        <p>Monthly Revenue</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-info">
                        <h3><?= lg_formatMoney($stats['monthly_profit']) ?></h3>
                        <p>Monthly Profit</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-money-bill-wave"></i></div>
                    <div class="stat-info">
                        <h3><?= lg_formatMoney($stats['monthly_expenses']) ?></h3>
                        <p>Monthly Expenses</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon teal"><i class="fas fa-calculator"></i></div>
                    <div class="stat-info">
                        <h3><?= lg_formatMoney($stats['net_profit']) ?></h3>
                        <p>Net Profit</p>
                    </div>
                </div>
            </div>

            <!-- Unpaid Cards -->
            <div class="stats-cards">
                <a href="<?= APP_URL ?>/admin/tickets/list.php?status=unpaid" style="text-decoration:none;">
                    <div class="stat-card" style="border-left:4px solid #e74c3c;">
                        <div class="stat-icon red"><i class="fas fa-plane-slash"></i></div>
                        <div class="stat-info">
                            <h3><?= $stats['unpaid_tickets'] ?></h3>
                            <p>Unpaid Tickets</p>
                        </div>
                    </div>
                </a>
                <a href="<?= APP_URL ?>/admin/visas/list.php?status=unpaid" style="text-decoration:none;">
                    <div class="stat-card" style="border-left:4px solid #e67e22;">
                        <div class="stat-icon orange"><i class="fas fa-passport"></i></div>
                        <div class="stat-info">
                            <h3><?= $stats['unpaid_visas'] ?></h3>
                            <p>Unpaid Visas</p>
                        </div>
                    </div>
                </a>
                <?php
                $db = lg_getDB();
                $unpaid_hotels = $db->query("SELECT COUNT(*) FROM hotels WHERE payment_status='unpaid'")->fetchColumn();
                ?>
                <a href="<?= APP_URL ?>/admin/hotels/list.php" style="text-decoration:none;">
                    <div class="stat-card" style="border-left:4px solid #8e44ad;">
                        <div class="stat-icon purple"><i class="fas fa-hotel"></i></div>
                        <div class="stat-info">
                            <h3><?= $unpaid_hotels ?></h3>
                            <p>Unpaid Hotels</p>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Alerts -->
            <?php if ($stats['unpaid_tickets'] > 0 || $stats['unpaid_visas'] > 0): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i>
                <strong>Unpaid Alerts:</strong>
                <?= $stats['unpaid_tickets'] ?> unpaid tickets,
                <?= $stats['unpaid_visas'] ?> unpaid visas.
                <a href="<?= APP_URL ?>/admin/reminders/unpaid.php" style="color: #856404; text-decoration: underline;">View Details</a>
            </div>
            <?php endif; ?>

            <!-- Recent Activity -->
            <div class="card">
                <div class="card-header">
                    <h2>Recent Tickets</h2>
                    <a href="<?= APP_URL ?>/admin/tickets/list.php" class="btn btn-primary btn-sm">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Passenger</th>
                                    <th>Route</th>
                                    <th>Sale Price</th>
                                    <th>Profit</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $db = lg_getDB();
                                $stmt = $db->query("SELECT * FROM tickets ORDER BY id DESC LIMIT 5");
                                $recent_tickets = $stmt->fetchAll();
                                if (empty($recent_tickets)):
                                ?>
                                <tr><td colspan="6" style="text-align:center;color:#999;">No tickets yet</td></tr>
                                <?php else: foreach ($recent_tickets as $t): ?>
                                <tr>
                                    <td><?= $t['date'] ?></td>
                                    <td><?= lg_sanitize($t['passenger_name']) ?></td>
                                    <td><?= lg_sanitize($t['route']) ?></td>
                                    <td><?= lg_formatMoney($t['sale_price'], $t['currency']) ?></td>
                                    <td><?= lg_formatMoney($t['profit'], $t['currency']) ?></td>
                                    <td><span class="status-badge status-<?= $t['payment_status'] ?>"><?= ucfirst($t['payment_status']) ?></span></td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
