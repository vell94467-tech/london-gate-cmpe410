<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$db = lg_getDB();

$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT i.*, c.name as customer_name, c.phone, c.email, c.address FROM invoices i LEFT JOIN customers c ON i.customer_id=c.id WHERE i.id=?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();
if (!$invoice) { throw new \App\Legacy\LegacyExit('Invoice not found'); }

$items = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id=?");
$items->execute([$id]);
$items = $items->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice <?= lg_sanitize($invoice['invoice_number']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; padding: 40px; color: #333; }
        .invoice-header { display: flex; justify-content: space-between; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 3px solid #4361ee; }
        .company-name { color: #4361ee; font-size: 24px; font-weight: 700; }
        .invoice-title { font-size: 28px; color: #333; }
        .invoice-meta { text-align: right; }
        .bill-to { margin-bottom: 30px; }
        .bill-to h4 { color: #666; margin-bottom: 5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background: #4361ee; color: white; padding: 10px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #eee; }
        .totals { display: flex; justify-content: flex-end; }
        .totals table { width: 250px; }
        .totals td { border: none; padding: 5px 10px; }
        .total-row { font-size: 1.3em; font-weight: bold; border-top: 2px solid #333 !important; }
        .footer { text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee; color: #999; font-size: 0.9em; }
        @media print { body { padding: 20px; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:right;margin-bottom:20px;">
        <button onclick="window.print()" style="padding:10px 20px;background:#4361ee;color:white;border:none;border-radius:5px;cursor:pointer;font-size:16px;">🖨️ Print Invoice</button>
    </div>

    <div class="invoice-header">
        <div>
            <div class="company-name"><?= COMPANY_NAME ?></div>
            <p><?= COMPANY_PHONE ?></p>
            <p>Erbil, Iraq</p>
        </div>
        <div class="invoice-meta">
            <div class="invoice-title">INVOICE</div>
            <p><strong>#<?= lg_sanitize($invoice['invoice_number']) ?></strong></p>
            <p>Date: <?= $invoice['invoice_date'] ?></p>
            <?php if ($invoice['due_date']): ?><p>Due: <?= $invoice['due_date'] ?></p><?php endif; ?>
        </div>
    </div>

    <div class="bill-to">
        <h4>Bill To:</h4>
        <p><strong><?= lg_sanitize($invoice['customer_name']) ?></strong></p>
        <?php if ($invoice['phone']): ?><p><?= lg_sanitize($invoice['phone']) ?></p><?php endif; ?>
        <?php if ($invoice['email']): ?><p><?= lg_sanitize($invoice['email']) ?></p><?php endif; ?>
        <?php if ($invoice['address']): ?><p><?= lg_sanitize($invoice['address']) ?></p><?php endif; ?>
    </div>

    <table>
        <thead><tr><th>#</th><th>Description</th><th>Qty</th><th>Unit Price</th><th style="text-align:right;">Total</th></tr></thead>
        <tbody>
            <?php foreach ($items as $idx => $item): ?>
            <tr>
                <td><?= $idx + 1 ?></td>
                <td><?= lg_sanitize($item['description']) ?></td>
                <td><?= $item['quantity'] ?></td>
                <td><?= lg_formatMoney($item['unit_price'], $invoice['currency']) ?></td>
                <td style="text-align:right;"><?= lg_formatMoney($item['total'], $invoice['currency']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals">
        <table>
            <tr><td>Subtotal:</td><td style="text-align:right;"><?= lg_formatMoney($invoice['subtotal'], $invoice['currency']) ?></td></tr>
            <?php if ($invoice['discount'] > 0): ?>
            <tr><td>Discount:</td><td style="text-align:right;color:red;">-<?= lg_formatMoney($invoice['discount'], $invoice['currency']) ?></td></tr>
            <?php endif; ?>
            <tr class="total-row"><td>Total:</td><td style="text-align:right;"><?= lg_formatMoney($invoice['total'], $invoice['currency']) ?></td></tr>
        </table>
    </div>

    <div class="footer">
        <p>Thank you for your business!</p>
        <p><?= COMPANY_NAME ?> | <?= COMPANY_PHONE ?></p>
        <?php if ($invoice['notes']): ?><p style="margin-top:10px;"><?= lg_sanitize($invoice['notes']) ?></p><?php endif; ?>
    </div>
</body>
</html>
