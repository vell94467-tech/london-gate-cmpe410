<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
lg_requireLogin();
$pageTitle = 'WhatsApp Messages';
$db = lg_getDB();

$messages = $db->query("SELECT w.*, c.name as customer_name FROM whatsapp_messages w LEFT JOIN customers c ON w.customer_id=c.id ORDER BY w.id DESC LIMIT 100")->fetchAll();
$customers = $db->query("SELECT id, name, phone FROM customers WHERE phone IS NOT NULL AND phone != '' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = preg_replace('/[^0-9]/', '', $_POST['phone']);
    $message = lg_sanitize($_POST['message']);
    $customerId = intval($_POST['customer_id']) ?: null;
    
    // Log the message
    $stmt = $db->prepare("INSERT INTO whatsapp_messages (customer_id, phone, message, direction, status) VALUES (?,?,?,?,?)");
    $stmt->execute([$customerId, $phone, $message, 'outgoing', 'sent']);
    
    // Redirect to WhatsApp
    $waUrl = "https://wa.me/" . $phone . "?text=" . urlencode($message);
    lg_setFlash('success', 'Message logged. Redirecting to WhatsApp...');
    echo "<script>window.open('" . $waUrl . "', '_blank'); window.location.href='send.php';</script>";
    throw new \App\Legacy\LegacyExit;
}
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
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
            <h1><i class="fab fa-whatsapp" style="color:#25d366;"></i> WhatsApp Messages</h1>
        </div>
        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?><div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div><?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div class="card"><div class="card-header"><h3>Send Message</h3></div><div class="card-body">
                    <form method="POST" class="admin-form">
                        <div class="form-group">
                            <label>Customer</label>
                            <select name="customer_id" id="customerSelect" onchange="fillPhone()">
                                <option value="">-- Select or enter phone manually --</option>
                                <?php foreach ($customers as $c): ?>
                                <option value="<?= $c['id'] ?>" data-phone="<?= lg_sanitize($c['phone']) ?>"><?= lg_sanitize($c['name']) ?> (<?= lg_sanitize($c['phone']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group"><label>Phone Number *</label><input type="text" name="phone" id="phoneInput" required placeholder="e.g. 9647501874006"></div>
                        <div class="form-group"><label>Message *</label><textarea name="message" rows="4" required placeholder="Type your message..."></textarea></div>
                        <div style="display:flex;gap:10px;">
                            <button type="submit" class="btn btn-primary" style="background:#25d366;border-color:#25d366;"><i class="fab fa-whatsapp"></i> Send via WhatsApp</button>
                        </div>
                    </form>
                    <div style="margin-top:20px;">
                        <h4>Quick Templates</h4>
                        <div style="display:flex;flex-wrap:wrap;gap:5px;margin-top:10px;">
                            <button class="btn btn-sm btn-secondary" onclick="setMsg('Hello! Your ticket has been booked successfully. Thank you for choosing <?= COMPANY_NAME ?>!')">Ticket Booked</button>
                            <button class="btn btn-sm btn-secondary" onclick="setMsg('Hello! Your visa application has been submitted. We will update you on the progress. - <?= COMPANY_NAME ?>')">Visa Submitted</button>
                            <button class="btn btn-sm btn-secondary" onclick="setMsg('Hello! Your hotel reservation has been confirmed. - <?= COMPANY_NAME ?>')">Hotel Confirmed</button>
                            <button class="btn btn-sm btn-secondary" onclick="setMsg('Hello! This is a friendly reminder about your pending payment. Please arrange it at your earliest convenience. - <?= COMPANY_NAME ?>')">Payment Reminder</button>
                            <button class="btn btn-sm btn-secondary" onclick="setMsg('Hello! Your visa has been approved! Congratulations! - <?= COMPANY_NAME ?>')">Visa Approved</button>
                        </div>
                    </div>
                </div></div>

                <div class="card"><div class="card-header"><h3>Message History</h3></div><div class="card-body"><div class="table-responsive" style="max-height:500px;overflow-y:auto;">
                    <table class="data-table">
                        <thead><tr><th>Date</th><th>Customer</th><th>Phone</th><th>Message</th><th>Dir</th></tr></thead>
                        <tbody>
                            <?php if (empty($messages)): ?>
                            <tr><td colspan="5" style="text-align:center;color:#999;">No messages yet</td></tr>
                            <?php else: foreach ($messages as $m): ?>
                            <tr>
                                <td style="white-space:nowrap;"><?= date('M d, H:i', strtotime($m['created_at'])) ?></td>
                                <td><?= lg_sanitize($m['customer_name'] ?? '-') ?></td>
                                <td><?= lg_sanitize($m['phone']) ?></td>
                                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;"><?= lg_sanitize($m['message']) ?></td>
                                <td><span class="status-badge" style="background:<?= $m['direction']=='outgoing'?'#25d366':'#4361ee' ?>;color:white;"><?= $m['direction'] ?></span></td>
                            </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div></div></div>
            </div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
    function fillPhone() {
        const sel = document.getElementById('customerSelect');
        const opt = sel.options[sel.selectedIndex];
        if (opt.dataset.phone) {
            document.getElementById('phoneInput').value = opt.dataset.phone;
        }
    }
    function setMsg(msg) {
        document.querySelector('textarea[name="message"]').value = msg;
    }
    </script>
</body>
</html>
