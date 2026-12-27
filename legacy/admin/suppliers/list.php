<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Suppliers';
$db = lg_getDB();

$suppliers = $db->query("SELECT s.*,
    (SELECT COUNT(*) FROM tickets WHERE supplier_id=s.id) + (SELECT COUNT(*) FROM visas WHERE supplier_id=s.id) + (SELECT COUNT(*) FROM hotels WHERE supplier_id=s.id) as total_orders,
    (SELECT COALESCE(SUM(amount),0) FROM supplier_payments WHERE supplier_id=s.id) as total_paid
    FROM suppliers s ORDER BY s.company_name")->fetchAll();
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
            <h1>🏢 Suppliers</h1>
            <div class="top-bar-right"><a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Supplier</a></div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
            <div class="card"><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Company</th><th>Type</th><th>Contact</th><th>Phone</th><th>Orders</th><th>Total Paid</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($suppliers)): ?>
                        <tr><td colspan="8" style="text-align:center;color:#999;">No suppliers found</td></tr>
                        <?php else: foreach ($suppliers as $s): ?>
                        <tr>
                            <td><?= $s['id'] ?></td>
                            <td><strong><?= lg_sanitize($s['company_name']) ?></strong></td>
                            <td><span class="status-badge"><?= ucfirst($s['type']) ?></span></td>
                            <td><?= lg_sanitize($s['contact_person']) ?></td>
                            <td><?= lg_sanitize($s['phone']) ?></td>
                            <td><?= $s['total_orders'] ?></td>
                            <td><strong>$<?= number_format($s['total_paid'], 2) ?></strong></td>
                            <td class="actions-cell">
                                <a href="edit.php?id=<?= $s['id'] ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="delete.php?id=<?= $s['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a>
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
