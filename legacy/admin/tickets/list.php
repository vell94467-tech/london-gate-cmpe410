<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Tickets';

$db = lg_getDB();
$filter = $_GET['status'] ?? 'all';
$search = lg_sanitize($_GET['search'] ?? '');

$sql = "SELECT t.*, c.name as customer_name, s.company_name as supplier_name FROM tickets t 
        LEFT JOIN customers c ON t.customer_id = c.id 
        LEFT JOIN suppliers s ON t.supplier_id = s.id";
$params = [];

$conditions = [];
if ($filter !== 'all') {
    $conditions[] = "t.payment_status = ?";
    $params[] = $filter;
}
if ($search) {
    $conditions[] = "(t.passenger_name LIKE ? OR t.pnr LIKE ? OR t.ticket_number LIKE ? OR c.name LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
}

if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY t.id DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();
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
            <h1>✈️ Tickets</h1>
            <div class="top-bar-right">
                <a href="<?= APP_URL ?>/admin/tickets/create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Ticket</a>
            </div>
        </div>

        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="filters">
                <a href="?status=all" class="filter-btn <?= $filter === 'all' ? 'active' : '' ?>">All (<?= count($tickets) ?>)</a>
                <a href="?status=paid" class="filter-btn <?= $filter === 'paid' ? 'active' : '' ?>">Paid</a>
                <a href="?status=partial" class="filter-btn <?= $filter === 'partial' ? 'active' : '' ?>">Partial</a>
                <a href="?status=unpaid" class="filter-btn <?= $filter === 'unpaid' ? 'active' : '' ?>">Unpaid</a>
                <div style="flex:1;"></div>
                <input type="text" id="table-search" placeholder="Search..." style="padding:8px 15px;border:2px solid #e0e0e0;border-radius:20px;font-size:13px;width:200px;">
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
                                    <th>Passenger</th>
                                    <th>PNR</th>
                                    <th>Route</th>
                                    <th>Travel Date</th>
                                    <th>Supplier</th>
                                    <th>Sale</th>
                                    <th>Cost</th>
                                    <th>Profit</th>
                                    <th>Received</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($tickets)): ?>
                                <tr><td colspan="14" style="text-align:center;color:#999;">No tickets found</td></tr>
                                <?php else: foreach ($tickets as $t): ?>
                                <tr>
                                    <td><?= $t['id'] ?></td>
                                    <td><?= $t['date'] ?></td>
                                    <td><?= lg_sanitize($t['customer_name'] ?? 'N/A') ?></td>
                                    <td><?= lg_sanitize($t['passenger_name']) ?></td>
                                    <td><?= lg_sanitize($t['pnr']) ?></td>
                                    <td><?= lg_sanitize($t['route']) ?></td>
                                    <td><?= $t['travel_date'] ?></td>
                                    <td><strong><?= lg_sanitize($t['supplier_name'] ?? 'N/A') ?></strong></td>
                                    <td><?= lg_formatMoney($t['sale_price'], $t['currency']) ?></td>
                                    <td><?= lg_formatMoney($t['cost_price'], $t['currency']) ?></td>
                                    <td><?= lg_formatMoney($t['profit'], $t['currency']) ?></td>
                                    <td><?= lg_formatMoney($t['amount_received'], $t['currency']) ?></td>
                                    <td><span class="status-badge status-<?= $t['payment_status'] ?> payment-status"><?= ucfirst($t['payment_status']) ?></span></td>
                                    <td class="actions-cell">
                                        <a href="edit.php?id=<?= $t['id'] ?>" class="btn-edit" title="Edit"><i class="fas fa-edit"></i></a>
                                        <a href="delete.php?id=<?= $t['id'] ?>" class="btn-delete confirm-delete" title="Delete"><i class="fas fa-trash"></i></a>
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
