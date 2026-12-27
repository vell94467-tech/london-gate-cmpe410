<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Hotels';
$db = lg_getDB();

$sql = "SELECT h.*, c.name as customer_name, s.company_name as supplier_name FROM hotels h LEFT JOIN customers c ON h.customer_id=c.id LEFT JOIN suppliers s ON h.supplier_id=s.id ORDER BY h.id DESC";
$hotels = $db->query($sql)->fetchAll();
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
            <h1>🏨 Hotels</h1>
            <div class="top-bar-right"><a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Hotel</a></div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
            <div class="card"><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Date</th><th>Guest</th><th>Hotel</th><th>City</th><th>Purchase Date</th><th>Check-in</th><th>Check-out</th><th>Sale</th><th>Profit</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($hotels)): ?>
                        <tr><td colspan="12" style="text-align:center;color:#999;">No hotels found</td></tr>
                        <?php else: foreach ($hotels as $h): ?>
                        <tr>
                            <td><?= $h['id'] ?></td>
                            <td><?= date('Y-m-d', strtotime($h['created_at'])) ?></td>
                            <td><?= lg_sanitize($h['guest_name']) ?></td>
                            <td><?= lg_sanitize($h['hotel_name']) ?></td>
                            <td><?= lg_sanitize($h['city']) ?></td>
                            <td><?= lg_sanitize($h['purchase_date'] ?? '') ?></td>
                            <td><?= $h['check_in'] ?></td>
                            <td><?= $h['check_out'] ?></td>
                            <td><?= lg_formatMoney($h['sale_price'], $h['currency']) ?></td>
                            <td><?= lg_formatMoney($h['profit'], $h['currency']) ?></td>
                            <td><span class="status-badge status-<?= $h['payment_status'] ?>"><?= ucfirst($h['payment_status']) ?></span></td>
                            <td class="actions-cell">
                                <a href="edit.php?id=<?= $h['id'] ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="delete.php?id=<?= $h['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a>
                            </td>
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
