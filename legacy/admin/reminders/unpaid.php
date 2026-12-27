<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Payment Reminders';
$db = lg_getDB();

$ticketDays = isset($_GET['ticket_days']) ? max(1, (int)$_GET['ticket_days']) : TICKET_REMINDER_DAYS;
$visaDays = isset($_GET['visa_days']) ? max(1, (int)$_GET['visa_days']) : VISA_REMINDER_DAYS;
$hotelDays = isset($_GET['hotel_days']) ? max(1, (int)$_GET['hotel_days']) : 7;

// Unpaid tickets older than X days
$unpaidTickets = $db->query("SELECT t.*, c.name as customer_name, c.phone as customer_phone, DATEDIFF(NOW(), t.created_at) as days_overdue 
    FROM tickets t LEFT JOIN customers c ON t.customer_id=c.id 
    WHERE t.payment_status IN ('unpaid','partial') AND DATEDIFF(NOW(), t.created_at) >= $ticketDays 
    ORDER BY days_overdue DESC")->fetchAll();

// Unpaid visas older than X days
$unpaidVisas = $db->query("SELECT v.*, c.name as customer_name, c.phone as customer_phone, DATEDIFF(NOW(), v.created_at) as days_overdue 
    FROM visas v LEFT JOIN customers c ON v.customer_id=c.id 
    WHERE v.payment_status IN ('unpaid','partial') AND DATEDIFF(NOW(), v.created_at) >= $visaDays 
    ORDER BY days_overdue DESC")->fetchAll();

// Unpaid hotels
$unpaidHotels = $db->query("SELECT h.*, c.name as customer_name, c.phone as customer_phone, DATEDIFF(NOW(), h.created_at) as days_overdue 
    FROM hotels h LEFT JOIN customers c ON h.customer_id=c.id 
    WHERE h.payment_status IN ('unpaid','partial') AND DATEDIFF(NOW(), h.created_at) >= $hotelDays 
    ORDER BY days_overdue DESC")->fetchAll();

// Upcoming ticket travel dates (next 14 days)
$upcomingTickets = $db->query("SELECT t.*, c.name as customer_name FROM tickets t LEFT JOIN customers c ON t.customer_id=c.id 
    WHERE t.travel_date >= CURDATE() AND t.travel_date <= DATE_ADD(CURDATE(), INTERVAL 14 DAY) 
    ORDER BY t.travel_date ASC")->fetchAll();

// Upcoming hotel check-ins (next 14 days)
$upcomingHotels = $db->query("SELECT h.*, c.name as customer_name FROM hotels h LEFT JOIN customers c ON h.customer_id=c.id 
    WHERE h.check_in >= CURDATE() AND h.check_in <= DATE_ADD(CURDATE(), INTERVAL 14 DAY) 
    ORDER BY h.check_in ASC")->fetchAll();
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
            <h1>🔔 Payment Reminders</h1>
        </div>
        <div class="content-area">
            <div class="filter-bar" style="margin-bottom:20px;">
                <form method="GET" style="display:inline-flex;gap:15px;align-items:center;flex-wrap:wrap;">
                    <label>Tickets overdue:
                        <select name="ticket_days" style="padding:5px;border-radius:4px;border:1px solid #ddd;">
                            <?php foreach ([7,14,21,30] as $d): ?>
                            <option value="<?= $d ?>" <?= $ticketDays==$d?'selected':'' ?>><?= $d ?> days</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Visas overdue:
                        <select name="visa_days" style="padding:5px;border-radius:4px;border:1px solid #ddd;">
                            <?php foreach ([7,14,21,30] as $d): ?>
                            <option value="<?= $d ?>" <?= $visaDays==$d?'selected':'' ?>><?= $d ?> days</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Hotels overdue:
                        <select name="hotel_days" style="padding:5px;border-radius:4px;border:1px solid #ddd;">
                            <?php foreach ([7,14,21,30] as $d): ?>
                            <option value="<?= $d ?>" <?= $hotelDays==$d?'selected':'' ?>><?= $d ?> days</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                </form>
            </div>

            <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr); margin-bottom:20px;">
                <div class="stat-card"><div class="stat-icon" style="background:#f7264622;color:#f72646;"><i class="fas fa-plane"></i></div><div class="stat-info"><span class="stat-label">Overdue Tickets (><?= $ticketDays ?>d)</span><span class="stat-value"><?= count($unpaidTickets) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#ff922b22;color:#ff922b;"><i class="fas fa-passport"></i></div><div class="stat-info"><span class="stat-label">Overdue Visas (><?= $visaDays ?>d)</span><span class="stat-value"><?= count($unpaidVisas) ?></span></div></div>
                <div class="stat-card"><div class="stat-icon" style="background:#845ef722;color:#845ef7;"><i class="fas fa-hotel"></i></div><div class="stat-info"><span class="stat-label">Overdue Hotels (><?= $hotelDays ?>d)</span><span class="stat-value"><?= count($unpaidHotels) ?></span></div></div>
            </div>

            <?php if (!empty($unpaidTickets)): ?>
            <div class="card" style="margin-bottom:20px;"><div class="card-header" style="background:#fff3f3;"><h3 style="color:#f72646;">⚠️ Overdue Ticket Payments</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Customer</th><th>Passenger</th><th>Travel Date</th><th>Sale</th><th>Status</th><th>Days Overdue</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($unpaidTickets as $t): ?>
                        <tr>
                            <td><?= $t['id'] ?></td>
                            <td><?= lg_sanitize($t['customer_name']) ?></td>
                            <td><?= lg_sanitize($t['passenger_name']) ?></td>
                            <td><?= $t['travel_date'] ? date('d M Y', strtotime($t['travel_date'])) : '—' ?></td>
                            <td><?= lg_formatMoney($t['sale_price'], $t['currency']) ?></td>
                            <td><span class="status-badge status-<?= $t['payment_status'] ?>"><?= ucfirst($t['payment_status']) ?></span></td>
                            <td><strong style="color:red;"><?= $t['days_overdue'] ?> days</strong></td>
                            <td>
                                <a href="../payments/receive.php?type=ticket&id=<?= $t['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-dollar-sign"></i></a>
                                <?php if ($t['customer_phone']): ?>
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $t['customer_phone']) ?>?text=<?= urlencode('Hello, this is a reminder about your pending ticket payment of ' . lg_formatMoney($t['sale_price'], $t['currency']) . '. Please arrange payment at your earliest convenience. - ' . COMPANY_NAME) ?>" target="_blank" class="btn btn-sm" style="background:#25d366;color:white;"><i class="fab fa-whatsapp"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div></div>
            <?php endif; ?>

            <?php if (!empty($unpaidVisas)): ?>
            <div class="card" style="margin-bottom:20px;"><div class="card-header" style="background:#fff8f0;"><h3 style="color:#ff922b;">⚠️ Overdue Visa Payments</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Customer</th><th>Applicant</th><th>Country</th><th>Created</th><th>Sale</th><th>Status</th><th>Days Overdue</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($unpaidVisas as $v): ?>
                        <tr>
                            <td><?= $v['id'] ?></td>
                            <td><?= lg_sanitize($v['customer_name']) ?></td>
                            <td><?= lg_sanitize($v['applicant_name']) ?></td>
                            <td><?= lg_sanitize($v['country']) ?></td>
                            <td><?= date('d M Y', strtotime($v['created_at'])) ?></td>
                            <td><?= lg_formatMoney($v['sale_price'], $v['currency']) ?></td>
                            <td><span class="status-badge status-<?= $v['payment_status'] ?>"><?= ucfirst($v['payment_status']) ?></span></td>
                            <td><strong style="color:red;"><?= $v['days_overdue'] ?> days</strong></td>
                            <td>
                                <a href="../payments/receive.php?type=visa&id=<?= $v['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-dollar-sign"></i></a>
                                <?php if ($v['customer_phone']): ?>
                                <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $v['customer_phone']) ?>?text=<?= urlencode('Hello, this is a reminder about your pending visa payment of ' . lg_formatMoney($v['sale_price'], $v['currency']) . '. Please arrange payment at your earliest convenience. - ' . COMPANY_NAME) ?>" target="_blank" class="btn btn-sm" style="background:#25d366;color:white;"><i class="fab fa-whatsapp"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div></div>
            <?php endif; ?>

            <?php if (!empty($unpaidHotels)): ?>
            <div class="card" style="margin-bottom:20px;"><div class="card-header" style="background:#f3f0ff;"><h3 style="color:#845ef7;">⚠️ Overdue Hotel Payments</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>#</th><th>Customer</th><th>Guest</th><th>Hotel</th><th>Check-in</th><th>Check-out</th><th>Sale</th><th>Status</th><th>Days Overdue</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($unpaidHotels as $h): ?>
                        <tr>
                            <td><?= $h['id'] ?></td>
                            <td><?= lg_sanitize($h['customer_name']) ?></td>
                            <td><?= lg_sanitize($h['guest_name']) ?></td>
                            <td><?= lg_sanitize($h['hotel_name']) ?></td>
                            <td><?= $h['check_in'] ? date('d M Y', strtotime($h['check_in'])) : '—' ?></td>
                            <td><?= $h['check_out'] ? date('d M Y', strtotime($h['check_out'])) : '—' ?></td>
                            <td><?= lg_formatMoney($h['sale_price'], $h['currency']) ?></td>
                            <td><span class="status-badge status-<?= $h['payment_status'] ?>"><?= ucfirst($h['payment_status']) ?></span></td>
                            <td><strong style="color:red;"><?= $h['days_overdue'] ?> days</strong></td>
                            <td>
                                <a href="../payments/receive.php?type=hotel&id=<?= $h['id'] ?>" class="btn btn-primary btn-sm"><i class="fas fa-dollar-sign"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div></div>
            <?php endif; ?>

            <?php if (!empty($upcomingTickets)): ?>
            <div class="card" style="margin-bottom:20px;"><div class="card-header" style="background:#f0f7ff;"><h3 style="color:#4361ee;">📅 Upcoming Travel Dates (Next 14 Days)</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Customer</th><th>Passenger</th><th>Route</th><th>Travel Date</th><th>Payment</th></tr></thead>
                    <tbody>
                        <?php foreach ($upcomingTickets as $t): ?>
                        <tr>
                            <td><?= lg_sanitize($t['customer_name']) ?></td>
                            <td><?= lg_sanitize($t['passenger_name']) ?></td>
                            <td><?= lg_sanitize($t['route'] ?? '') ?></td>
                            <td><strong><?= date('d M Y', strtotime($t['travel_date'])) ?></strong></td>
                            <td><span class="status-badge status-<?= $t['payment_status'] ?>"><?= ucfirst($t['payment_status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div></div>
            <?php endif; ?>

            <?php if (!empty($upcomingHotels)): ?>
            <div class="card" style="margin-bottom:20px;"><div class="card-header" style="background:#f0f7ff;"><h3 style="color:#4361ee;">🏨 Upcoming Hotel Check-ins (Next 14 Days)</h3></div><div class="card-body"><div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Customer</th><th>Guest</th><th>Hotel</th><th>Check-in</th><th>Check-out</th><th>Payment</th></tr></thead>
                    <tbody>
                        <?php foreach ($upcomingHotels as $h): ?>
                        <tr>
                            <td><?= lg_sanitize($h['customer_name']) ?></td>
                            <td><?= lg_sanitize($h['guest_name']) ?></td>
                            <td><?= lg_sanitize($h['hotel_name']) ?></td>
                            <td><strong><?= date('d M Y', strtotime($h['check_in'])) ?></strong></td>
                            <td><?= $h['check_out'] ? date('d M Y', strtotime($h['check_out'])) : '—' ?></td>
                            <td><span class="status-badge status-<?= $h['payment_status'] ?>"><?= ucfirst($h['payment_status']) ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div></div>
            <?php endif; ?>

            <?php if (empty($unpaidTickets) && empty($unpaidVisas) && empty($unpaidHotels)): ?>
            <div class="card"><div class="card-body" style="text-align:center;padding:40px;color:#2ec4b6;">
                <i class="fas fa-check-circle" style="font-size:48px;"></i>
                <h3 style="margin-top:10px;">All caught up! No overdue payments.</h3>
            </div></div>
            <?php endif; ?>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
