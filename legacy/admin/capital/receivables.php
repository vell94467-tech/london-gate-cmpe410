<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Receivables';
$db = lg_getDB();

$receivables = $db->query("SELECT r.*, c.name as customer_name FROM receivables r LEFT JOIN customers c ON r.customer_id=c.id ORDER BY r.due_date ASC")->fetchAll();

$totalDueUSD = $db->query("SELECT COALESCE(SUM(amount),0) FROM receivables WHERE status IN ('pending','overdue') AND currency='USD'")->fetchColumn();
$totalDueIQD = $db->query("SELECT COALESCE(SUM(amount),0) FROM receivables WHERE status IN ('pending','overdue') AND currency='IQD'")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add'])) {
        $stmt = $db->prepare("INSERT INTO receivables (customer_id, service_type, service_id, amount, currency, due_date, status, notes) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([
            intval($_POST['customer_id']), $_POST['service_type'], intval($_POST['service_id']),
            floatval($_POST['amount']), $_POST['currency'], $_POST['due_date'], 'pending', lg_sanitize($_POST['notes'])
        ]);
        lg_setFlash('success', 'Receivable added');
    } elseif (isset($_POST['mark_received'])) {
        $db->prepare("UPDATE receivables SET status='received', received_date=? WHERE id=?")->execute([date('Y-m-d'), intval($_POST['receivable_id'])]);
        lg_setFlash('success', 'Marked as received');
    }
    lg_redirect('receivables.php');
}

$customers = $db->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();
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
            <h1>📄 Receivables</h1>
            <div class="top-bar-right"><a href="investments.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to Capital</a></div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>

            <div class="stats-cards"><div class="stat-card"><div class="stat-info"><p>Open receivables · USD</p><h3><?= lg_formatMoney($totalDueUSD, 'USD') ?></h3></div></div><div class="stat-card"><div class="stat-info"><p>Open receivables · IQD</p><h3><?= lg_formatMoney($totalDueIQD, 'IQD') ?></h3></div></div></div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
                <div class="card"><div class="card-header"><h3>All Receivables</h3></div><div class="card-body"><div class="table-responsive">
                    <table class="data-table">
                        <thead><tr><th>Customer</th><th>Service</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($receivables as $r): ?>
                            <tr>
                                <td><?= lg_sanitize($r['customer_name']) ?></td>
                                <td><?= ucfirst($r['service_type']) ?> #<?= $r['service_id'] ?></td>
                                <td><?= lg_formatMoney($r['amount'], $r['currency']) ?></td>
                                <td><?= $r['due_date'] ?></td>
                                <td><span class="status-badge status-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                                <td>
                                    <?php if ($r['status'] === 'pending'): ?>
                                    <form method="POST" style="display:inline;"><input type="hidden" name="receivable_id" value="<?= $r['id'] ?>"><button type="submit" name="mark_received" class="btn btn-primary btn-sm"><i class="fas fa-check"></i></button></form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div></div></div>

                <div class="card"><div class="card-header"><h3>Add Receivable</h3></div><div class="card-body">
                    <form method="POST" class="admin-form">
                        <div class="form-group"><label>Customer *</label><select name="customer_id" required><option value="">-- Select --</option><?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>"><?= lg_sanitize($c['name']) ?></option><?php endforeach; ?></select></div>
                        <div class="form-group"><label>Service Type</label><select name="service_type"><option value="ticket">Ticket</option><option value="visa">Visa</option><option value="hotel">Hotel</option><option value="other">Other</option></select></div>
                        <div class="form-group"><label>Service ID</label><input type="number" name="service_id" value="0"></div>
                        <div class="form-row">
                            <div class="form-group"><label>Amount *</label><input type="number" step="0.01" name="amount" required></div>
                            <div class="form-group"><label>Currency</label><select name="currency"><option value="USD">USD</option><option value="IQD">IQD</option></select></div>
                        </div>
                        <div class="form-group"><label>Due Date *</label><input type="date" name="due_date" required></div>
                        <div class="form-group"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
                        <button type="submit" name="add" class="btn btn-primary"><i class="fas fa-save"></i> Add</button>
                    </form>
                </div></div>
            </div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
