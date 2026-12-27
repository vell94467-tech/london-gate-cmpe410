<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Receive Payment';
$db = lg_getDB();

$serviceType = $_GET['type'] ?? '';
$serviceId = intval($_GET['id'] ?? 0);
$serviceInfo = null;

if ($serviceType && $serviceId) {
    $table = in_array($serviceType, ['ticket','visa','hotel']) ? $serviceType . 's' : '';
    if ($table) {
        $nameCol = $serviceType === 'ticket' ? 'passenger_name' : ($serviceType === 'visa' ? 'applicant_name' : 'guest_name');
        $stmt = $db->prepare("SELECT id, $nameCol as client_name, sale_price, currency, payment_status FROM $table WHERE id=?");
        $stmt->execute([$serviceId]);
        $serviceInfo = $stmt->fetch();
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['service_type'] ?? '';
    $sid = intval($_POST['service_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    
    // Validation
    if (!$type) {
        $error = '❌ Please select a Service Type';
    } elseif ($sid <= 0) {
        $error = '❌ Please enter a valid Service ID';
    } elseif ($amount <= 0) {
        $error = '❌ Please enter a valid Amount';
    } else {
        // Check if service exists
        $table = in_array($type, ['ticket','visa','hotel']) ? $type . 's' : '';
        $checkStmt = $db->prepare("SELECT id FROM $table WHERE id=?");
        $checkStmt->execute([$sid]);
        if (!$checkStmt->fetch()) {
            $error = "❌ {$type} with ID {$sid} not found";
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO payments (service_type, service_id, amount, currency, payment_method, payment_date, notes) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$type, $sid, $amount, $_POST['currency'], $_POST['payment_method'], $_POST['payment_date'], lg_sanitize($_POST['notes'])]);
                
                // Update payment status
                $totalPaid = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE service_type=? AND service_id=?");
                $totalPaid->execute([$type, $sid]);
                $paid = $totalPaid->fetchColumn();
                
                $saleStmt = $db->prepare("SELECT sale_price FROM $table WHERE id=?");
                $saleStmt->execute([$sid]);
                $sale = $saleStmt->fetchColumn();
                
                $status = 'unpaid';
                if ($paid >= $sale) $status = 'paid';
                elseif ($paid > 0) $status = 'partial';
                
                $db->prepare("UPDATE $table SET payment_status=? WHERE id=?")->execute([$status, $sid]);
                
                $success = "✅ Payment of " . lg_formatMoney($amount, $_POST['currency']) . " recorded successfully! Status updated to: <strong>{$status}</strong>";
                
                // Clear form after success
                $_POST = [];
            } catch (Exception $e) {
                $error = '❌ Error recording payment: ' . $e->getMessage();
            }
        }
    }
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
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="top-bar">
            <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
            <h1>💰 Receive Payment</h1>
            <div class="top-bar-right"><a href="list.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a></div>
        </div>
        <div class="content-area">
            <div class="card"><div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger" style="margin-bottom:20px; font-size: 16px; padding: 15px;">
                    <?= $error ?>
                </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                <div class="alert alert-success" style="margin-bottom:20px; font-size: 16px; padding: 15px;">
                    <?= $success ?><br><br>
                    <small>Redirecting to payments list in 3 seconds... <a href="list.php">Click here if not redirected</a></small>
                </div>
                <script>
                    setTimeout(() => { window.location.href = 'list.php'; }, 3000);
                </script>
                <?php else: ?>
                
                <?php if ($serviceInfo): ?>
                <div class="alert alert-info" style="margin-bottom:20px;">
                    <strong><?= ucfirst($serviceType) ?>:</strong> <?= lg_sanitize($serviceInfo['client_name']) ?> — 
                    Sale: <?= lg_formatMoney($serviceInfo['sale_price'], $serviceInfo['currency']) ?> — 
                    Status: <span class="status-badge status-<?= $serviceInfo['payment_status'] ?>"><?= ucfirst($serviceInfo['payment_status']) ?></span>
                </div>
                <?php endif; ?>
                
                <form method="POST" class="admin-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Service Type *</label>
                            <select name="service_type" required>
                                <option value="">-- Select --</option>
                                <option value="ticket" <?= (isset($_POST['service_type']) && $_POST['service_type']=='ticket')?'selected':($serviceType=='ticket'?'selected':'') ?>>Ticket</option>
                                <option value="visa" <?= (isset($_POST['service_type']) && $_POST['service_type']=='visa')?'selected':($serviceType=='visa'?'selected':'') ?>>Visa</option>
                                <option value="hotel" <?= (isset($_POST['service_type']) && $_POST['service_type']=='hotel')?'selected':($serviceType=='hotel'?'selected':'') ?>>Hotel</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Service ID *</label><input type="number" name="service_id" value="<?= isset($_POST['service_id']) ? $_POST['service_id'] : $serviceId ?>" required></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Amount *</label><input type="number" step="0.01" name="amount" value="<?= isset($_POST['amount']) ? $_POST['amount'] : '' ?>" required></div>
                        <div class="form-group"><label>Currency</label><select name="currency"><option value="USD" <?= (isset($_POST['currency']) && $_POST['currency']=='USD')?'selected':'' ?>>USD</option><option value="IQD" <?= (isset($_POST['currency']) && $_POST['currency']=='IQD')?'selected':'' ?>>IQD</option></select></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Payment Method</label><select name="payment_method"><option value="cash" <?= (isset($_POST['payment_method']) && $_POST['payment_method']=='cash')?'selected':'' ?>>Cash</option><option value="bank_transfer" <?= (isset($_POST['payment_method']) && $_POST['payment_method']=='bank_transfer')?'selected':'' ?>>Bank Transfer</option><option value="card" <?= (isset($_POST['payment_method']) && $_POST['payment_method']=='card')?'selected':'' ?>>Card</option><option value="other" <?= (isset($_POST['payment_method']) && $_POST['payment_method']=='other')?'selected':'' ?>>Other</option></select></div>
                        <div class="form-group"><label>Date *</label><input type="date" name="payment_date" value="<?= isset($_POST['payment_date']) ? $_POST['payment_date'] : date('Y-m-d') ?>" required></div>
                    </div>
                    <div class="form-group"><label>Notes</label><textarea name="notes" rows="2"><?= isset($_POST['notes']) ? lg_sanitize($_POST['notes']) : '' ?></textarea></div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Record Payment</button>
                </form>
                
                <?php endif; ?>
            </div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
