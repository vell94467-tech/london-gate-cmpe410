<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Visas / Services';

$db = lg_getDB();
$filter = $_GET['status'] ?? 'all';

$sql = "SELECT v.*, c.name as customer_name, s.company_name as supplier_name FROM visas v LEFT JOIN customers c ON v.customer_id=c.id LEFT JOIN suppliers s ON v.supplier_id=s.id";
$params = [];

if ($filter !== 'all') {
    $sql .= " WHERE v.payment_status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY v.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$visas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= APP_NAME ?> Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/admin.css">
</head>
<body class="admin-body">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
            <h1>🛂 Visas / Services</h1>
            <div class="top-bar-right">
                <a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Visa</a>
            </div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <div class="filters">
                <a href="?status=all" class="filter-btn <?= $filter==='all'?'active':'' ?>">All</a>
                <a href="?status=paid" class="filter-btn <?= $filter==='paid'?'active':'' ?>">Paid</a>
                <a href="?status=partial" class="filter-btn <?= $filter==='partial'?'active':'' ?>">Partial</a>
                <a href="?status=unpaid" class="filter-btn <?= $filter==='unpaid'?'active':'' ?>">Unpaid</a>
                <div style="flex:1;"></div>
                <input type="text" id="table-search" placeholder="Search..." style="padding:8px 15px;border:2px solid #e0e0e0;border-radius:20px;font-size:13px;">
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Customer</th>
                                    <th>Applicant</th>
                                    <th>Visa Type</th>
                                    <th>Reference</th>
                                    <th>Sale</th>
                                    <th>Cost</th>
                                    <th>Profit</th>
                                    <th>Supplier</th>
                                    <th>Payment</th>
                                    <th>App Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($visas)): ?>
                                <tr><td colspan="13" style="text-align:center;color:#999;">No visas found</td></tr>
                                <?php else: foreach ($visas as $v): ?>
                                <tr>
                                    <td><?= $v['id'] ?></td>
                                    <td><?= date('Y-m-d', strtotime($v['created_at'])) ?></td>
                                    <td><?= lg_sanitize($v['customer_name'] ?? 'N/A') ?></td>
                                    <td><?= lg_sanitize($v['applicant_name']) ?></td>
                                    <td><?= lg_sanitize($v['visa_type']) ?></td>
                                    <td><?= lg_sanitize($v['reference_number']) ?></td>
                                    <td><?= lg_formatMoney($v['sale_price'], $v['currency']) ?></td>
                                    <td><?= lg_formatMoney($v['cost_price'], $v['currency']) ?></td>
                                    <td><?= lg_formatMoney($v['profit'], $v['currency']) ?></td>
                                    <td><?= lg_sanitize($v['supplier_name'] ?? 'N/A') ?></td>
                                    <td><span class="status-badge status-<?= $v['payment_status'] ?>"><?= ucfirst($v['payment_status']) ?></span></td>
                                    <td><span class="status-badge status-<?= $v['application_status'] ?>"><?= ucfirst($v['application_status']) ?></span></td>
                                    <td class="actions-cell">
                                        <a href="edit.php?id=<?= $v['id'] ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                        <a href="delete.php?id=<?= $v['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a>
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
