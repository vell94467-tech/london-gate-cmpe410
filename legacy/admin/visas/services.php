<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

lg_requireLogin();
if ($_SESSION['role'] !== 'admin') {
    lg_setFlash('error', 'Admin access required');
    lg_redirect(APP_URL . '/admin/dashboard.php');
}

$db = lg_getDB();
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Handle password verification for sensitive operations
$passwordVerified = isset($_SESSION['visa_admin_verified']) && $_SESSION['visa_admin_verified'] === true;

// Check stored admin password (password should be hashed in config)
if (($action === 'new' || $action === 'edit') && !$passwordVerified) {
    // Request password
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_password'])) {
        // Hash password check - use bcrypt (london2025)
        // Correct hash generated with: password_hash('london2025', PASSWORD_BCRYPT)
        if (password_verify($_POST['admin_password'], '$2y$10$X8E37RW.gN20h00rLwlIsOl.wrek/qa9Bf24TGSuwzAr9qOUaUbLK')) {
            $_SESSION['visa_admin_verified'] = true;
            $passwordVerified = true;
            // Don't exit here, continue to show form
        } else {
            lg_setFlash('error', 'Incorrect password. Try again.');
            $passwordVerified = false;
        }
    }
}

// Get all visa services
$stmt = $db->query("
    SELECT * FROM visa_services 
    WHERE is_deleted = 0 
    ORDER BY category, country
");
$allVisas = $stmt->fetchAll();

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $passwordVerified) {
    if (isset($_POST['save_visa'])) {
        $serviceKey = lg_sanitize($_POST['service_key'] ?? '');
        $country = lg_sanitize($_POST['country'] ?? '');
        $flagEmoji = lg_sanitize($_POST['flag_emoji'] ?? '');
        $visaType = lg_sanitize($_POST['visa_type'] ?? '');
        $price = lg_sanitize($_POST['price'] ?? '');
        $processingTime = lg_sanitize($_POST['processing_time'] ?? '');
        $validity = lg_sanitize($_POST['validity'] ?? '');
        $maxStay = lg_sanitize($_POST['max_stay'] ?? '');
        $note = lg_sanitize($_POST['note'] ?? '');
        $alertNote = lg_sanitize($_POST['alert_note'] ?? '');
        $category = lg_sanitize($_POST['category'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (empty($country) || empty($visaType)) {
            lg_setFlash('error', 'Country and Visa Type are required');
        } else {
            if ($id) {
                // Update
                $stmt = $db->prepare("
                    UPDATE visa_services 
                    SET country = ?, flag_emoji = ?, visa_type = ?, price = ?, 
                        processing_time = ?, validity = ?, max_stay = ?, 
                        note = ?, alert_note = ?, category = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$country, $flagEmoji, $visaType, $price, $processingTime, 
                    $validity, $maxStay, $note, $alertNote, $category, $isActive, $id]);
                lg_setFlash('success', 'Visa service updated successfully');
            } else {
                // Insert
                $stmt = $db->prepare("
                    INSERT INTO visa_services 
                    (service_key, country, flag_emoji, visa_type, price, 
                     processing_time, validity, max_stay, note, alert_note, category, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$serviceKey, $country, $flagEmoji, $visaType, $price, 
                    $processingTime, $validity, $maxStay, $note, $alertNote, $category, $isActive]);
                $newId = $db->lastInsertId();
                lg_setFlash('success', 'Visa service created successfully');
            }

            // Save documents
            if (isset($_POST['documents']) && is_array($_POST['documents'])) {
                $serviceId = $id ?: $newId;
                $db->prepare("DELETE FROM visa_service_documents WHERE service_id = ?")->execute([$serviceId]);
                foreach ($_POST['documents'] as $order => $doc) {
                    if (!empty(trim($doc))) {
                        $stmt = $db->prepare("
                            INSERT INTO visa_service_documents (service_id, document_name, display_order)
                            VALUES (?, ?, ?)
                        ");
                        $stmt->execute([$serviceId, trim($doc), $order]);
                    }
                }
            }

            lg_redirect(APP_URL . '/admin/visas/services.php');
        }
    } elseif (isset($_POST['delete_visa'])) {
        $stmt = $db->prepare("UPDATE visa_services SET is_deleted = 1 WHERE id = ?");
        $stmt->execute([$id]);
        lg_setFlash('success', 'Visa service deleted successfully');
        lg_redirect(APP_URL . '/admin/visas/services.php');
    }
}

// Get visa data for editing
$editVisa = null;
$editDocs = [];
if ($id && $action === 'edit') {
    $stmt = $db->prepare("SELECT * FROM visa_services WHERE id = ?");
    $stmt->execute([$id]);
    $editVisa = $stmt->fetch();

    if (!$editVisa) {
        lg_setFlash('error', 'Visa service not found');
        lg_redirect(APP_URL . '/admin/visas/services.php');
    }

    $docStmt = $db->prepare("
        SELECT document_name FROM visa_service_documents 
        WHERE service_id = ? 
        ORDER BY display_order
    ");
    $docStmt->execute([$id]);
    $editDocs = $docStmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visa Services Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f5f7;
            color: #1a1a1a;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #0C447C 0%, #185FA5 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 28px;
        }

        .header-btns {
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: white;
            color: #0C447C;
        }

        .btn-primary:hover {
            background: #f0f0f0;
        }

        .btn-danger {
            background: #c0392b;
            color: white;
        }

        .btn-danger:hover {
            background: #a93226;
        }

        .btn-success {
            background: #1D9E75;
            color: white;
        }

        .btn-success:hover {
            background: #158a64;
        }

        /* Alert */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Password Modal */
        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 100;
            align-items: center;
            justify-content: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 40px;
            border-radius: 12px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }

        .modal-content h2 {
            margin-bottom: 20px;
            font-size: 24px;
        }

        .modal-content p {
            margin-bottom: 20px;
            color: #666;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #555;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #0C447C;
            box-shadow: 0 0 0 3px rgba(12, 68, 124, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .checkbox-group input[type="checkbox"] {
            width: auto;
        }

        /* Form layout */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        /* Document list */
        .documents-list {
            margin-top: 20px;
        }

        .doc-item {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .doc-item input {
            flex: 1;
        }

        .doc-item button {
            padding: 8px 12px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }

        .doc-item button:hover {
            background: #c0392b;
        }

        .add-doc-btn {
            padding: 8px 16px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 10px;
        }

        .add-doc-btn:hover {
            background: #2980b9;
        }

        /* Visa Table */
        .table {
            width: 100%;
            background: white;
            border-collapse: collapse;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        .table thead {
            background: #f8f9fa;
            border-bottom: 2px solid #e5e7eb;
        }

        .table th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #555;
        }

        .table td {
            padding: 15px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .action-btns {
            display: flex;
            gap: 8px;
        }

        .action-btns a,
        .action-btns button {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .btn-edit {
            background: #3498db;
            color: white;
        }

        .btn-edit:hover {
            background: #2980b9;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
            border: none;
        }

        .btn-delete:hover {
            background: #c0392b;
        }

        .btn-export {
            background: #27ae60;
            color: white;
        }

        .btn-export:hover {
            background: #229954;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .form-actions button {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .form-actions button[type="submit"] {
            background: #0C447C;
            color: white;
        }

        .form-actions button[type="submit"]:hover {
            background: #0a3560;
        }

        .form-actions button[type="reset"] {
            background: #e5e7eb;
            color: #666;
        }

        .form-actions button[type="reset"]:hover {
            background: #d1d5db;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .table {
                font-size: 12px;
            }

            .table th,
            .table td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-passport"></i> Visa Services Management</h1>
            <div class="header-btns">
                <a href="<?php echo APP_URL; ?>/admin/visas/services.php" class="btn btn-primary">
                    <i class="fas fa-list"></i> Back to List
                </a>
                <a href="<?php echo APP_URL; ?>/admin/dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </div>
        </div>

        <!-- Flash Messages -->
        <?php $flash = lg_getFlash(); if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo $flash['message']; ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'list'): ?>
            <!-- List View -->
            <div style="background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>Visa Catalog</h2>
                    <a href="<?php echo APP_URL; ?>/admin/visas/services.php?action=new" class="btn btn-success">
                        <i class="fas fa-plus"></i> New Visa Service
                    </a>
                </div>

                <table class="table">
                    <thead>
                        <tr>
                            <th>Country</th>
                            <th>Type</th>
                            <th>Price</th>
                            <th>Processing</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allVisas as $visa): ?>
                            <tr>
                                <td><?php echo $visa['flag_emoji']; ?> <?php echo lg_sanitize($visa['country']); ?></td>
                                <td><?php echo lg_sanitize($visa['visa_type']); ?></td>
                                <td><?php echo lg_sanitize($visa['price']); ?></td>
                                <td><?php echo lg_sanitize($visa['processing_time']); ?></td>
                                <td><?php echo ucfirst($visa['category']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $visa['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $visa['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="?action=edit&id=<?php echo $visa['id']; ?>" class="btn-edit">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure?');">
                                            <input type="hidden" name="id" value="<?php echo $visa['id']; ?>">
                                            <button type="submit" name="delete_visa" class="btn-delete">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($action === 'new' || $action === 'edit'): ?>
            <!-- Form View -->
            <?php if (!$passwordVerified): ?>
                <!-- Password Verification Modal -->
                <div class="modal show">
                    <div class="modal-content">
                        <h2>🔐 Admin Verification Required</h2>
                        <p>Enter your admin password to proceed with visa management</p>
                        <form method="POST" action="?action=<?php echo htmlspecialchars($action); ?><?php echo $id ? '&id=' . htmlspecialchars($id) : ''; ?>">
                            <div class="form-group">
                                <label>Admin Password</label>
                                <input type="password" name="admin_password" required autofocus autocomplete="off">
                            </div>
                            <div style="color: #999; font-size: 12px; margin-bottom: 15px;">
                                Hint: london2025
                            </div>
                            <button type="submit" class="btn btn-primary" style="width: 100%; background: #0C447C; color: white; padding: 12px;">
                                <i class="fas fa-lock"></i> Verify Password
                            </button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div style="background: white; padding: 30px; border-radius: 12px;">
                    <h2 style="margin-bottom: 30px;">
                        <i class="fas fa-<?php echo $action === 'new' ? 'plus' : 'edit'; ?>"></i>
                        <?php echo $action === 'new' ? 'New Visa Service' : 'Edit Visa Service'; ?>
                    </h2>

                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Service Key (e.g., uk_6month)</label>
                                <input type="text" name="service_key" value="<?php echo $editVisa['service_key'] ?? ''; ?>" <?php echo $editVisa ? 'readonly' : ''; ?> required>
                            </div>

                            <div class="form-group">
                                <label>Country Name</label>
                                <input type="text" name="country" value="<?php echo $editVisa['country'] ?? ''; ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Flag Emoji</label>
                                <input type="text" name="flag_emoji" value="<?php echo $editVisa['flag_emoji'] ?? ''; ?>" placeholder="🇬🇧">
                            </div>

                            <div class="form-group">
                                <label>Visa Type</label>
                                <input type="text" name="visa_type" value="<?php echo $editVisa['visa_type'] ?? ''; ?>" required>
                            </div>

                            <div class="form-group">
                                <label>Price</label>
                                <input type="text" name="price" value="<?php echo $editVisa['price'] ?? ''; ?>" placeholder="$110 or €90">
                            </div>

                            <div class="form-group">
                                <label>Processing Time</label>
                                <input type="text" name="processing_time" value="<?php echo $editVisa['processing_time'] ?? ''; ?>" placeholder="10-15 working days">
                            </div>

                            <div class="form-group">
                                <label>Validity</label>
                                <input type="text" name="validity" value="<?php echo $editVisa['validity'] ?? ''; ?>" placeholder="90 days">
                            </div>

                            <div class="form-group">
                                <label>Maximum Stay</label>
                                <input type="text" name="max_stay" value="<?php echo $editVisa['max_stay'] ?? ''; ?>" placeholder="Up to 90 days">
                            </div>

                            <div class="form-group">
                                <label>Category</label>
                                <select name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="gulf" <?php echo ($editVisa['category'] ?? '') === 'gulf' ? 'selected' : ''; ?>>Gulf Countries</option>
                                    <option value="europe" <?php echo ($editVisa['category'] ?? '') === 'europe' ? 'selected' : ''; ?>>Europe</option>
                                    <option value="schengen" <?php echo ($editVisa['category'] ?? '') === 'schengen' ? 'selected' : ''; ?>>Schengen</option>
                                    <option value="americas" <?php echo ($editVisa['category'] ?? '') === 'americas' ? 'selected' : ''; ?>>Americas</option>
                                    <option value="asia" <?php echo ($editVisa['category'] ?? '') === 'asia' ? 'selected' : ''; ?>>Asia</option>
                                    <option value="africa" <?php echo ($editVisa['category'] ?? '') === 'africa' ? 'selected' : ''; ?>>Africa</option>
                                    <option value="pacific" <?php echo ($editVisa['category'] ?? '') === 'pacific' ? 'selected' : ''; ?>>Pacific</option>
                                </select>
                            </div>

                            <div class="form-group checkbox-group">
                                <input type="checkbox" name="is_active" id="is_active" <?php echo ($editVisa['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                <label for="is_active" style="margin: 0;">Active</label>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div style="grid-column: 1/-1;">
                                <div class="form-group">
                                    <label>Note (e.g., Full package included)</label>
                                    <textarea name="note"><?php echo $editVisa['note'] ?? ''; ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label>Alert Notice (Warning in yellow)</label>
                                    <textarea name="alert_note"><?php echo $editVisa['alert_note'] ?? ''; ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Documents Section -->
                        <div class="documents-list">
                            <h3>Required Documents</h3>
                            <div id="documentsContainer">
                                <?php foreach ($editDocs as $index => $doc): ?>
                                    <div class="doc-item">
                                        <input type="text" name="documents[]" value="<?php echo lg_sanitize($doc); ?>">
                                        <button type="button" onclick="this.parentElement.remove()">Remove</button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" onclick="addDocument()" class="add-doc-btn">
                                <i class="fas fa-plus"></i> Add Document
                            </button>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" name="save_visa">
                                <i class="fas fa-save"></i> Save Visa Service
                            </button>
                            <button type="reset">Reset</button>
                            <a href="?action=list" style="padding: 12px; background: #e5e7eb; color: #666; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; flex: 1; justify-content: center;">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <script>
        function addDocument() {
            const container = document.getElementById('documentsContainer');
            const div = document.createElement('div');
            div.className = 'doc-item';
            div.innerHTML = `
                <input type="text" name="documents[]" placeholder="Enter document name">
                <button type="button" onclick="this.parentElement.remove()">Remove</button>
            `;
            container.appendChild(div);
        }
    </script>
</body>
</html>
