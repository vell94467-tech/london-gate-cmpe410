<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Expenses';
$db = lg_getDB();

$month = $_GET['month'] ?? date('Y-m');
$stmt = $db->prepare("SELECT * FROM expenses WHERE DATE_FORMAT(date, '%Y-%m') = ? ORDER BY date DESC");
$stmt->execute([$month]);
$expenses = $stmt->fetchAll();

$totalUSD = 0; $totalIQD = 0;
foreach ($expenses as $e) {
    if ($e['currency'] === 'USD') $totalUSD += $e['amount'];
    else $totalIQD += $e['amount'];
}

$catStmt = $db->prepare("SELECT category, SUM(amount) as total FROM expenses WHERE DATE_FORMAT(date, '%Y-%m') = ? AND currency='USD' GROUP BY category");
$catStmt->execute([$month]);
$categories = $catStmt->fetchAll();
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
            <h1>📦 Expenses</h1>
            <div class="top-bar-right"><a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Expense</a></div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
            
            <div class="filter-bar" style="margin-bottom:20px;">
                <form method="GET" style="display:inline-flex;gap:10px;align-items:center;">
                    <input type="month" name="month" value="<?= $month ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                </form>
            </div>

            <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr); margin-bottom:20px;">
                <div class="stat-card"><div class="stat-icon" style="background:#f7264622;color:#f72646;"><i class="fas fa-dollar-sign"></i></div><div class="stat-info"><span class="stat-label">Total (USD)</span><span class="stat-value">$<?= number_format($totalUSD, 2) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#ff922b22;color:#ff922b;"><i class="fas fa-money-bill"></i></div><div class="stat-info"><span class="stat-label">Total (IQD)</span><span class="stat-value"><?= number_format($totalIQD) ?> IQD</span></div></div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
                <div class="card"><div class="card-body"><div class="table-responsive">
                    <table class="data-table">
                        <thead><tr><th>#</th><th>Date</th><th>Category</th><th>Description</th><th>Amount</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php if (empty($expenses)): ?>
                            <tr><td colspan="6" style="text-align:center;color:#999;">No expenses found</td></tr>
                            <?php else: foreach ($expenses as $e): ?>
                            <tr>
                                <td><?= $e['id'] ?></td>
                                <td><?= $e['date'] ?></td>
                                <td><span class="status-badge"><?= ucfirst($e['category']) ?></span></td>
                                <td><?= lg_sanitize($e['description']) ?></td>
                                <td><?= lg_formatMoney($e['amount'], $e['currency']) ?></td>
                                <td><a href="delete.php?id=<?= $e['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div></div></div>

                <div class="card"><div class="card-header"><h3>By Category</h3></div><div class="card-body">
                    <canvas id="expenseChart" height="250"></canvas>
                </div></div>
            </div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
    const ctx = document.getElementById('expenseChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($categories, 'category')) ?>,
                datasets: [{
                    data: <?= json_encode(array_map('floatval', array_column($categories, 'total'))) ?>,
                    backgroundColor: ['#4361ee','#f72646','#2ec4b6','#ff922b','#845ef7']
                }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }
    </script>
</body>
</html>
