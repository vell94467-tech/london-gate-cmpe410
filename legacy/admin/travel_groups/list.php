<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$pageTitle = 'Travel Groups';
$db = lg_getDB();
$groups = $db->query('SELECT * FROM travel_groups ORDER BY id DESC')->fetchAll();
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
            <h1>Travel Groups</h1>
            <div class="top-bar-right">
                <a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Group</a>
            </div>
        </div>

        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header"><h2>All Travel Groups</h2></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Group Name</th>
                                    <th>Customer</th>
                                    <th>Supplier</th>
                                    <th>Issue Date</th>
                                    <th>Country</th>
                                    <th>City</th>
                                    <th>Sale</th>
                                    <th>Cost</th>
                                    <th>Profit</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($groups)): ?>
                                    <tr><td colspan="12" style="text-align:center;color:#999;">No travel groups found</td></tr>
                                <?php else: foreach ($groups as $g): ?>
                                    <tr>
                                        <td><?= (int)$g['id'] ?></td>
                                        <td><?= date('Y-m-d', strtotime($g['created_at'])) ?></td>
                                        <td><?= lg_sanitize($g['group_name']) ?></td>
                                        <td><?= lg_sanitize($g['customer_name']) ?></td>
                                        <td><?= lg_sanitize($g['supplier_name']) ?></td>
                                        <td><?= lg_sanitize($g['issue_date']) ?></td>
                                        <td><?= lg_sanitize($g['country']) ?></td>
                                        <td><?= lg_sanitize($g['city']) ?></td>
                                        <td><?= lg_formatMoney((float)$g['sale_price'], 'USD') ?></td>
                                        <td><?= lg_formatMoney((float)$g['cost_price'], 'USD') ?></td>
                                        <td><?= lg_formatMoney((float)$g['profit'], 'USD') ?></td>
                                        <td class="actions-cell">
                                            <a href="edit.php?id=<?= (int)$g['id'] ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                            <a href="delete.php?id=<?= (int)$g['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
