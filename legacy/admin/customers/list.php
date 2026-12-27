<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Customers';
$db = lg_getDB();

$customers = $db->query("SELECT c.*, 
    (SELECT COUNT(*) FROM tickets WHERE customer_id=c.id) as ticket_count,
    (SELECT COUNT(*) FROM visas WHERE customer_id=c.id) as visa_count,
    (SELECT COUNT(*) FROM hotels WHERE customer_id=c.id) as hotel_count,
    (SELECT COALESCE(SUM(sale_price),0) FROM tickets WHERE customer_id=c.id) + 
    (SELECT COALESCE(SUM(sale_price),0) FROM visas WHERE customer_id=c.id) +
    (SELECT COALESCE(SUM(sale_price),0) FROM hotels WHERE customer_id=c.id) as total_spent
    FROM customers c ORDER BY c.name")->fetchAll();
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
            <h1>👥 Customers</h1>
            <div class="top-bar-right"><a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Customer</a></div>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>
            <div class="card"><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Name</th><th>Role</th><th>Phone</th><th>Email</th><th>Tickets</th><th>Visas</th><th>Hotels</th><th>Total Spent</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php if (empty($customers)): ?>
                        <tr><td colspan="10" style="text-align:center;color:#999;">No customers found</td></tr>
                        <?php else: foreach ($customers as $c): ?>
                        <tr>
                            <td><?= $c['id'] ?></td>
                            <td><strong><?= lg_sanitize($c['name']) ?></strong></td>
                            <td><span class="status-badge status-<?= $c['role'] ?>"><?= ucfirst($c['role']) ?></span></td>
                            <td><?= lg_sanitize($c['phone']) ?></td>
                            <td><?= lg_sanitize($c['email']) ?></td>
                            <td><?= $c['ticket_count'] ?></td>
                            <td><?= $c['visa_count'] ?></td>
                            <td><?= $c['hotel_count'] ?></td>
                            <td><strong>$<?= number_format($c['total_spent'], 2) ?></strong></td>
                            <td class="actions-cell">
                                <a href="view.php?id=<?= $c['id'] ?>" class="btn-view"><i class="fas fa-eye"></i></a>
                                <a href="edit.php?id=<?= $c['id'] ?>" class="btn-edit"><i class="fas fa-edit"></i></a>
                                <a href="delete.php?id=<?= $c['id'] ?>" class="btn-delete confirm-delete"><i class="fas fa-trash"></i></a>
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
