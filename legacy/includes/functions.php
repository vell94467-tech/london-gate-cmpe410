<?php
require_once __DIR__ . '/../config/database.php';

// ============ GENERAL HELPERS ============

function lg_sanitize($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function lg_redirect($url) {
    \App\Legacy\Runtime::header("Location: $url");
    throw new \App\Legacy\LegacyExit;
}

function lg_setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function lg_getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function lg_generateInvoiceNumber() {
    $db = lg_getDB();
    $stmt = $db->query("SELECT MAX(id) as max_id FROM invoices");
    $row = $stmt->fetch();
    $next = ($row['max_id'] ?? 0) + 1;
    return 'INV-' . str_pad($next, 6, '0', STR_PAD_LEFT);
}

function lg_generateRefNumber() {
    return 'REF-' . strtoupper(bin2hex(random_bytes(4)));
}

// ============ CURRENCY ============

function lg_getCurrencyRate() {
    $db = lg_getDB();
    $stmt = $db->query("SELECT usd_to_iqd FROM currency_rates ORDER BY id DESC LIMIT 1");
    $row = $stmt->fetch();
    return $row ? (float)$row['usd_to_iqd'] : 1460.00;
}

function lg_convertCurrency($amount, $from, $to) {
    $rate = lg_getCurrencyRate();
    if ($from === $to) return $amount;
    if ($from === 'USD' && $to === 'IQD') return $amount * $rate;
    if ($from === 'IQD' && $to === 'USD') return $amount / $rate;
    return $amount;
}

function lg_formatMoney($amount, $currency = 'USD') {
    if ($currency === 'IQD') {
        return number_format($amount, 0) . ' IQD';
    }
    return '$' . rtrim(rtrim(number_format($amount, 2), '0'), '.');
}

// ============ STATISTICS ============

function lg_getDashboardStats() {
    $db = lg_getDB();
    $stats = [];

    $stmt = $db->query("SELECT COUNT(*) as c FROM tickets");
    $stats['total_tickets'] = $stmt->fetch()['c'];

    $stmt = $db->query("SELECT COUNT(*) as c FROM visas");
    $stats['total_visas'] = $stmt->fetch()['c'];

    $stmt = $db->query("SELECT COUNT(*) as c FROM hotels");
    $stats['total_hotels'] = $stmt->fetch()['c'];

    $stmt = $db->query("SELECT COUNT(*) as c FROM customers");
    $stats['total_customers'] = $stmt->fetch()['c'];

    // Monthly revenue (current month)
    $month = date('Y-m');
    $stmt = $db->prepare("SELECT COALESCE(SUM(sale_price),0) as rev FROM tickets WHERE DATE_FORMAT(date,'%Y-%m')=?");
    $stmt->execute([$month]);
    $ticket_rev = $stmt->fetch()['rev'];

    $stmt = $db->prepare("SELECT COALESCE(SUM(sale_price),0) as rev FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
    $stmt->execute([$month]);
    $visa_rev = $stmt->fetch()['rev'];

    $stmt = $db->prepare("SELECT COALESCE(SUM(sale_price),0) as rev FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
    $stmt->execute([$month]);
    $hotel_rev = $stmt->fetch()['rev'];

    $stats['monthly_revenue'] = $ticket_rev + $visa_rev + $hotel_rev;

    // Monthly cost
    $stmt = $db->prepare("SELECT COALESCE(SUM(cost_price),0) as cost FROM tickets WHERE DATE_FORMAT(date,'%Y-%m')=?");
    $stmt->execute([$month]);
    $ticket_cost = $stmt->fetch()['cost'];

    $stmt = $db->prepare("SELECT COALESCE(SUM(cost_price),0) as cost FROM visas WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
    $stmt->execute([$month]);
    $visa_cost = $stmt->fetch()['cost'];

    $stmt = $db->prepare("SELECT COALESCE(SUM(cost_price),0) as cost FROM hotels WHERE DATE_FORMAT(created_at,'%Y-%m')=?");
    $stmt->execute([$month]);
    $hotel_cost = $stmt->fetch()['cost'];

    $stats['monthly_cost'] = $ticket_cost + $visa_cost + $hotel_cost;

    // Monthly expenses
    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as exp FROM expenses WHERE DATE_FORMAT(date,'%Y-%m')=?");
    $stmt->execute([$month]);
    $stats['monthly_expenses'] = $stmt->fetch()['exp'];

    $stats['monthly_profit'] = $stats['monthly_revenue'] - $stats['monthly_cost'];
    $stats['net_profit'] = $stats['monthly_profit'] - $stats['monthly_expenses'];

    // Unpaid counts
    $stmt = $db->query("SELECT COUNT(*) as c FROM tickets WHERE payment_status='unpaid'");
    $stats['unpaid_tickets'] = $stmt->fetch()['c'];

    $stmt = $db->query("SELECT COUNT(*) as c FROM visas WHERE payment_status='unpaid'");
    $stats['unpaid_visas'] = $stmt->fetch()['c'];

    return $stats;
}

function lg_getCustomerStats($customer_id) {
    $db = lg_getDB();
    $stats = [];
    $stmt = $db->prepare("SELECT COUNT(*) as c FROM tickets WHERE customer_id=?");
    $stmt->execute([$customer_id]);
    $stats['tickets'] = $stmt->fetch()['c'];

    $stmt = $db->prepare("SELECT COUNT(*) as c FROM visas WHERE customer_id=?");
    $stmt->execute([$customer_id]);
    $stats['visas'] = $stmt->fetch()['c'];

    $stmt = $db->prepare("SELECT COALESCE(SUM(sale_price),0) as t FROM tickets WHERE customer_id=?");
    $stmt->execute([$customer_id]);
    $ticket_total = $stmt->fetch()['t'];

    $stmt = $db->prepare("SELECT COALESCE(SUM(sale_price),0) as t FROM visas WHERE customer_id=?");
    $stmt->execute([$customer_id]);
    $visa_total = $stmt->fetch()['t'];

    $stats['total_spent'] = $ticket_total + $visa_total;
    return $stats;
}

function lg_getSupplierStats($supplier_id) {
    $db = lg_getDB();
    $stats = [];

    $stmt = $db->prepare("SELECT COUNT(*) as c FROM visas WHERE supplier_id=?");
    $stmt->execute([$supplier_id]);
    $visa_orders = $stmt->fetch()['c'];

    $stmt = $db->prepare("SELECT COUNT(*) as c FROM hotels WHERE supplier_id=?");
    $stmt->execute([$supplier_id]);
    $hotel_orders = $stmt->fetch()['c'];

    $stats['total_orders'] = $visa_orders + $hotel_orders;

    $stmt = $db->prepare("SELECT COALESCE(SUM(amount),0) as t FROM supplier_payments WHERE supplier_id=?");
    $stmt->execute([$supplier_id]);
    $stats['total_paid'] = $stmt->fetch()['t'];

    return $stats;
}

// ============ REMINDERS ============

function lg_getUnpaidReminders() {
    $db = lg_getDB();
    $reminders = [];

    $days_ticket = TICKET_REMINDER_DAYS;
    $days_visa = VISA_REMINDER_DAYS;

    $stmt = $db->prepare("SELECT t.*, c.name as customer_name FROM tickets t LEFT JOIN customers c ON t.customer_id=c.id WHERE t.payment_status='unpaid' AND t.date <= DATE_SUB(CURDATE(), INTERVAL ? DAY)");
    $stmt->execute([$days_ticket]);
    $reminders['tickets'] = $stmt->fetchAll();

    $stmt = $db->prepare("SELECT v.*, c.name as customer_name FROM visas v LEFT JOIN customers c ON v.customer_id=c.id WHERE v.payment_status='unpaid' AND v.created_at <= DATE_SUB(CURDATE(), INTERVAL ? DAY)");
    $stmt->execute([$days_visa]);
    $reminders['visas'] = $stmt->fetchAll();

    return $reminders;
}

// ============ WHATSAPP NOTIFICATION ============

function lg_notifyOwnerWhatsApp($type, $details) {
    $ownerPhone = preg_replace('/[^0-9]/', '', COMPANY_PHONE);
    if (strlen($ownerPhone) <= 10) {
        $ownerPhone = '964' . ltrim($ownerPhone, '0');
    }
    $message = "🔔 New $type Request!\n";
    foreach ($details as $key => $value) {
        $message .= "$key: $value\n";
    }
    $message .= "— " . APP_NAME;

    // Log in DB
    $db = lg_getDB();
    $stmt = $db->prepare("INSERT INTO whatsapp_messages (phone, message, direction, type, status) VALUES (?, ?, 'incoming', 'notification', 'pending')");
    $stmt->execute([$ownerPhone, $message]);

    // Try API if configured
    lg_sendWhatsAppMessage($ownerPhone, $message);

    // Return wa.me link for customer redirect
    return "https://wa.me/" . $ownerPhone . "?text=" . urlencode($message);
}

function lg_sendWhatsAppMessage($phone, $message) {
    $db = lg_getDB();
    $stmt = $db->prepare("INSERT INTO whatsapp_messages (phone, message, type, status) VALUES (?, ?, 'notification', 'pending')");
    $stmt->execute([$phone, $message]);

    $stmt = $db->query("SELECT setting_value FROM settings WHERE setting_key='whatsapp_api_url'");
    $api_url = $stmt->fetch()['setting_value'] ?? '';

    $stmt = $db->query("SELECT setting_value FROM settings WHERE setting_key='whatsapp_api_token'");
    $api_token = $stmt->fetch()['setting_value'] ?? '';

    if (empty($api_url) || empty($api_token)) {
        return false;
    }

    $data = [
        'phone' => $phone,
        'message' => $message
    ];

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_token
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $status = ($httpCode === 200) ? 'sent' : 'failed';
    $msg_id = $db->lastInsertId();
    $stmt = $db->prepare("UPDATE whatsapp_messages SET status=? WHERE id=?");
    $stmt->execute([$status, $msg_id]);

    return $httpCode === 200;
}

// ============ FILE UPLOAD ============

function lg_uploadFile($file, $directory) {
    $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
    $maxSize = 5 * 1024 * 1024; // 5MB

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error'];
    }

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'error' => 'File too large (max 5MB)'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'error' => 'Invalid file type'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $uploadDir = UPLOAD_PATH . '/' . $directory;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filepath = $uploadDir . '/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename];
    }
    return ['success' => false, 'error' => 'Failed to move file'];
}
