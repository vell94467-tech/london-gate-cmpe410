<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Profit Report';
$db = lg_getDB();

$year = $_GET['year'] ?? date('Y');
$months = [];
for ($m = 1; $m <= 12; $m++) {
    $ym = $year . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
    $rev = $db->query("SELECT COALESCE(SUM(sale_price),0) FROM tickets WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn()
         + $db->query("SELECT COALESCE(SUM(sale_price),0) FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn()
         + $db->query("SELECT COALESCE(SUM(sale_price),0) FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn();
    $cost = $db->query("SELECT COALESCE(SUM(cost_price),0) FROM tickets WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn()
          + $db->query("SELECT COALESCE(SUM(cost_price),0) FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn()
          + $db->query("SELECT COALESCE(SUM(cost_price),0) FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetchColumn();
    $exp = $db->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(date,'%Y-%m')='$ym' AND currency='USD'")->fetchColumn();
    $months[] = [
        'month' => date('M', mktime(0,0,0,$m,1)),
        'revenue' => $rev,
        'cost' => $cost,
        'profit' => $rev - $cost,
        'expenses' => $exp,
        'net' => $rev - $cost - $exp
    ];
}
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
            <h1>📈 Profit Report - <?= $year ?></h1>
            <div class="top-bar-right">
                <a href="monthly.php" class="btn btn-secondary btn-sm"><i class="fas fa-calendar"></i> Monthly</a>
                <a href="charts.php" class="btn btn-secondary btn-sm"><i class="fas fa-chart-bar"></i> Charts</a>
            </div>
        </div>
        <div class="content-area">
            <div class="filter-bar" style="margin-bottom:20px;">
                <form method="GET" style="display:inline-flex;gap:10px;align-items:center;">
                    <select name="year">
                        <?php for ($y = date('Y'); $y >= date('Y')-5; $y--): ?>
                        <option value="<?= $y ?>" <?= $y==$year?'selected':'' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm">Show</button>
                </form>
            </div>

            <div class="card" style="margin-bottom:20px;"><div class="card-body">
                <canvas id="profitChart" height="80"></canvas>
            </div></div>

            <div class="card"><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Month</th><th>Revenue</th><th>Cost</th><th>Gross Profit</th><th>Expenses</th><th>Net Profit</th></tr></thead>
                    <tbody>
                        <?php $totalRev=$totalCost=$totalProfit=$totalExp=$totalNet=0; foreach ($months as $m): 
                            $totalRev+=$m['revenue']; $totalCost+=$m['cost']; $totalProfit+=$m['profit']; $totalExp+=$m['expenses']; $totalNet+=$m['net']; ?>
                        <tr>
                            <td><?= $m['month'] ?></td>
                            <td>$<?= number_format($m['revenue'], 2) ?></td>
                            <td>$<?= number_format($m['cost'], 2) ?></td>
                            <td>$<?= number_format($m['profit'], 2) ?></td>
                            <td style="color:red;">$<?= number_format($m['expenses'], 2) ?></td>
                            <td style="color:<?= $m['net']>=0?'green':'red' ?>;font-weight:bold;">$<?= number_format($m['net'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr style="font-weight:bold;background:#f5f5f5;">
                        <td>TOTAL</td>
                        <td>$<?= number_format($totalRev, 2) ?></td>
                        <td>$<?= number_format($totalCost, 2) ?></td>
                        <td>$<?= number_format($totalProfit, 2) ?></td>
                        <td style="color:red;">$<?= number_format($totalExp, 2) ?></td>
                        <td style="color:<?= $totalNet>=0?'green':'red' ?>;">$<?= number_format($totalNet, 2) ?></td>
                    </tr></tfoot>
                </table>
            </div></div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
    new Chart(document.getElementById('profitChart'), {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($months, 'month')) ?>,
            datasets: [
                { label: 'Revenue', data: <?= json_encode(array_column($months, 'revenue')) ?>, borderColor: '#4361ee', fill: false, tension: 0.3 },
                { label: 'Cost', data: <?= json_encode(array_column($months, 'cost')) ?>, borderColor: '#f72646', fill: false, tension: 0.3 },
                { label: 'Net Profit', data: <?= json_encode(array_column($months, 'net')) ?>, borderColor: '#2ec4b6', fill: true, backgroundColor: 'rgba(46,196,182,0.1)', tension: 0.3 }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } }, plugins: { legend: { position: 'top' } } }
    });
    </script>
</body>
</html>
