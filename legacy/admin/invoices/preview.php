<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$db = lg_getDB();

$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT i.*, c.name as customer_name, c.phone, c.email, c.address FROM invoices i LEFT JOIN customers c ON i.customer_id=c.id WHERE i.id=?");
$stmt->execute([$id]);
$invoice = $stmt->fetch();
if (!$invoice) { lg_setFlash('error', 'Invoice not found'); lg_redirect('list.php'); }

$items = $db->prepare("SELECT * FROM invoice_items WHERE invoice_id=?");
$items->execute([$id]);
$items = $items->fetchAll();

$pageTitle = 'Invoice ' . $invoice['invoice_number'];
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
            <h1>🧾 Invoice Preview</h1>
            <div class="top-bar-right">
                <a href="print.php?id=<?= $id ?>" class="btn btn-primary btn-sm" target="_blank"><i class="fas fa-print"></i> Print</a>
                <a href="list.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
        </div>
        <div class="content-area">
            <div class="card"><div class="card-body" style="max-width:800px;margin:0 auto;">
                <div style="display:flex;justify-content:space-between;margin-bottom:30px;padding-bottom:20px;border-bottom:2px solid #4361ee;">
                    <div>
                        <h2 style="color:#4361ee;margin:0;"><?= COMPANY_NAME ?></h2>
                        <p style="color:#666;margin:5px 0;"><?= COMPANY_PHONE ?></p>
                        <p style="color:#666;margin:0;">Erbil, Iraq</p>
                    </div>
                    <div style="text-align:right;">
                        <h2 style="margin:0;">INVOICE</h2>
                        <p style="margin:5px 0;"><strong>#<?= lg_sanitize($invoice['invoice_number']) ?></strong></p>
                        <p style="margin:0;">Date: <?= $invoice['invoice_date'] ?></p>
                        <?php if ($invoice['due_date']): ?><p style="margin:0;">Due: <?= $invoice['due_date'] ?></p><?php endif; ?>
                    </div>
                </div>

                <div style="margin-bottom:30px;">
                    <h4 style="color:#666;margin-bottom:5px;">Bill To:</h4>
                    <p style="margin:2px 0;"><strong><?= lg_sanitize($invoice['customer_name']) ?></strong></p>
                    <?php if ($invoice['phone']): ?><p style="margin:2px 0;"><?= lg_sanitize($invoice['phone']) ?></p><?php endif; ?>
                    <?php if ($invoice['email']): ?><p style="margin:2px 0;"><?= lg_sanitize($invoice['email']) ?></p><?php endif; ?>
                    <?php if ($invoice['address']): ?><p style="margin:2px 0;"><?= lg_sanitize($invoice['address']) ?></p><?php endif; ?>
                </div>

                <table class="data-table" style="margin-bottom:20px;">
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

                <div style="display:flex;justify-content:flex-end;">
                    <table style="width:250px;">
                        <tr><td>Subtotal:</td><td style="text-align:right;"><?= lg_formatMoney($invoice['subtotal'], $invoice['currency']) ?></td></tr>
                        <?php if ($invoice['discount'] > 0): ?>
                        <tr><td>Discount:</td><td style="text-align:right;color:red;">-<?= lg_formatMoney($invoice['discount'], $invoice['currency']) ?></td></tr>
                        <?php endif; ?>
                        <tr style="font-size:1.2em;font-weight:bold;border-top:2px solid #333;">
                            <td>Total:</td><td style="text-align:right;"><?= lg_formatMoney($invoice['total'], $invoice['currency']) ?></td>
                        </tr>
                    </table>
                </div>

                <div style="text-align:center;margin-top:40px;padding-top:20px;border-top:1px solid #eee;color:#999;">
                    <span class="status-badge status-<?= $invoice['status'] ?>" style="font-size:1.1em;"><?= ucfirst($invoice['status']) ?></span>
                    <?php if ($invoice['notes']): ?><p style="margin-top:10px;"><?= lg_sanitize($invoice['notes']) ?></p><?php endif; ?>
                </div>
            </div></div>
        </div>
    </div>
    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
