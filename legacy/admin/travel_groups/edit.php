<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$pageTitle = 'Edit Travel Group';
$db = lg_getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM travel_groups WHERE id = ?');
$stmt->execute([$id]);
$group = $stmt->fetch();

if (!$group) {
    lg_setFlash('danger', 'Travel group not found.');
    lg_redirect(APP_URL . '/admin/travel_groups/list.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_name = lg_sanitize($_POST['group_name'] ?? '');
    $sale_price = (float)($_POST['sale_price'] ?? 0);
    $cost_price = (float)($_POST['cost_price'] ?? 0);
    $profit = $sale_price - $cost_price;
    $customer_name = lg_sanitize($_POST['customer_name'] ?? '');
    $supplier_name = lg_sanitize($_POST['supplier_name'] ?? '');
    $issue_date = lg_sanitize($_POST['issue_date'] ?? '');
    $country = lg_sanitize($_POST['country'] ?? '');
    $city = lg_sanitize($_POST['city'] ?? '');

    if ($group_name === '' || $customer_name === '' || $supplier_name === '' || $issue_date === '' || $country === '' || $city === '') {
        $error = 'Please fill all required fields.';
    } else {
        $update = $db->prepare('UPDATE travel_groups SET group_name=?, sale_price=?, cost_price=?, profit=?, customer_name=?, supplier_name=?, issue_date=?, country=?, city=? WHERE id=?');
        $update->execute([$group_name, $sale_price, $cost_price, $profit, $customer_name, $supplier_name, $issue_date, $country, $city, $id]);

        lg_setFlash('success', 'Travel group updated successfully.');
        lg_redirect(APP_URL . '/admin/travel_groups/list.php');
    }

    $group = [
        'id' => $id,
        'group_name' => $group_name,
        'sale_price' => $sale_price,
        'cost_price' => $cost_price,
        'profit' => $profit,
        'customer_name' => $customer_name,
        'supplier_name' => $supplier_name,
        'issue_date' => $issue_date,
        'country' => $country,
        'city' => $city,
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
            <h1>Travel Groups</h1>
            <div class="top-bar-right">
                <a href="list.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>

        <div class="content-area">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= lg_sanitize($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header"><h2>Edit Travel Group</h2></div>
                <div class="card-body">
                    <form method="POST" class="admin-form">
                        <div class="form-grid-3">
                            <div class="form-group">
                                <label>Group Name *</label>
                                <input type="text" name="group_name" value="<?= lg_sanitize($group['group_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Issue Date *</label>
                                <input type="date" name="issue_date" value="<?= lg_sanitize($group['issue_date']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Customer Name *</label>
                                <input type="text" name="customer_name" value="<?= lg_sanitize($group['customer_name']) ?>" required>
                            </div>
                        </div>

                        <div class="form-grid-3">
                            <div class="form-group">
                                <label>Supplier Name *</label>
                                <input type="text" name="supplier_name" value="<?= lg_sanitize($group['supplier_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Country *</label>
                                <input type="text" name="country" value="<?= lg_sanitize($group['country']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>City *</label>
                                <input type="text" name="city" value="<?= lg_sanitize($group['city']) ?>" required>
                            </div>
                        </div>

                        <div class="form-grid-3">
                            <div class="form-group">
                                <label>Sale Price</label>
                                <input type="number" step="0.01" min="0" id="sale_price" name="sale_price" value="<?= lg_sanitize((string)$group['sale_price']) ?>">
                            </div>
                            <div class="form-group">
                                <label>Cost Price</label>
                                <input type="number" step="0.01" min="0" id="cost_price" name="cost_price" value="<?= lg_sanitize((string)$group['cost_price']) ?>">
                            </div>
                            <div class="form-group">
                                <label>Profit (auto)</label>
                                <input type="number" step="0.01" id="profit" value="<?= lg_sanitize((string)$group['profit']) ?>" readonly style="background:#f0f2f5;">
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Group</button>
                            <a href="list.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
        (function() {
            const sale = document.getElementById('sale_price');
            const cost = document.getElementById('cost_price');
            const profit = document.getElementById('profit');
            function calc() {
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
