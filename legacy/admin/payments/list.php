<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Payments';
$db = lg_getDB();

$filter = $_GET['status'] ?? '';
$whereClause = '';
if ($filter && in_array($filter, ['paid','partial','unpaid'])) {
    $whereClause = " WHERE payment_status = '$filter'";
}

// Combine tickets, visas, hotels into unified payment view
$sql = "SELECT 'Ticket' as service_type, t.id, t.passenger_name as client, t.sale_price, 
    COALESCE((SELECT SUM(amount) FROM payments WHERE service_type='ticket' AND service_id=t.id), 0) as received,
    t.sale_price - COALESCE((SELECT SUM(amount) FROM payments WHERE service_type='ticket' AND service_id=t.id), 0) as remaining,
    t.payment_status, t.currency, c.name as customer_name
    FROM tickets t LEFT JOIN customers c ON t.customer_id=c.id
    UNION ALL
    SELECT 'Visa', v.id, v.applicant_name, v.sale_price,
    COALESCE((SELECT SUM(amount) FROM payments WHERE service_type='visa' AND service_id=v.id), 0),
    v.sale_price - COALESCE((SELECT SUM(amount) FROM payments WHERE service_type='visa' AND service_id=v.id), 0),
    v.payment_status, v.currency, c.name
    FROM visas v LEFT JOIN customers c ON v.customer_id=c.id
    UNION ALL
    SELECT 'Hotel', h.id, h.guest_name, h.sale_price,
    COALESCE((SELECT SUM(amount) FROM payments WHERE service_type='hotel' AND service_id=h.id), 0),
    h.sale_price - COALESCE((SELECT SUM(amount) FROM payments WHERE service_type='hotel' AND service_id=h.id), 0),
    h.payment_status, h.currency, c.name
    FROM hotels h LEFT JOIN customers c ON h.customer_id=c.id
    ORDER BY remaining DESC";
$payments = $db->query($sql)->fetchAll();

if ($filter) {
    $payments = array_filter($payments, function($p) use ($filter) { return $p['payment_status'] === $filter; });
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
            <h1>💰 Payments</h1>
            <div class="top-bar-right">
                <a href="receive.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Receive Payment</a>
                <a href="pay_supplier.php" class="btn btn-secondary btn-sm"><i class="fas fa-money-bill"></i> Pay Supplier</a>
            </div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
            <div class="filter-bar" style="margin-bottom:20px;">
                <a href="list.php" class="btn btn-sm <?= !$filter?'btn-primary':'btn-secondary' ?>">All</a>
                <a href="list.php?status=unpaid" class="btn btn-sm <?= $filter=='unpaid'?'btn-primary':'btn-secondary' ?>">Unpaid</a>
                <a href="list.php?status=partial" class="btn btn-sm <?= $filter=='partial'?'btn-primary':'btn-secondary' ?>">Partial</a>
                <a href="list.php?status=paid" class="btn btn-sm <?= $filter=='paid'?'btn-primary':'btn-secondary' ?>">Paid</a>
            </div>
            <div class="card"><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Type</th><th>Customer</th><th>Client</th><th>Sale Price</th><th>Received</th><th>Remaining</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                        <tr><td colspan="8" style="text-align:center;color:#999;">No payments found</td></tr>
                        <?php else: foreach ($payments as $p): ?>
                        <tr>
                            <td><span class="status-badge"><?= $p['service_type'] ?></span></td>
                            <td><?= lg_sanitize($p['customer_name']) ?></td>
                            <td><?= lg_sanitize($p['client']) ?></td>
                            <td><?= lg_formatMoney($p['sale_price'], $p['currency']) ?></td>
                            <td style="color:green;"><?= lg_formatMoney($p['received'], $p['currency']) ?></td>
                            <td style="color:<?= $p['remaining']>0?'red':'green' ?>;"><?= lg_formatMoney($p['remaining'], $p['currency']) ?></td>
                            <td><span class="status-badge status-<?= $p['payment_status'] ?>"><?= ucfirst($p['payment_status']) ?></span></td>
                            <td><a href="receive.php?type=<?= strtolower($p['service_type']) ?>&id=<?= $p['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> Receive</a></td>
                        </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div></div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
