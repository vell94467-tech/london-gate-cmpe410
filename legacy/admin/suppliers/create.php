<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'New Supplier';
$db = lg_getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $db->prepare("INSERT INTO suppliers (company_name, type, contact_person, phone, email, address, notes) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([
        lg_sanitize($_POST['company_name']), $_POST['type'], lg_sanitize($_POST['contact_person']),
        lg_sanitize($_POST['phone']), lg_sanitize($_POST['email']), lg_sanitize($_POST['address']), lg_sanitize($_POST['notes'])
    ]);
    lg_setFlash('success', 'Supplier created successfully');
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
            <h1>🏢 New Supplier</h1>
            <div class="top-bar-right"><a href="list.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a></div>
        </div>
        <div class="content-area">
            <div class="card"><div class="card-body">
                <form method="POST" class="admin-form">
                    <div class="form-row">
                        <div class="form-group"><label>Company Name *</label><input type="text" name="company_name" required></div>
                        <div class="form-group"><label>Type *</label><select name="type" required><option value="airline">Airline</option><option value="visa_agency">Visa Agency</option><option value="hotel">Hotel</option><option value="other">Other</option></select></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Contact Person</label><input type="text" name="contact_person"></div>
                        <div class="form-group"><label>Phone</label><input type="text" name="phone"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Email</label><input type="email" name="email"></div>
                        <div class="form-group"><label>Address</label><input type="text" name="address"></div>
                    </div>
                    <div class="form-group"><label>Notes</label><textarea name="notes" rows="3"></textarea></div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Supplier</button>
                </form>
            </div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
