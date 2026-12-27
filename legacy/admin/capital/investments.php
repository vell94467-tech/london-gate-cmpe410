<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Capital & Investments';
$db = lg_getDB();

$investments = $db->query("SELECT * FROM capital_investments ORDER BY investment_date DESC")->fetchAll();
$totalUSD = $db->query("SELECT COALESCE(SUM(amount_usd),0) FROM capital_investments")->fetchColumn();
$totalIQD = $db->query("SELECT COALESCE(SUM(amount_iqd),0) FROM capital_investments")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare("INSERT INTO capital_investments (investment_date, description, amount_usd, amount_iqd, source, notes) VALUES (?,?,?,?,?,?)");
    $stmt->execute([
        $_POST['investment_date'], lg_sanitize($_POST['description']),
        floatval($_POST['amount_usd']), floatval($_POST['amount_iqd']),
        lg_sanitize($_POST['source']), lg_sanitize($_POST['notes'])
    ]);
    lg_setFlash('success', 'Investment added');
    lg_redirect('investments.php');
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
</head>
<body class="admin-body">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
            <h1>💎 Capital & Investments</h1>
            <div class="top-bar-right"><a href="receivables.php" class="btn btn-secondary btn-sm"><i class="fas fa-file-invoice-dollar"></i> Receivables</a></div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>

            <div class="stats-grid" style="grid-template-columns: repeat(2, 1fr); margin-bottom:20px;">
                <div class="stat-card"><div class="stat-icon" style="background:#4361ee22;color:#4361ee;"><i class="fas fa-dollar-sign"></i></div><div class="stat-info"><span class="stat-label">Total Capital (USD)</span><span class="stat-value">$<?= number_format($totalUSD, 2) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#2ec4b622;color:#2ec4b6;"><i class="fas fa-money-bill"></i></div><div class="stat-info"><span class="stat-label">Total Capital (IQD)</span><span class="stat-value"><?= number_format($totalIQD) ?> IQD</span></div></div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div class="card"><div class="card-header"><h3>Add Investment</h3></div><div class="card-body">
                    <form method="POST" class="admin-form">
                        <div class="form-group"><label>Date *</label><input type="date" name="investment_date" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="form-group"><label>Description *</label><input type="text" name="description" required></div>
                        <div class="form-row">
                            <div class="form-group"><label>Amount USD</label><input type="number" step="0.01" name="amount_usd" value="0"></div>
                            <div class="form-group"><label>Amount IQD</label><input type="number" step="0.01" name="amount_iqd" value="0"></div>
                        </div>
                        <div class="form-group"><label>Source</label><input type="text" name="source" placeholder="e.g., Owner, Partner, Loan"></div>
                        <div class="form-group"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Investment</button>
                    </form>
                </div></div>

                <div class="card"><div class="card-header"><h3>Investment History</h3></div><div class="card-body"><div class="table-responsive">
                    <table class="data-table">
                        <thead><tr><th>Date</th><th>Description</th><th>USD</th><th>IQD</th><th>Source</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($investments as $inv): ?>
                            <tr>
                                <td><?= $inv['investment_date'] ?></td>
                                <td><?= lg_sanitize($inv['description']) ?></td>
                                <td>$<?= number_format($inv['amount_usd'], 2) ?></td>
                                <td><?= number_format($inv['amount_iqd']) ?> IQD</td>
                                <td><?= lg_sanitize($inv['source']) ?></td>
                                <td><a href="delete_investment.php?id=<?= $inv['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div></div></div>
            </div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
