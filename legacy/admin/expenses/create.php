<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'New Expense';
$db = lg_getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare("INSERT INTO expenses (category, description, amount, currency, date, notes) VALUES (?,?,?,?,?,?)");
    $stmt->execute([
        $_POST['category'], lg_sanitize($_POST['description']), floatval($_POST['amount']),
        $_POST['currency'], $_POST['date'], lg_sanitize($_POST['notes'])
    ]);
    lg_setFlash('success', 'Expense added');
    lg_redirect('list.php');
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
            <h1>📦 New Expense</h1>
            <div class="top-bar-right"><a href="list.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a></div>
        </div>
        <div class="content-area">
            <div class="card"><div class="card-body">
                <form method="POST" class="admin-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Category *</label>
                            <select name="category" required>
                                <option value="rent">Rent</option>
                                <option value="salary">Salary</option>
                                <option value="marketing">Marketing</option>
                                <option value="office">Office Supplies</option>
                                <option value="utilities">Utilities</option>
                                <option value="transport">Transport</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group"><label>Date *</label><input type="date" name="date" value="<?= date('Y-m-d') ?>" required></div>
                    </div>
                    <div class="form-group"><label>Description *</label><input type="text" name="description" required></div>
                    <div class="form-row">
                        <div class="form-group"><label>Amount *</label><input type="number" step="0.01" name="amount" required></div>
                        <div class="form-group"><label>Currency</label><select name="currency"><option value="USD">USD</option><option value="IQD">IQD</option></select></div>
                    </div>
                    <div class="form-group"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Expense</button>
                </form>
            </div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
