<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$pageTitle = 'Currency';
$db = lg_getDB();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rate = (float)($_POST['usd_to_iqd'] ?? 0);
    if ($rate <= 0) {
        $error = 'Please enter a valid USD to IQD rate.';
    } else {
        $stmt = $db->prepare('INSERT INTO currency_rates (usd_to_iqd) VALUES (?)');
        $stmt->execute([$rate]);
        lg_setFlash('success', 'Currency rate updated successfully.');
        lg_redirect(APP_URL . '/admin/currency/index.php');
    }
}

$currentRate = lg_getCurrencyRate();
$history = $db->query('SELECT id, usd_to_iqd, last_updated FROM currency_rates ORDER BY id DESC LIMIT 15')->fetchAll();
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
        .currency-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
        .rate-current { font-size: 26px; font-weight: 700; color: var(--admin-primary); }
        .converter-row { display:grid; grid-template-columns: 1fr auto 1fr; gap: 10px; align-items: end; }
        .converter-arrow { text-align:center; font-size:18px; color:var(--admin-text-light); padding-bottom: 10px; }
    </style>
</head>
<body class="admin-body">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="main-content">
        <div class="top-bar">
            <button class="sidebar-toggle"><i class="fas fa-bars"></i></button>
            <h1>Currency</h1>
            <div class="top-bar-right">
                <span>Current Rate: <strong>1 USD = <?= number_format($currentRate, 2) ?> IQD</strong></span>
            </div>
        </div>

        <div class="content-area">
            <?php $flash = lg_getFlash(); if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['message'] ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= lg_sanitize($error) ?></div>
            <?php endif; ?>

            <div class="currency-grid">
                <div class="card">
                    <div class="card-header"><h2>Update USD -> IQD Rate</h2></div>
                    <div class="card-body">
                        <div class="rate-current">1 USD = <?= number_format($currentRate, 2) ?> IQD</div>
                        <p style="margin:8px 0 18px;color:#6c757d;">Set the exchange rate used across the system.</p>
                        <form method="POST" class="admin-form">
                            <div class="form-group">
                                <label>USD to IQD Rate</label>
                                <input type="number" step="0.01" min="0.01" name="usd_to_iqd" value="<?= number_format($currentRate, 2, '.', '') ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Rate</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h2>Quick Converter</h2></div>
                    <div class="card-body">
                        <div class="converter-row">
                            <div class="form-group">
                                <label>USD</label>
                                <input type="number" id="usd_input" step="0.01" value="1">
                            </div>
                            <div class="converter-arrow"><i class="fas fa-exchange-alt"></i></div>
                            <div class="form-group">
                                <label>IQD</label>
                                <input type="number" id="iqd_input" step="1" value="<?= (int)round($currentRate) ?>">
                            </div>
                        </div>
                        <small style="color:#6c757d;">Both directions are supported (USD to IQD and IQD to USD).</small>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top:20px;">
                <div class="card-header"><h2>Rate History</h2></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Rate (1 USD -> IQD)</th>
                                    <th>Updated At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($history)): ?>
                                    <tr><td colspan="3" style="text-align:center;color:#999;">No rate history found</td></tr>
                                <?php else: foreach ($history as $r): ?>
                                    <tr>
                                        <td><?= (int)$r['id'] ?></td>
                                        <td><?= number_format((float)$r['usd_to_iqd'], 2) ?></td>
                                        <td><?= lg_sanitize($r['last_updated']) ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
    <script>
        (function() {
            const rate = <?= json_encode((float)$currentRate) ?>;
            const usd = document.getElementById('usd_input');
            const iqd = document.getElementById('iqd_input');
            let lock = false;

            function usdToIqd() {
                if (lock) return;
                lock = true;
                const v = parseFloat(usd.value || '0');
                iqd.value = Number.isFinite(v) ? (v * rate).toFixed(0) : '0';
                lock = false;
            }

            function iqdToUsd() {
                if (lock) return;
                lock = true;
                const v = parseFloat(iqd.value || '0');
                usd.value = Number.isFinite(v) ? (v / rate).toFixed(2) : '0';
                lock = false;
            }

            usd.addEventListener('input', usdToIqd);
            iqd.addEventListener('input', iqdToUsd);
            usdToIqd();
        })();
    </script>
</body>
</html>
