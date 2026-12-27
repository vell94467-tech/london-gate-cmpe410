<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$pageTitle = 'Transfers';
$db = lg_getDB();
$rows = $db->query('SELECT * FROM transfers ORDER BY id DESC')->fetchAll();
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
        <h1>Transfers</h1>
        <div class="top-bar-right"><a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Transfer</a></div>
    </div>

    <div class="content-area">
        <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
        <div class="card"><div class="card-header"><h2>All Transfers</h2></div><div class="card-body"><div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Transfer ID</th>
                        <th>Customer</th>
                        <th>Supplier</th>
                        <th>Type</th>
                        <th>Airport</th>
                        <th>Hotel</th>
                        <th>Country</th>
                        <th>City</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Currency</th>
                        <th>Sale</th>
                        <th>Cost</th>
                        <th>Profit</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="17" style="text-align:center;color:#999;">No transfers found</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td><?= lg_sanitize($r['transfer_id']) ?></td>
                        <td><?= lg_sanitize($r['customer_name']) ?></td>
                        <td><?= lg_sanitize($r['supplier_name']) ?></td>
                        <td><?= lg_sanitize($r['transfer_type']) ?></td>
                        <td><?= lg_sanitize($r['airport_name']) ?></td>
                        <td><?= lg_sanitize($r['hotel_name']) ?></td>
                        <td><?= lg_sanitize($r['country']) ?></td>
                        <td><?= lg_sanitize($r['city']) ?></td>
                        <td><?= lg_sanitize($r['transfer_date']) ?></td>
                        <td><?= lg_sanitize($r['transfer_time'] ?? '') ?></td>
                        <td><?= lg_sanitize($r['currency'] ?? 'USD') ?></td>
                        <td><?= lg_formatMoney((float)$r['sale_price'], $r['currency'] ?? 'USD') ?></td>
                        <td><?= lg_formatMoney((float)$r['cost_price'], $r['currency'] ?? 'USD') ?></td>
                        <td><?= lg_formatMoney((float)$r['profit'], $r['currency'] ?? 'USD') ?></td>
                        <td><?= lg_sanitize($r['notes'] ?? '') ?></td>
                        <td class="actions-cell">
                            <a href="edit.php?id=<?= (int)$r['id'] ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                            <a href="delete.php?id=<?= (int)$r['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a>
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
