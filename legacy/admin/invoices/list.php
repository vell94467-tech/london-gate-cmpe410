<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Invoices';
$db = lg_getDB();

$invoices = $db->query("SELECT i.*, c.name as customer_name FROM invoices i LEFT JOIN customers c ON i.customer_id=c.id ORDER BY i.id DESC")->fetchAll();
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
            <h1>🧾 Invoices</h1>
            <div class="top-bar-right"><a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Invoice</a></div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
            <div class="card"><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Invoice #</th><th>Customer</th><th>Date</th><th>Subtotal</th><th>Discount</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($invoices)): ?>
                        <tr><td colspan="8" style="text-align:center;color:#999;">No invoices found</td></tr>
                        <?php else: foreach ($invoices as $inv): ?>
                        <tr>
                            <td><strong><?= lg_sanitize($inv['invoice_number']) ?></strong></td>
                            <td><?= lg_sanitize($inv['customer_name']) ?></td>
                            <td><?= $inv['invoice_date'] ?></td>
                            <td><?= lg_formatMoney($inv['subtotal'], $inv['currency']) ?></td>
                            <td><?= lg_formatMoney($inv['discount'], $inv['currency']) ?></td>
                            <td><strong><?= lg_formatMoney($inv['total'], $inv['currency']) ?></strong></td>
                            <td><span class="status-badge status-<?= $inv['status'] ?>"><?= ucfirst($inv['status']) ?></span></td>
                            <td class="actions-cell">
                                <a href="preview.php?id=<?= $inv['id'] ?>" class="btn-view"><i class="fas fa-eye"></i></a>
                                <a href="print.php?id=<?= $inv['id'] ?>" class="btn-edit" target="_blank"><i class="fas fa-print"></i></a>
                                <a href="delete.php?id=<?= $inv['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a>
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
