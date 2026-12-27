<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$pageTitle = 'Create Invoice';
$db = lg_getDB();

$customers = $db->query("SELECT id, name FROM customers ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invoiceNum = lg_generateInvoiceNumber($db);
    $subtotal = 0;
    $items = [];
    
    if (isset($_POST['item_desc'])) {
        for ($i = 0; $i < count($_POST['item_desc']); $i++) {
            if (!empty($_POST['item_desc'][$i])) {
                $qty = floatval($_POST['item_qty'][$i]);
                $price = floatval($_POST['item_price'][$i]);
                $lineTotal = $qty * $price;
                $subtotal += $lineTotal;
                $items[] = [
                    'description' => lg_sanitize($_POST['item_desc'][$i]),
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'total' => $lineTotal
                ];
            }
        }
    }
    
    $discount = floatval($_POST['discount']);
    $total = $subtotal - $discount;
    
    $stmt = $db->prepare("INSERT INTO invoices (invoice_number, customer_id, invoice_date, due_date, subtotal, discount, total, currency, status, notes) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([
        $invoiceNum, intval($_POST['customer_id']), $_POST['invoice_date'],
        $_POST['due_date'], $subtotal, $discount, $total,
        $_POST['currency'], 'unpaid', lg_sanitize($_POST['notes'])
    ]);
    $invoiceId = $db->lastInsertId();
    
    $itemStmt = $db->prepare("INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total) VALUES (?,?,?,?,?)");
    foreach ($items as $item) {
        $itemStmt->execute([$invoiceId, $item['description'], $item['quantity'], $item['unit_price'], $item['total']]);
    }
    
    lg_setFlash('success', 'Invoice ' . $invoiceNum . ' created');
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
            <h1>🧾 Create Invoice</h1>
            <div class="top-bar-right"><a href="list.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a></div>
        </div>
        <div class="content-area">
            <div class="card"><div class="card-body">
                <form method="POST" class="admin-form" id="invoiceForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Customer *</label>
                            <select name="customer_id" required>
                                <option value="">-- Select --</option>
                                <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>"><?= lg_sanitize($c['name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group"><label>Currency</label><select name="currency"><option value="USD">USD</option><option value="IQD">IQD</option></select></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Invoice Date *</label><input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="form-group"><label>Due Date</label><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
                    </div>

                    <h3 style="margin:20px 0 10px;">Invoice Items</h3>
                    <table class="data-table" id="itemsTable">
                        <thead><tr><th>Description</th><th>Qty</th><th>Unit Price</th><th>Total</th><th></th></tr></thead>
                        <tbody>
                            <tr class="item-row">
                                <td><input type="text" name="item_desc[]" required style="width:100%;"></td>
                                <td><input type="number" name="item_qty[]" value="1" min="1" class="item-qty" style="width:80px;"></td>
                                <td><input type="number" step="0.01" name="item_price[]" class="item-price" style="width:120px;" required></td>
                                <td class="item-total">0.00</td>
                                <td><button type="button" class="btn-delete remove-item"><i class="fas fa-times"></i></button></td>
                            </tr>
                        </tbody>
                    </table>
                    <button type="button" id="addItem" class="btn btn-secondary btn-sm" style="margin:10px 0;"><i class="fas fa-plus"></i> Add Item</button>

                    <div class="form-row" style="margin-top:20px;">
                        <div class="form-group"><label>Discount</label><input type="number" step="0.01" name="discount" id="discount" value="0"></div>
                        <div class="form-group"><label>Subtotal</label><input type="text" id="subtotal" readonly></div>
                        <div class="form-group"><label><strong>Total</strong></label><input type="text" id="grandTotal" readonly style="font-weight:bold;font-size:1.2em;"></div>
                    </div>
                    <div class="form-group"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Invoice</button>
                </form>
            </div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
    document.getElementById('addItem').addEventListener('click', function() {
        const tbody = document.querySelector('#itemsTable tbody');
        const row = tbody.querySelector('.item-row').cloneNode(true);
        row.querySelectorAll('input').forEach(i => i.value = i.type === 'number' && i.name.includes('qty') ? '1' : '');
        row.querySelector('.item-total').textContent = '0.00';
        tbody.appendChild(row);
        bindEvents();
    });

    function calcTotals() {
        let subtotal = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            const total = qty * price;
            row.querySelector('.item-total').textContent = total.toFixed(2);
            subtotal += total;
        });
        document.getElementById('subtotal').value = subtotal.toFixed(2);
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        document.getElementById('grandTotal').value = (subtotal - discount).toFixed(2);
    }

    function bindEvents() {
        document.querySelectorAll('.item-qty, .item-price').forEach(el => {
            el.removeEventListener('input', calcTotals);
            el.addEventListener('input', calcTotals);
        });
        document.querySelectorAll('.remove-item').forEach(btn => {
            btn.onclick = function() {
                if (document.querySelectorAll('.item-row').length > 1) {
                    this.closest('tr').remove();
                    calcTotals();
                }
            };
        });
    }
    bindEvents();
    document.getElementById('discount').addEventListener('input', calcTotals);
    </script>
</body>
</html>
