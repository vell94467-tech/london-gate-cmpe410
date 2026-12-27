<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$db = lg_getDB();

$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM customers WHERE id=?");
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) { lg_setFlash('error', 'Customer not found'); lg_redirect('list.php'); }

$tickets = $db->prepare("SELECT * FROM tickets WHERE customer_id=? ORDER BY id DESC");
$tickets->execute([$id]);
$tickets = $tickets->fetchAll();

$visas = $db->prepare("SELECT * FROM visas WHERE customer_id=? ORDER BY id DESC");
$visas->execute([$id]);
$visas = $visas->fetchAll();

$hotels = $db->prepare("SELECT * FROM hotels WHERE customer_id=? ORDER BY id DESC");
$hotels->execute([$id]);
$hotels = $hotels->fetchAll();

$pageTitle = 'Customer: ' . $customer['name'];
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
            <h1>👤 <?= lg_sanitize($customer['name']) ?></h1>
            <div class="top-bar-right"><a href="list.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a></div>
        </div>
        <div class="content-area">
            <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr);">
                <div class="stat-card"><div class="stat-icon" style="background:#4361ee22;color:#4361ee;"><i class="fas fa-user"></i></div><div class="stat-info"><span class="stat-label">Role</span><span class="stat-value"><?= ucfirst($customer['role']) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#f7264622;color:#f72646;"><i class="fas fa-plane"></i></div><div class="stat-info"><span class="stat-label">Tickets</span><span class="stat-value"><?= count($tickets) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#2ec4b622;color:#2ec4b6;"><i class="fas fa-passport"></i></div><div class="stat-info"><span class="stat-label">Visas</span><span class="stat-value"><?= count($visas) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#ff922b22;color:#ff922b;"><i class="fas fa-hotel"></i></div><div class="stat-info"><span class="stat-label">Hotels</span><span class="stat-value"><?= count($hotels) ?></span></div></div>
            </div>
            <div class="card" style="margin-bottom:20px;"><div class="card-header"><h3>Contact Info</h3></div><div class="card-body">
                <p><strong>Phone:</strong> <?= lg_sanitize($customer['phone']) ?></p>
                <p><strong>Email:</strong> <?= lg_sanitize($customer['email']) ?></p>
                <p><strong>Address:</strong> <?= lg_sanitize($customer['address']) ?></p>
                <p><strong>Notes:</strong> <?= lg_sanitize($customer['notes']) ?></p>
            </div></div>

            <?php if (!empty($tickets)): ?>
            <div class="card" style="margin-bottom:20px;"><div class="card-header"><h3>✈️ Tickets</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table"><thead><tr><th>#</th><th>Passenger</th><th>Route</th><th>Date</th><th>Sale</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($tickets as $t): ?>
                <tr><td><?= $t['id'] ?></td><td><?= lg_sanitize($t['passenger_name']) ?></td><td><?= lg_sanitize($t['route']) ?></td><td><?= $t['travel_date'] ?></td><td><?= lg_formatMoney($t['sale_price'], $t['currency']) ?></td><td><span class="status-badge status-<?= $t['payment_status'] ?>"><?= ucfirst($t['payment_status']) ?></span></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div></div></div>
            <?php endif; ?>

            <?php if (!empty($visas)): ?>
            <div class="card" style="margin-bottom:20px;"><div class="card-header"><h3>📋 Visas</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table"><thead><tr><th>#</th><th>Applicant</th><th>Type</th><th>Country</th><th>Sale</th><th>App Status</th><th>Payment</th></tr></thead><tbody>
                <?php foreach ($visas as $v): ?>
                <tr><td><?= $v['id'] ?></td><td><?= lg_sanitize($v['applicant_name']) ?></td><td><?= lg_sanitize($v['visa_type']) ?></td><td><?= lg_sanitize($v['country']) ?></td><td><?= lg_formatMoney($v['sale_price'], $v['currency']) ?></td><td><span class="status-badge status-<?= $v['application_status'] ?>"><?= ucfirst($v['application_status']) ?></span></td><td><span class="status-badge status-<?= $v['payment_status'] ?>"><?= ucfirst($v['payment_status']) ?></span></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div></div></div>
            <?php endif; ?>

            <?php if (!empty($hotels)): ?>
            <div class="card"><div class="card-header"><h3>🏨 Hotels</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table"><thead><tr><th>#</th><th>Guest</th><th>Hotel</th><th>Check-in</th><th>Check-out</th><th>Sale</th><th>Status</th></tr></thead><tbody>
                <?php foreach ($hotels as $h): ?>
                <tr><td><?= $h['id'] ?></td><td><?= lg_sanitize($h['guest_name']) ?></td><td><?= lg_sanitize($h['hotel_name']) ?></td><td><?= $h['check_in'] ?></td><td><?= $h['check_out'] ?></td><td><?= lg_formatMoney($h['sale_price'], $h['currency']) ?></td><td><span class="status-badge status-<?= $h['payment_status'] ?>"><?= ucfirst($h['payment_status']) ?></span></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div></div></div>
            <?php endif; ?>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
