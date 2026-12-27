<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$db = lg_getDB();

$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM hotels WHERE id=?");
$stmt->execute([$id]);
$hotel = $stmt->fetch();
if (!$hotel) { lg_setFlash('error', 'Hotel not found'); lg_redirect('list.php'); }

$customers = $db->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();
$suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sale = floatval($_POST['sale_price']);
    $cost = floatval($_POST['cost_price']);
    $stmt = $db->prepare("UPDATE hotels SET customer_id=?, guest_name=?, hotel_name=?, city=?, country=?, purchase_date=?, check_in=?, check_out=?, rooms=?, sale_price=?, cost_price=?, profit=?, currency=?, payment_status=?, confirmation_number=?, supplier_id=?, notes=? WHERE id=?");
    $stmt->execute([
        $_POST['customer_id'] ?: null, lg_sanitize($_POST['guest_name']), lg_sanitize($_POST['hotel_name']),
        lg_sanitize($_POST['city']), lg_sanitize($_POST['country']), lg_sanitize($_POST['purchase_date']), $_POST['check_in'], $_POST['check_out'],
        intval($_POST['rooms']), $sale, $cost, $sale - $cost,
        $_POST['currency'], $_POST['payment_status'], lg_sanitize($_POST['confirmation_number']),
        $_POST['supplier_id'] ?: null, lg_sanitize($_POST['notes']), $id
    ]);
    lg_setFlash('success', 'Hotel booking updated');
    lg_redirect('list.php');
}
$pageTitle = 'Edit Hotel';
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
            <h1>🏨 Edit Hotel Booking</h1>
            <div class="top-bar-right"><a href="list.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a></div>
        </div>
        <div class="content-area">
            <div class="card"><div class="card-body">
                <form method="POST" class="admin-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Customer</label>
                            <select name="customer_id"><option value="">-- Select --</option>
                            <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= $c['id']==$hotel['customer_id']?'selected':'' ?>><?= lg_sanitize($c['name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group"><label>Guest Name *</label><input type="text" name="guest_name" value="<?= lg_sanitize($hotel['guest_name']) ?>" required></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Hotel Name *</label><input type="text" name="hotel_name" value="<?= lg_sanitize($hotel['hotel_name']) ?>" required></div>
                        <div class="form-group"><label>Confirmation #</label><input type="text" name="confirmation_number" value="<?= lg_sanitize($hotel['confirmation_number']) ?>"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>City *</label><input type="text" name="city" value="<?= lg_sanitize($hotel['city']) ?>" required></div>
                        <div class="form-group"><label>Country *</label><input type="text" name="country" value="<?= lg_sanitize($hotel['country']) ?>" required></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Purchase Date</label><input type="date" name="purchase_date" value="<?= isset($hotel['purchase_date']) ? lg_sanitize($hotel['purchase_date']) : date('Y-m-d') ?>" required></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Check-in *</label><input type="date" name="check_in" value="<?= $hotel['check_in'] ?>" required></div>
                        <div class="form-group"><label>Check-out *</label><input type="date" name="check_out" value="<?= $hotel['check_out'] ?>" required></div>
                        <div class="form-group"><label>Rooms</label><input type="number" name="rooms" value="<?= $hotel['rooms'] ?>" min="1"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Sale Price *</label><input type="number" step="0.01" name="sale_price" id="sale_price" value="<?= $hotel['sale_price'] ?>" required></div>
                        <div class="form-group"><label>Cost Price *</label><input type="number" step="0.01" name="cost_price" id="cost_price" value="<?= $hotel['cost_price'] ?>" required></div>
                        <div class="form-group"><label>Profit</label><input type="number" step="0.01" id="profit" value="<?= $hotel['profit'] ?>" readonly></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Currency</label><select name="currency"><option value="USD" <?= $hotel['currency']=='USD'?'selected':'' ?>>USD</option><option value="IQD" <?= $hotel['currency']=='IQD'?'selected':'' ?>>IQD</option></select></div>
                        <div class="form-group"><label>Payment Status</label><select name="payment_status"><option value="unpaid" <?= $hotel['payment_status']=='unpaid'?'selected':'' ?>>Unpaid</option><option value="partial" <?= $hotel['payment_status']=='partial'?'selected':'' ?>>Partial</option><option value="paid" <?= $hotel['payment_status']=='paid'?'selected':'' ?>>Paid</option></select></div>
                        <div class="form-group">
                            <label>Supplier</label>
                            <select name="supplier_id"><option value="">-- None --</option>
                            <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>" <?= $s['id']==$hotel['supplier_id']?'selected':'' ?>><?= lg_sanitize($s['company_name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group"><label>Notes</label><textarea name="notes" rows="3"><?= lg_sanitize($hotel['notes']) ?></textarea></div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Hotel Booking</button>
                </form>
            </div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
