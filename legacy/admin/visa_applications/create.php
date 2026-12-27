<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$pageTitle = 'New Application';
$db = lg_getDB();
$suppliers = $db->query("SELECT id, company_name FROM suppliers ORDER BY company_name")->fetchAll();

$servicesCatalog = [
    'schengen_form_filling' => ['label' => 'Schengen Form Filling', 'default_price' => 20],
    'travel_insurance' => ['label' => 'Travel Insurance', 'default_price' => 40],
    'flight_reservation' => ['label' => 'Flight Reservation', 'default_price' => 25],
    'hotel_reservation' => ['label' => 'Hotel Reservation', 'default_price' => 25],
    'translation' => ['label' => 'Translation', 'default_price' => 15],
    'visa_appointment_booking' => ['label' => 'Visa Appointment Booking', 'default_price' => 30],
];

$old = [
    'customer_name' => '',
    'phone_number' => '',
    'passport_number' => '',
    'destination_country' => '',
    'travel_date' => '',
    'applying_date' => date('Y-m-d'),
    'supplier_id' => '',
    'notes' => '',
    'translation_pieces' => '1',
    'services' => [],
    'service_price' => [],
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = lg_sanitize($_POST['customer_name'] ?? '');
    $phone_number = lg_sanitize($_POST['phone_number'] ?? '');
    $passport_number = lg_sanitize($_POST['passport_number'] ?? '');
    $destination_country = lg_sanitize($_POST['destination_country'] ?? '');
    $travel_date = lg_sanitize($_POST['travel_date'] ?? '');
    $applying_date = lg_sanitize($_POST['applying_date'] ?? date('Y-m-d'));
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $notes = lg_sanitize($_POST['notes'] ?? '');
    $translation_pieces = max(1, (int)($_POST['translation_pieces'] ?? 1));

    $selectedServices = $_POST['services'] ?? [];
    $servicePricesInput = $_POST['service_price'] ?? [];

    $old['customer_name'] = $customer_name;
    $old['phone_number'] = $phone_number;
    $old['passport_number'] = $passport_number;
    $old['destination_country'] = $destination_country;
    $old['travel_date'] = $travel_date;
    $old['applying_date'] = $applying_date;
    $old['supplier_id'] = (string)($supplier_id ?? '');
    $old['notes'] = $notes;
    $old['translation_pieces'] = (string)$translation_pieces;
    $old['services'] = $selectedServices;
    $old['service_price'] = $servicePricesInput;

    if ($customer_name === '' || $destination_country === '' || $travel_date === '' || $applying_date === '') {
        $error = 'Please fill all required fields.';
    } elseif (empty($selectedServices)) {
        $error = 'Please select at least one service.';
    } else {
        $validServices = [];
        $totalPrice = 0;

        foreach ($selectedServices as $serviceKey) {
            if (!isset($servicesCatalog[$serviceKey])) {
                continue;
            }

            $priceValue = isset($servicePricesInput[$serviceKey]) ? (float)$servicePricesInput[$serviceKey] : (float)$servicesCatalog[$serviceKey]['default_price'];
            if ($priceValue < 0) {
                $priceValue = 0;
            }

            $serviceName = $servicesCatalog[$serviceKey]['label'];
            $serviceTotal = $priceValue;

            // Translation is billed by pieces: price-per-piece * pieces.
            if ($serviceKey === 'translation') {
                $serviceName = $servicesCatalog[$serviceKey]['label'] . ' (' . $translation_pieces . ' pieces)';
                $serviceTotal = $priceValue * $translation_pieces;
            }

            $validServices[] = [
                'service_key' => $serviceKey,
                'service_name' => $serviceName,
                'price' => $serviceTotal,
            ];
            $totalPrice += $serviceTotal;
        }

        if (empty($validServices)) {
            $error = 'Selected services are invalid.';
        } else {
            try {
                $db->beginTransaction();

                $stmt = $db->prepare('INSERT INTO visa_applications (customer_name, phone_number, passport_number, destination_country, travel_date, applying_date, supplier_id, notes, total_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$customer_name, $phone_number, $passport_number, $destination_country, $travel_date, $applying_date, $supplier_id, $notes, $totalPrice]);
                $applicationId = (int)$db->lastInsertId();

                $serviceStmt = $db->prepare('INSERT INTO visa_application_services (application_id, service_key, service_name, price) VALUES (?, ?, ?, ?)');
                foreach ($validServices as $svc) {
                    $serviceStmt->execute([$applicationId, $svc['service_key'], $svc['service_name'], $svc['price']]);
                }

                $db->commit();
                lg_setFlash('success', 'Visa application created successfully.');
                lg_redirect(APP_URL . '/admin/visa_applications/list.php');
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                error_log('Visa application create failed: ' . $e->getMessage());
                $error = 'Failed to save application. Please try again.';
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
    <style>
        .services-list { display: grid; gap: 12px; }
        .service-item {
            border: 1px solid var(--admin-border);
            border-radius: 10px;
            padding: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #fff;
        }
        .service-left {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        .price-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 220px;
            justify-content: flex-end;
        }
        .price-input {
            width: 120px;
            display: none;
        }
        .price-input.active {
            display: inline-block;
        }
        .total-box {
            margin-top: 15px;
            border: 1px solid var(--admin-border);
            border-radius: 10px;
            padding: 14px;
            background: #f7fbff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
        }
    </style>
</head>
<body class="admin-body">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-bar">
            <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
            <h1>Visa Application Services</h1>
            <div class="top-bar-right">
                <a href="list.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>

        <div class="content-area">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= lg_sanitize($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header">
                    <h2>New Application</h2>
                </div>
                <div class="card-body">
                    <form method="POST" class="admin-form" id="applicationForm">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Customer Name *</label>
                                <input type="text" name="customer_name" value="<?= lg_sanitize($old['customer_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="text" name="phone_number" value="<?= lg_sanitize($old['phone_number']) ?>">
                            </div>
                        </div>

                        <div class="form-grid-3">
                            <div class="form-group">
                                <label>Passport Number</label>
                                <input type="text" name="passport_number" value="<?= lg_sanitize($old['passport_number']) ?>">
                            </div>
                            <div class="form-group">
                                <label>Destination Country *</label>
                                <input type="text" name="destination_country" value="<?= lg_sanitize($old['destination_country']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Travel Date *</label>
                                <input type="date" name="travel_date" value="<?= lg_sanitize($old['travel_date']) ?>" required>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label>Applying Date *</label>
                                <input type="date" name="applying_date" value="<?= lg_sanitize($old['applying_date']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Supplier</label>
                                <select name="supplier_id">
                                    <option value="">-- None --</option>
                                    <?php foreach ($suppliers as $s): ?>
                                        <option value="<?= $s['id'] ?>" <?= ((string)$s['id'] === (string)$old['supplier_id']) ? 'selected' : '' ?>><?= lg_sanitize($s['company_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Notes</label>
                            <textarea name="notes" rows="3"><?= lg_sanitize($old['notes']) ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Services Needed</label>
                            <div class="services-list" id="servicesList">
                                <?php foreach ($servicesCatalog as $key => $svc):
                                    $checked = in_array($key, $old['services'], true);
                                    $value = $old['service_price'][$key] ?? $svc['default_price'];
                                ?>
                                    <div class="service-item" data-service="<?= $key ?>">
                                        <div class="service-left">
                                            <input type="checkbox" class="service-checkbox" name="services[]" value="<?= $key ?>" <?= $checked ? 'checked' : '' ?>>
                                            <span><?= lg_sanitize($svc['label']) ?></span>
                                        </div>
                                        <div class="price-wrap">
                                            <span><?= $key === 'translation' ? 'Price / piece:' : 'Price:' ?></span>
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                class="price-input <?= $checked ? 'active' : '' ?>"
                                                name="service_price[<?= $key ?>]"
                                                value="<?= lg_sanitize((string)$value) ?>"
                                                <?= $checked ? '' : 'disabled' ?>
                                            >
                                            <?php if ($key === 'translation'): ?>
                                            <span>Pieces:</span>
                                            <input
                                                type="number"
                                                min="1"
                                                step="1"
                                                class="translation-pieces <?= $checked ? 'active' : '' ?>"
                                                name="translation_pieces"
                                                value="<?= lg_sanitize($old['translation_pieces']) ?>"
                                                <?= $checked ? '' : 'disabled' ?>
                                                style="width:80px;display:<?= $checked ? 'inline-block' : 'none' ?>;"
                                            >
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="total-box">
                                <span>Total Price</span>
                                <strong id="totalPrice">$0.00</strong>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Application</button>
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
            const list = document.getElementById('servicesList');
            const totalEl = document.getElementById('totalPrice');

            function updateTotal() {
                let total = 0;
                const rows = list.querySelectorAll('.service-item');
                rows.forEach((row) => {
                    const checkbox = row.querySelector('.service-checkbox');
                    const input = row.querySelector('.price-input');
                    if (checkbox.checked) {
                        const value = parseFloat(input.value || '0');
                        let rowTotal = Number.isFinite(value) ? value : 0;
                        if (row.dataset.service === 'translation') {
                            const piecesInput = row.querySelector('.translation-pieces');
                            const pieces = parseInt((piecesInput && piecesInput.value) ? piecesInput.value : '1', 10);
                            const safePieces = Number.isFinite(pieces) && pieces > 0 ? pieces : 1;
                            rowTotal = rowTotal * safePieces;
                        }
                        total += rowTotal;
                    }
                });
                totalEl.textContent = '$' + total.toFixed(2);
            }

            function syncRow(row) {
                const checkbox = row.querySelector('.service-checkbox');
                const input = row.querySelector('.price-input');
                const piecesInput = row.querySelector('.translation-pieces');
                if (checkbox.checked) {
                    input.disabled = false;
                    input.classList.add('active');
                    if (piecesInput) {
                        piecesInput.disabled = false;
                        piecesInput.classList.add('active');
                        piecesInput.style.display = 'inline-block';
                    }
                } else {
                    input.disabled = true;
                    input.classList.remove('active');
                    if (piecesInput) {
                        piecesInput.disabled = true;
                        piecesInput.classList.remove('active');
                        piecesInput.style.display = 'none';
                    }
                }
                updateTotal();
            }

            list.querySelectorAll('.service-item').forEach((row) => {
                const checkbox = row.querySelector('.service-checkbox');
                const input = row.querySelector('.price-input');
                const piecesInput = row.querySelector('.translation-pieces');
                checkbox.addEventListener('change', () => syncRow(row));
                input.addEventListener('input', updateTotal);
                if (piecesInput) {
                    piecesInput.addEventListener('input', updateTotal);
                }
                syncRow(row);
            });
        })();
    </script>
</body>
</html>
