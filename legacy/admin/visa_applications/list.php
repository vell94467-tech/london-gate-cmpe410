<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$pageTitle = 'Visa Applications';
$db = lg_getDB();

$sql = "
    SELECT
        va.id,
        va.customer_name,
        va.phone_number,
        va.destination_country,
        va.travel_date,
        va.applying_date,
        va.notes,
        va.total_price,
        va.created_at,
        s.company_name AS supplier_name,
        COALESCE(GROUP_CONCAT(CONCAT(vas.service_name, ' ($', FORMAT(vas.price, 2), ')') ORDER BY vas.id SEPARATOR ', '), '') AS services_selected
    FROM visa_applications va
    LEFT JOIN visa_application_services vas ON va.id = vas.application_id
    LEFT JOIN suppliers s ON va.supplier_id = s.id
    GROUP BY va.id, va.customer_name, va.phone_number, va.destination_country, va.travel_date, va.applying_date, va.notes, va.total_price, va.created_at, s.company_name
    ORDER BY va.id DESC
";

$applications = $db->query($sql)->fetchAll();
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
            <h1>Visa Application Services</h1>
            <div class="top-bar-right">
                <a href="create.php" class="btn btn-primary btn-sm"><i class="fas fa-plus"></i> New Application</a>
            </div>
        </div>

        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2>All Applications</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Customer Name</th>
                                    <th>Phone</th>
                                    <th>Destination</th>
                                    <th>Travel Date</th>
                                    <th>Applying Date</th>
                                    <th>Supplier</th>
                                    <th>Services Selected</th>
                                    <th>Notes</th>
                                    <th>Total Price</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($applications)): ?>
                                    <tr>
                                        <td colspan="11" style="text-align:center;color:#999;">No applications yet</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($applications as $row): ?>
                                        <tr>
                                            <td><?= (int)$row['id'] ?></td>
                                            <td><?= lg_sanitize($row['customer_name']) ?></td>
                                            <td><?= lg_sanitize($row['phone_number'] ?? '') ?></td>
                                            <td><?= lg_sanitize($row['destination_country']) ?></td>
                                            <td><?= lg_sanitize($row['travel_date'] ?? '') ?></td>
                                            <td><?= lg_sanitize($row['applying_date'] ?? '') ?></td>
                                            <td><?= lg_sanitize($row['supplier_name'] ?? 'N/A') ?></td>
                                            <td><?= lg_sanitize($row['services_selected']) ?></td>
                                            <td><?= lg_sanitize($row['notes'] ?? '') ?></td>
                                            <td><?= lg_formatMoney((float)$row['total_price'], 'USD') ?></td>
                                            <td><?= lg_sanitize(date('Y-m-d', strtotime($row['created_at']))) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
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
