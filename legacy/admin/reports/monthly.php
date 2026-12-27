<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Monthly Report';
$db = lg_getDB();

$month = $_GET['month'] ?? date('Y-m');
$year = substr($month, 0, 4);
$mon = substr($month, 5, 2);

// Revenue from tickets, visas, hotels
$ticketRev = $db->query("SELECT COALESCE(SUM(sale_price),0) FROM tickets WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();
$visaRev = $db->query("SELECT COALESCE(SUM(sale_price),0) FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();
$hotelRev = $db->query("SELECT COALESCE(SUM(sale_price),0) FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();
$totalRevenue = $ticketRev + $visaRev + $hotelRev;

// Costs
$ticketCost = $db->query("SELECT COALESCE(SUM(cost_price),0) FROM tickets WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();
$visaCost = $db->query("SELECT COALESCE(SUM(cost_price),0) FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();
$hotelCost = $db->query("SELECT COALESCE(SUM(cost_price),0) FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();
$totalCost = $ticketCost + $visaCost + $hotelCost;

// Profit
$totalProfit = $totalRevenue - $totalCost;

// Expenses
$totalExpenses = $db->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(date,'%Y-%m')='$month' AND currency='USD'")->fetchColumn();
$netProfit = $totalProfit - $totalExpenses;

// Counts
$ticketCount = $db->query("SELECT COUNT(*) FROM tickets WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();
$visaCount = $db->query("SELECT COUNT(*) FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();
$hotelCount = $db->query("SELECT COUNT(*) FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')='$month'")->fetchColumn();

// Payments received
$paymentsReceived = $db->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE_FORMAT(payment_date,'%Y-%m')='$month'")->fetchColumn();

// Individual ticket records for this month
$tickets = $db->prepare("SELECT t.*, c.name as customer_name FROM tickets t LEFT JOIN customers c ON t.customer_id=c.id WHERE DATE_FORMAT(t.created_at,'%Y-%m')=? ORDER BY t.created_at DESC");
$tickets->execute([$month]);
$tickets = $tickets->fetchAll();

// Individual visa records for this month
$visas = $db->prepare("SELECT v.*, c.name as customer_name FROM visas v LEFT JOIN customers c ON v.customer_id=c.id WHERE DATE_FORMAT(v.created_at,'%Y-%m')=? ORDER BY v.created_at DESC");
$visas->execute([$month]);
$visas = $visas->fetchAll();

// Individual hotel records for this month
$hotels = $db->prepare("SELECT h.*, c.name as customer_name FROM hotels h LEFT JOIN customers c ON h.customer_id=c.id WHERE DATE_FORMAT(h.created_at,'%Y-%m')=? ORDER BY h.created_at DESC");
$hotels->execute([$month]);
$hotels = $hotels->fetchAll();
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
            <h1>📊 Monthly Report</h1>
            <div class="top-bar-right">
                <a href="profit.php" class="btn btn-secondary btn-sm"><i class="fas fa-chart-line"></i> Profit Report</a>
                <a href="charts.php" class="btn btn-secondary btn-sm"><i class="fas fa-chart-bar"></i> Charts</a>
            </div>
        </div>
        <div class="content-area">
            <div class="filter-bar" style="margin-bottom:20px;">
                <form method="GET" style="display:inline-flex;gap:10px;align-items:center;">
                    <input type="month" name="month" value="<?= $month ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Show Report</button>
                </form>
            </div>

            <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom:20px;">
                <div class="stat-card"><div class="stat-icon" style="background:#4361ee22;color:#4361ee;"><i class="fas fa-dollar-sign"></i></div><div class="stat-info"><span class="stat-label">Revenue</span><span class="stat-value">$<?= number_format($totalRevenue, 2) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#f7264622;color:#f72646;"><i class="fas fa-shopping-cart"></i></div><div class="stat-info"><span class="stat-label">Cost</span><span class="stat-value">$<?= number_format($totalCost, 2) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#2ec4b622;color:#2ec4b6;"><i class="fas fa-chart-line"></i></div><div class="stat-info"><span class="stat-label">Gross Profit</span><span class="stat-value">$<?= number_format($totalProfit, 2) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:<?= $netProfit>=0?'#2ec4b622':'#f7264622' ?>;color:<?= $netProfit>=0?'#2ec4b6':'#f72646' ?>;"><i class="fas fa-piggy-bank"></i></div><div class="stat-info"><span class="stat-label">Net Profit</span><span class="stat-value">$<?= number_format($netProfit, 2) ?></span></div></div>
            </div>

            <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom:20px;">
                <div class="stat-card"><div class="stat-info"><span class="stat-label">Tickets</span><span class="stat-value"><?= $ticketCount ?></span></div></div>
                <div class="stat-card"><div class="stat-info"><span class="stat-label">Visas</span><span class="stat-value"><?= $visaCount ?></span></div></div>
                <div class="stat-card"><div class="stat-info"><span class="stat-label">Hotels</span><span class="stat-value"><?= $hotelCount ?></span></div></div>
                <div class="stat-card"><div class="stat-info"><span class="stat-label">Payments Received</span><span class="stat-value">$<?= number_format($paymentsReceived, 2) ?></span></div></div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div class="card"><div class="card-header"><h3>Revenue by Service</h3></div><div class="card-body">
                    <canvas id="revenueChart" height="200"></canvas>
                </div></div>
                <div class="card"><div class="card-header"><h3>Breakdown</h3></div><div class="card-body">
                    <table class="data-table">
                        <tr><td>Ticket Revenue</td><td style="text-align:right;">$<?= number_format($ticketRev, 2) ?></td></tr>
                        <tr><td>Visa Revenue</td><td style="text-align:right;">$<?= number_format($visaRev, 2) ?></td></tr>
                        <tr><td>Hotel Revenue</td><td style="text-align:right;">$<?= number_format($hotelRev, 2) ?></td></tr>
                        <tr style="border-top:2px solid #333;font-weight:bold;"><td>Total Revenue</td><td style="text-align:right;">$<?= number_format($totalRevenue, 2) ?></td></tr>
                        <tr><td>Total Cost</td><td style="text-align:right;color:red;">-$<?= number_format($totalCost, 2) ?></td></tr>
                        <tr><td>Gross Profit</td><td style="text-align:right;">$<?= number_format($totalProfit, 2) ?></td></tr>
                        <tr><td>Expenses</td><td style="text-align:right;color:red;">-$<?= number_format($totalExpenses, 2) ?></td></tr>
                        <tr style="border-top:2px solid #333;font-weight:bold;font-size:1.1em;"><td>Net Profit</td><td style="text-align:right;color:<?= $netProfit>=0?'green':'red' ?>;">$<?= number_format($netProfit, 2) ?></td></tr>
                    </table>
                </div></div>
            </div>

            <?php if (!empty($tickets)): ?>
            <div class="card" style="margin-top:20px;"><div class="card-header"><h3>✈️ Tickets (<?= count($tickets) ?>)</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Customer</th><th>Passenger</th><th>Route</th><th>Sale</th><th>Cost</th><th>Profit</th><th>Payment</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td><?= $t['id'] ?></td>
                            <td><?= lg_sanitize($t['customer_name']) ?></td>
                            <td><?= lg_sanitize($t['passenger_name']) ?></td>
                            <td><?= lg_sanitize($t['route'] ?? '') ?></td>
                            <td><?= lg_formatMoney($t['sale_price'], $t['currency']) ?></td>
                            <td><?= lg_formatMoney($t['cost_price'], $t['currency']) ?></td>
                            <td><?= lg_formatMoney($t['sale_price'] - $t['cost_price'], $t['currency']) ?></td>
                            <td><span class="status-badge status-<?= $t['payment_status'] ?>"><?= ucfirst($t['payment_status']) ?></span></td>
                            <td><?= date('d M', strtotime($t['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr style="font-weight:bold;"><td colspan="4">Total</td><td>$<?= number_format($ticketRev, 2) ?></td><td>$<?= number_format($ticketCost, 2) ?></td><td>$<?= number_format($ticketRev - $ticketCost, 2) ?></td><td colspan="2"></td></tr></tfoot>
                </table>
            </div></div></div>
            <?php endif; ?>

            <?php if (!empty($visas)): ?>
            <div class="card" style="margin-top:20px;"><div class="card-header"><h3>🛂 Visas (<?= count($visas) ?>)</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Customer</th><th>Applicant</th><th>Country</th><th>Type</th><th>Sale</th><th>Cost</th><th>Profit</th><th>Payment</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($visas as $v): ?>
                        <tr>
                            <td><?= $v['id'] ?></td>
                            <td><?= lg_sanitize($v['customer_name']) ?></td>
                            <td><?= lg_sanitize($v['applicant_name']) ?></td>
                            <td><?= lg_sanitize($v['country']) ?></td>
                            <td><?= lg_sanitize($v['visa_type']) ?></td>
                            <td><?= lg_formatMoney($v['sale_price'], $v['currency']) ?></td>
                            <td><?= lg_formatMoney($v['cost_price'], $v['currency']) ?></td>
                            <td><?= lg_formatMoney($v['sale_price'] - $v['cost_price'], $v['currency']) ?></td>
                            <td><span class="status-badge status-<?= $v['payment_status'] ?>"><?= ucfirst($v['payment_status']) ?></span></td>
                            <td><?= date('d M', strtotime($v['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr style="font-weight:bold;"><td colspan="5">Total</td><td>$<?= number_format($visaRev, 2) ?></td><td>$<?= number_format($visaCost, 2) ?></td><td>$<?= number_format($visaRev - $visaCost, 2) ?></td><td colspan="2"></td></tr></tfoot>
                </table>
            </div></div></div>
            <?php endif; ?>

            <?php if (!empty($hotels)): ?>
            <div class="card" style="margin-top:20px;"><div class="card-header"><h3>🏨 Hotels (<?= count($hotels) ?>)</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Customer</th><th>Guest</th><th>Hotel</th><th>Sale</th><th>Cost</th><th>Profit</th><th>Payment</th><th>Date</th></tr></thead>
                    <tbody>
                        <?php foreach ($hotels as $h): ?>
                        <tr>
                            <td><?= $h['id'] ?></td>
                            <td><?= lg_sanitize($h['customer_name']) ?></td>
                            <td><?= lg_sanitize($h['guest_name']) ?></td>
                            <td><?= lg_sanitize($h['hotel_name']) ?></td>
                            <td><?= lg_formatMoney($h['sale_price'], $h['currency']) ?></td>
                            <td><?= lg_formatMoney($h['cost_price'], $h['currency']) ?></td>
                            <td><?= lg_formatMoney($h['sale_price'] - $h['cost_price'], $h['currency']) ?></td>
                            <td><span class="status-badge status-<?= $h['payment_status'] ?>"><?= ucfirst($h['payment_status']) ?></span></td>
                            <td><?= date('d M', strtotime($h['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr style="font-weight:bold;"><td colspan="4">Total</td><td>$<?= number_format($hotelRev, 2) ?></td><td>$<?= number_format($hotelCost, 2) ?></td><td>$<?= number_format($hotelRev - $hotelCost, 2) ?></td><td colspan="2"></td></tr></tfoot>
                </table>
            </div></div></div>
            <?php endif; ?>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: ['Tickets', 'Visas', 'Hotels'],
            datasets: [
                { label: 'Revenue', data: [<?= $ticketRev ?>, <?= $visaRev ?>, <?= $hotelRev ?>], backgroundColor: '#4361ee' },
                { label: 'Cost', data: [<?= $ticketCost ?>, <?= $visaCost ?>, <?= $hotelCost ?>], backgroundColor: '#f72646' }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });
    </script>
</body>
</html>
