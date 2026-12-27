<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$db = lg_getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM visas WHERE id=?");
$stmt->execute([$id]);
$visa = $stmt->fetch();
if (!$visa) { lg_setFlash('danger', 'Visa not found.'); lg_redirect(APP_URL . '/admin/visas/list.php'); }

$customers = $db->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();
$suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $customer_role = lg_sanitize($_POST['customer_role'] ?? 'customer');
    $applicant_name = lg_sanitize($_POST['applicant_name'] ?? '');
    $phone = lg_sanitize($_POST['phone'] ?? '');
    $visa_type = lg_sanitize($_POST['visa_type'] ?? '');
    $country = lg_sanitize($_POST['country'] ?? '');
    $reference_number = lg_sanitize($_POST['reference_number'] ?? '');
    $sale_price = (float)($_POST['sale_price'] ?? 0);
    $cost_price = (float)($_POST['cost_price'] ?? 0);
    $profit = $sale_price - $cost_price;
    $processed_by = lg_sanitize($_POST['processed_by'] ?? 'in_house');
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $currency = lg_sanitize($_POST['currency'] ?? 'USD');
    $amount_received = (float)($_POST['amount_received'] ?? 0);
    $payment_status = lg_sanitize($_POST['payment_status'] ?? 'unpaid');
    $application_status = lg_sanitize($_POST['application_status'] ?? 'pending');
    $notes = lg_sanitize($_POST['notes'] ?? '');
    $visa_date = lg_sanitize($_POST['visa_date'] ?? '');

    $stmt = $db->prepare("UPDATE visas SET customer_id=?, customer_role=?, applicant_name=?, phone=?, visa_type=?, country=?, reference_number=?, sale_price=?, cost_price=?, profit=?, processed_by=?, supplier_id=?, currency=?, amount_received=?, payment_status=?, application_status=?, notes=?, visa_date=? WHERE id=?");
    $stmt->execute([$customer_id, $customer_role, $applicant_name, $phone, $visa_type, $country, $reference_number, $sale_price, $cost_price, $profit, $processed_by, $supplier_id, $currency, $amount_received, $payment_status, $application_status, $notes, $visa_date, $id]);

    lg_setFlash('success', 'Visa updated!');
    lg_redirect(APP_URL . '/admin/visas/list.php');
}
$pageTitle = 'Edit Visa';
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
            <h1>🛂 Edit Visa #<?= $id ?></h1>
            <div class="top-bar-right"><a href="list.php" class="btn btn-outline btn-sm">← Back</a></div>
        </div>
        <div class="content-area">
            <div class="card"><div class="card-body">
                <form method="POST" class="admin-form">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Customer</label>
                            <select name="customer_id">
                                <option value="">Select</option>
                                <?php foreach ($customers as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $visa['customer_id']==$c['id']?'selected':'' ?>><?= lg_sanitize($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Customer Role</label>
                            <select name="customer_role">
                                <option value="customer" <?= ($visa['customer_role'] ?? '')==='customer'?'selected':'' ?>>Customer</option>
                                <option value="agent" <?= ($visa['customer_role'] ?? '')==='agent'?'selected':'' ?>>Agent</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Applicant Name *</label>
                            <input type="text" name="applicant_name" value="<?= lg_sanitize($visa['applicant_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" value="<?= lg_sanitize($visa['phone'] ?? '') ?>" placeholder="e.g. 0750 123 4567">
                        </div>
                    </div>
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>Visa Type</label>
                            <select name="visa_type">
                                <?php foreach (['tourist','business','work','student','medical','transit'] as $vt): ?>
                                    <option value="<?= $vt ?>" <?= $visa['visa_type']===$vt?'selected':'' ?>><?= ucfirst($vt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Country</label>
                            <input type="text" name="country" value="<?= lg_sanitize($visa['country'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Reference Number</label>
                            <input type="text" name="reference_number" value="<?= lg_sanitize($visa['reference_number']) ?>">
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Visa Date</label>
                            <input type="text" name="visa_date" value="<?= lg_sanitize($visa['visa_date'] ?? '') ?>" placeholder="e.g. 03/14/2026">
                        </div>
                    </div>
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>Sale Price</label>
                            <input type="number" name="sale_price" id="sale_price" step="0.01" value="<?= $visa['sale_price'] ?>">
                        </div>
                        <div class="form-group">
                            <label>Cost Price</label>
                            <input type="number" name="cost_price" id="cost_price" step="0.01" value="<?= $visa['cost_price'] ?>">
                        </div>
                        <div class="form-group">
                            <label>Profit</label>
                            <input type="number" id="profit" step="0.01" value="<?= $visa['profit'] ?>" readonly style="background:#f0f2f5;">
                        </div>
                    </div>
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>Processed By</label>
                            <select name="processed_by">
                                <option value="in_house" <?= ($visa['processed_by'] ?? '')==='in_house'?'selected':'' ?>>In-House</option>
                                <option value="supplier" <?= ($visa['processed_by'] ?? '')==='supplier'?'selected':'' ?>>Supplier</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Supplier</label>
                            <select name="supplier_id">
                                <option value="">Select</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= $s['id'] ?>" <?= $visa['supplier_id']==$s['id']?'selected':'' ?>><?= lg_sanitize($s['company_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Currency</label>
                            <select name="currency">
                                <option value="USD" <?= $visa['currency']==='USD'?'selected':'' ?>>USD</option>
                                <option value="IQD" <?= $visa['currency']==='IQD'?'selected':'' ?>>IQD</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label>Amount Received</label>
                            <input type="number" name="amount_received" step="0.01" value="<?= $visa['amount_received'] ?? 0 ?>">
                        </div>
                        <div class="form-group">
                            <label>Payment Status</label>
                            <select name="payment_status">
                                <?php foreach (['unpaid','partial','paid'] as $ps): ?>
                                    <option value="<?= $ps ?>" <?= $visa['payment_status']===$ps?'selected':'' ?>><?= ucfirst($ps) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Application Status</label>
                            <select name="application_status">
                                <?php foreach (['pending','processing','approved','rejected'] as $as): ?>
                                    <option value="<?= $as ?>" <?= $visa['application_status']===$as?'selected':'' ?>><?= ucfirst($as) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes"><?= lg_sanitize($visa['notes']) ?></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Update Visa</button>
                        <a href="list.php" class="btn btn-outline">Cancel</a>
                    </div>
                </form>
            </div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
