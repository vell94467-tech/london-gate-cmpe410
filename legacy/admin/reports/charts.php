<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Charts & Analytics';
$db = lg_getDB();

// Payment status distribution
$paidTickets = $db->query("SELECT COUNT(*) FROM tickets WHERE payment_status='paid'")->fetchColumn();
$partialTickets = $db->query("SELECT COUNT(*) FROM tickets WHERE payment_status='partial'")->fetchColumn();
$unpaidTickets = $db->query("SELECT COUNT(*) FROM tickets WHERE payment_status='unpaid'")->fetchColumn();

// Top visa types
$visaTypes = $db->query("SELECT visa_type, COUNT(*) as cnt FROM visas GROUP BY visa_type ORDER BY cnt DESC LIMIT 5")->fetchAll();

// Revenue by month (last 6 months)
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $rev = $db->query("SELECT COALESCE(SUM(sale_price),0) FROM tickets WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn()
         + $db->query("SELECT COALESCE(SUM(sale_price),0) FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn()
         + $db->query("SELECT COALESCE(SUM(sale_price),0) FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn();
    $cost = $db->query("SELECT COALESCE(SUM(cost_price),0) FROM tickets WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn()
          + $db->query("SELECT COALESCE(SUM(cost_price),0) FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn()
          + $db->query("SELECT COALESCE(SUM(cost_price),0) FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn();
    $monthlyData[] = ['label' => date('M Y', strtotime("-$i months")), 'revenue' => $rev, 'cost' => $cost, 'profit' => $rev - $cost];
}

// Expense categories
$expCats = $db->query("SELECT category, SUM(amount) as total FROM expenses WHERE currency='USD' GROUP BY category ORDER BY total DESC")->fetchAll();

// Service distribution
$svcDist = [
    $db->query("SELECT COUNT(*) FROM tickets")->fetchColumn(),
    $db->query("SELECT COUNT(*) FROM visas")->fetchColumn(),
    $db->query("SELECT COUNT(*) FROM hotels")->fetchColumn()
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-body">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
            <h1>📊 Charts & Analytics</h1>
            <div class="top-bar-right">
                <a href="monthly.php" class="btn btn-secondary btn-sm"><i class="fas fa-calendar"></i> Monthly</a>
                <a href="profit.php" class="btn btn-secondary btn-sm"><i class="fas fa-chart-line"></i> Profit</a>
            </div>
        </div>
        <div class="content-area">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div class="card"><div class="card-header"><h3>Revenue vs Cost vs Profit (Last 6 Months)</h3></div><div class="card-body">
                    <canvas id="rcpChart" height="200"></canvas>
                </div></div>
                <div class="card"><div class="card-header"><h3>Monthly Revenue (Last 6 Months)</h3></div><div class="card-body">
                    <canvas id="monthlyRevenueChart" height="200"></canvas>
                </div></div>
                <div class="card"><div class="card-header"><h3>Payment Status (Tickets)</h3></div><div class="card-body">
                    <canvas id="paymentChart" height="200"></canvas>
                </div></div>
                <div class="card"><div class="card-header"><h3>Service Distribution</h3></div><div class="card-body">
                    <canvas id="serviceChart" height="200"></canvas>
                </div></div>
                <div class="card"><div class="card-header"><h3>Expense Categories</h3></div><div class="card-body">
                    <canvas id="expenseChart" height="200"></canvas>
                </div></div>
                <?php if (!empty($visaTypes)): ?>
                <div class="card" style="grid-column:span 2;"><div class="card-header"><h3>Top Visa Types</h3></div><div class="card-body">
                    <canvas id="visaChart" height="100"></canvas>
                </div></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
    // Revenue vs Cost vs Profit
    new Chart(document.getElementById('rcpChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($monthlyData, 'label')) ?>,
            datasets: [
                { label: 'Revenue', data: <?= json_encode(array_column($monthlyData, 'revenue')) ?>, backgroundColor: '#4361ee' },
                { label: 'Cost', data: <?= json_encode(array_column($monthlyData, 'cost')) ?>, backgroundColor: '#f72646' },
                { label: 'Profit', data: <?= json_encode(array_column($monthlyData, 'profit')) ?>, backgroundColor: '#2ec4b6' }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });

    // Monthly Revenue
    new Chart(document.getElementById('monthlyRevenueChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($monthlyData, 'label')) ?>,
            datasets: [{ label: 'Revenue ($)', data: <?= json_encode(array_column($monthlyData, 'revenue')) ?>, backgroundColor: '#4361ee' }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });

    // Payment Status
    new Chart(document.getElementById('paymentChart'), {
        type: 'doughnut',
        data: {
            labels: ['Paid', 'Partial', 'Unpaid'],
            datasets: [{ data: [<?= $paidTickets ?>, <?= $partialTickets ?>, <?= $unpaidTickets ?>], backgroundColor: ['#2ec4b6', '#ff922b', '#f72646'] }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    // Service Distribution
    new Chart(document.getElementById('serviceChart'), {
        type: 'pie',
        data: {
            labels: ['Tickets', 'Visas', 'Hotels'],
            datasets: [{ data: <?= json_encode($svcDist) ?>, backgroundColor: ['#4361ee', '#2ec4b6', '#ff922b'] }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    // Expense Categories
    new Chart(document.getElementById('expenseChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($expCats, 'category')) ?>,
            datasets: [{ data: <?= json_encode(array_map('floatval', array_column($expCats, 'total'))) ?>, backgroundColor: ['#4361ee','#f72646','#2ec4b6','#ff922b','#845ef7','#20c997','#e64980'] }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    <?php if (!empty($visaTypes)): ?>
    new Chart(document.getElementById('visaChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($visaTypes, 'visa_type')) ?>,
            datasets: [{ label: 'Applications', data: <?= json_encode(array_map('intval', array_column($visaTypes, 'cnt'))) ?>, backgroundColor: '#845ef7' }]
        },
        options: { responsive: true, indexAxis: 'y', scales: { x: { beginAtZero: true } } }
    });
    <?php endif; ?>
    </script>
</body>
</html>
