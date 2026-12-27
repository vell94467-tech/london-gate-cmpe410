<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$pageTitle = 'Edit Transfer';
$db = lg_getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT * FROM transfers WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    lg_setFlash('danger', 'Transfer not found.');
    lg_redirect(APP_URL . '/admin/transfers/list.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $transfer_id = lg_sanitize($_POST['transfer_id'] ?? '');
    $customer_name = lg_sanitize($_POST['customer_name'] ?? '');
    $supplier_name = lg_sanitize($_POST['supplier_name'] ?? '');
    $transfer_type = lg_sanitize($_POST['transfer_type'] ?? 'Airport -> Hotel');
    $airport_name = lg_sanitize($_POST['airport_name'] ?? '');
    $hotel_name = lg_sanitize($_POST['hotel_name'] ?? '');
    $country = lg_sanitize($_POST['country'] ?? '');
    $city = lg_sanitize($_POST['city'] ?? '');
    $transfer_date = lg_sanitize($_POST['transfer_date'] ?? '');
    $transfer_time = lg_sanitize($_POST['transfer_time'] ?? '');
    $currency = lg_sanitize($_POST['currency'] ?? 'USD');
    $sale_price = (float)($_POST['sale_price'] ?? 0);
    $cost_price = (float)($_POST['cost_price'] ?? 0);
    $profit = $sale_price - $cost_price;
    $notes = lg_sanitize($_POST['notes'] ?? '');

    if ($transfer_id === '' || $customer_name === '' || $supplier_name === '' || $transfer_type === '' || $airport_name === '' || $hotel_name === '' || $country === '' || $city === '' || $transfer_date === '') {
        $error = 'Please fill all required fields.';
    } else {
        try {
            $up = $db->prepare('UPDATE transfers SET transfer_id=?, customer_name=?, supplier_name=?, transfer_type=?, airport_name=?, hotel_name=?, country=?, city=?, transfer_date=?, transfer_time=?, currency=?, sale_price=?, cost_price=?, profit=?, notes=? WHERE id=?');
            $up->execute([$transfer_id, $customer_name, $supplier_name, $transfer_type, $airport_name, $hotel_name, $country, $city, $transfer_date, $transfer_time ?: null, $currency, $sale_price, $cost_price, $profit, $notes, $id]);
            lg_setFlash('success', 'Transfer updated successfully.');
            lg_redirect(APP_URL . '/admin/transfers/list.php');
        } catch (Throwable $e) {
            if (strpos(strtolower($e->getMessage()), 'duplicate') !== false) {
                $error = 'Transfer ID already exists. Please use a different ID.';
            } else {
                $error = 'Failed to update transfer.';
            }
            error_log('Transfer update failed: ' . $e->getMessage());
        }
    }

    $row = [
        'id' => $id,
        'transfer_id' => $transfer_id,
        'customer_name' => $customer_name,
        'supplier_name' => $supplier_name,
        'transfer_type' => $transfer_type,
        'airport_name' => $airport_name,
        'hotel_name' => $hotel_name,
        'country' => $country,
        'city' => $city,
        'transfer_date' => $transfer_date,
        'transfer_time' => $transfer_time,
        'currency' => $currency,
        'sale_price' => $sale_price,
        'cost_price' => $cost_price,
        'profit' => $profit,
        'notes' => $notes,
    ];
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
        <h1>Transfers</h1>
        <div class="top-bar-right"><a href="list.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back</a></div>
    </div>
    <div class="content-area">
        <?php if ($error): ?><div class="alert alert-danger"><?= lg_sanitize($error) ?></div><?php endif; ?>
        <div class="card"><div class="card-header"><h2>Edit Transfer</h2></div><div class="card-body">
            <form method="POST" class="admin-form">
                <div class="form-grid-3">
                    <div class="form-group"><label>Transfer ID *</label><input type="text" name="transfer_id" value="<?= lg_sanitize($row['transfer_id']) ?>" required></div>
                    <div class="form-group"><label>Date *</label><input type="date" name="transfer_date" value="<?= lg_sanitize($row['transfer_date']) ?>" required></div>
                    <div class="form-group"><label>Time</label><input type="time" name="transfer_time" value="<?= lg_sanitize($row['transfer_time'] ?? '') ?>"></div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group"><label>Customer Name *</label><input type="text" name="customer_name" value="<?= lg_sanitize($row['customer_name']) ?>" required></div>
                    <div class="form-group"><label>Supplier *</label><input type="text" name="supplier_name" value="<?= lg_sanitize($row['supplier_name']) ?>" required></div>
                    <div class="form-group">
                        <label>Transfer Type *</label>
                        <select name="transfer_type" required>
                            <option value="Airport -> Hotel" <?= $row['transfer_type'] === 'Airport -> Hotel' ? 'selected' : '' ?>>Airport -> Hotel</option>
                            <option value="Hotel -> Airport" <?= $row['transfer_type'] === 'Hotel -> Airport' ? 'selected' : '' ?>>Hotel -> Airport</option>
                            <option value="City Transfer" <?= $row['transfer_type'] === 'City Transfer' ? 'selected' : '' ?>>City Transfer</option>
                        </select>
                    </div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group"><label>Airport Name *</label><input type="text" name="airport_name" value="<?= lg_sanitize($row['airport_name']) ?>" required></div>
                    <div class="form-group"><label>Hotel Name *</label><input type="text" name="hotel_name" value="<?= lg_sanitize($row['hotel_name']) ?>" required></div>
                    <div class="form-group"><label>Country *</label><input type="text" name="country" value="<?= lg_sanitize($row['country']) ?>" required></div>
                </div>

                <div class="form-grid-3">
                    <div class="form-group"><label>City *</label><input type="text" name="city" value="<?= lg_sanitize($row['city']) ?>" required></div>
                    <div class="form-group">
                        <label>Currency</label>
                        <select name="currency" id="currency">
                            <option value="USD" <?= ($row['currency'] ?? 'USD') === 'USD' ? 'selected' : '' ?>>USD</option>
                            <option value="IQD" <?= ($row['currency'] ?? 'USD') === 'IQD' ? 'selected' : '' ?>>IQD</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Sale Price</label><input type="number" step="0.01" min="0" id="sale_price" name="sale_price" value="<?= lg_sanitize((string)$row['sale_price']) ?>"></div>
                    <div class="form-group"><label>Cost Price</label><input type="number" step="0.01" min="0" id="cost_price" name="cost_price" value="<?= lg_sanitize((string)$row['cost_price']) ?>"></div>
                </div>

                <div class="form-grid">
                    <div class="form-group"><label>Profit</label><input type="number" step="0.01" id="profit" value="<?= lg_sanitize((string)$row['profit']) ?>" readonly style="background:#f0f2f5;"></div>
                    <div class="form-group">
                        <label>Converted Sale Price</label>
                        <div id="converted-display" style="padding:10px 12px;background:#f7f9fc;border:1px solid #dce3ef;border-radius:8px;">0</div>
                    </div>
                    <div class="form-group"><label>Notes</label><textarea name="notes" rows="2"><?= lg_sanitize($row['notes'] ?? '') ?></textarea></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Transfer</button>
                    <a href="list.php" class="btn btn-outline">Cancel</a>
                </div>
            </form>
        </div></div>
    </div>
</div>
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<script src="<?= APP_URL ?>/assets/js/currency.js"></script>
<script>window.APP_URL = '<?= APP_URL ?>';</script>
<script>
(function(){
  const sale = document.getElementById('sale_price');
  const cost = document.getElementById('cost_price');
  const profit = document.getElementById('profit');
  function calc(){
    const s = parseFloat(sale.value || '0');
    const c = parseFloat(cost.value || '0');
    profit.value = (s - c).toFixed(2);
  }
  sale.addEventListener('input', calc);
  cost.addEventListener('input', calc);
  calc();
})();
</script>
</body>
</html>
