<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Create Ticket';

$db = lg_getDB();
$customers = $db->query("SELECT id, name, role FROM customers ORDER BY name")->fetchAll();
$suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = lg_sanitize($_POST['date'] ?? date('Y-m-d'));
    $customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $customer_role = lg_sanitize($_POST['customer_role'] ?? '');
    $passenger_name = lg_sanitize($_POST['passenger_name'] ?? '');
    $phone = lg_sanitize($_POST['phone'] ?? '');
    $pnr = lg_sanitize($_POST['pnr'] ?? '');
    $ticket_number = lg_sanitize($_POST['ticket_number'] ?? '');
    $airline = lg_sanitize($_POST['airline'] ?? '');
    $route = lg_sanitize($_POST['route'] ?? '');
    $travel_date = !empty($_POST['travel_date']) ? lg_sanitize($_POST['travel_date']) : null;
    $sale_price = (float)($_POST['sale_price'] ?? 0);
    $cost_price = (float)($_POST['cost_price'] ?? 0);
    $profit = $sale_price - $cost_price;
    $currency = lg_sanitize($_POST['currency'] ?? 'USD');
    $amount_received = (float)($_POST['amount_received'] ?? 0);
    $notes = lg_sanitize($_POST['notes'] ?? '');
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;

    $payment_status = 'unpaid';
    if ($amount_received >= $sale_price && $sale_price > 0) $payment_status = 'paid';
    elseif ($amount_received > 0) $payment_status = 'partial';

    $stmt = $db->prepare("INSERT INTO tickets (date, customer_id, customer_role, passenger_name, phone, pnr, ticket_number, airline, route, travel_date, sale_price, cost_price, profit, currency, amount_received, payment_status, supplier_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$date, $customer_id, $customer_role, $passenger_name, $phone, $pnr, $ticket_number, $airline, $route, $travel_date, $sale_price, $cost_price, $profit, $currency, $amount_received, $payment_status, $supplier_id, $notes]);

    lg_setFlash('success', 'Ticket created successfully!');
    lg_redirect(APP_URL . '/admin/tickets/list.php');
}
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
            <h1>✈️ Create Ticket</h1>
            <div class="top-bar-right">
                <a href="list.php" class="btn btn-outline btn-sm">← Back to List</a>
            </div>
        </div>

        <div class="content-area">
            <div class="card">
                <div class="card-body">
                    <form method="POST" class="admin-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" name="date" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Customer</label>
                                <select name="customer_id">
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= lg_sanitize($c['name']) ?> (<?= $c['role'] ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Passenger Name *</label>
                                <input type="text" name="passenger_name" required>
                            </div>
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone">
                            </div>
                        </div>
                        <div class="form-grid-3">
                            <div class="form-group">
                                <label>PNR</label>
                                <input type="text" name="pnr">
                            </div>
                            <div class="form-group">
                                <label>Ticket Number</label>
                                <input type="text" name="ticket_number">
                            </div>
                            <div class="form-group">
                                <label>Airline</label>
                                <input type="text" name="airline">
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Route</label>
                                <input type="text" name="route" placeholder="e.g., EBL → IST → LHR">
                            </div>
                            <div class="form-group">
                                <label>Travel Date</label>
                                <input type="date" name="travel_date">
                            </div>
                        </div>
                        <div class="form-grid-3">
                            <div class="form-group">
                                <label>Sale Price</label>
                                <input type="number" name="sale_price" id="sale_price" step="0.01" value="0">
                            </div>
                            <div class="form-group">
                                <label>Cost Price</label>
                                <input type="number" name="cost_price" id="cost_price" step="0.01" value="0">
                            </div>
                            <div class="form-group">
                                <label>Profit (auto)</label>
                                <input type="number" name="profit" id="profit" step="0.01" value="0" readonly style="background:#f0f2f5;">
                            </div>
                        </div>
                        <div class="form-grid-3">
                            <div class="form-group">
                                <label>Currency</label>
                                <select name="currency" id="currency">
                                    <option value="USD">USD</option>
                                    <option value="IQD">IQD</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Amount Received</label>
                                <input type="number" name="amount_received" step="0.01" value="0">
                            </div>
                            <div class="form-group">
                                <label>Customer Role</label>
                                <select name="customer_role">
                                    <option value="customer">Customer</option>
                                    <option value="agent">Agent</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Supplier</label>
                                <select name="supplier_id">
                                    <option value="">-- None --</option>
                                    <?php foreach ($suppliers as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= lg_sanitize($s['company_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="notes"></textarea>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Create Ticket</button>
                            <a href="list.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script src="<?= APP_URL ?>/assets/js/currency.js"></script>
    <script>window.APP_URL = '<?= APP_URL ?>';</script>
</body>
</html>
