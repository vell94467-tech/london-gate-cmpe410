<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

lg_requireLogin();
if ($_SESSION['role'] !== 'admin') {
    lg_setFlash('error', 'Unauthorized');
    lg_redirect(APP_URL . '/admin/dashboard.php');
}

$db = lg_getDB();

// Install TCPDF if needed - or use built-in
// For now, we'll generate an HTML to PDF solution using simple HTML table export

$type = $_GET['type'] ?? 'list';
$category = $_GET['category'] ?? '';

// Get visa data
$query = "SELECT * FROM visa_services WHERE is_deleted = 0";
$params = [];

if (!empty($category)) {
    $query .= " AND category = ?";
    $params[] = $category;
}

$query .= " ORDER BY category, country";

$stmt = $db->prepare($query);
$stmt->execute($params);
$visas = $stmt->fetchAll();

// Get documents
foreach ($visas as &$visa) {
    $docStmt = $db->prepare("
        SELECT document_name FROM visa_service_documents 
        WHERE service_id = ? 
        ORDER BY display_order
    ");
    $docStmt->execute([$visa['id']]);
    $visa['documents'] = $docStmt->fetchAll(PDO::FETCH_COLUMN);
}

$filename = 'Visa_Catalog_' . date('Y-m-d_H-i-s') . '.pdf';

// Send headers for PDF
\App\Legacy\Runtime::header('Content-Type: application/pdf');
\App\Legacy\Runtime::header('Content-Disposition: attachment; filename="' . $filename . '"');
\App\Legacy\Runtime::header('Cache-Control: no-cache, no-store, must-revalidate');
\App\Legacy\Runtime::header('Pragma: no-cache');
\App\Legacy\Runtime::header('Expires: 0');

// Generate HTML content (will be converted to PDF)
$html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20mm;
            color: #333;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #0C447C;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #0C447C;
            margin: 0;
            font-size: 32px;
        }
        .header p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 12px;
        }
        .category-title {
            background: #0C447C;
            color: white;
            padding: 10px 15px;
            margin-top: 25px;
            margin-bottom: 15px;
            font-size: 14px;
            font-weight: bold;
        }
        .visa-item {
            page-break-inside: avoid;
            border: 1px solid #ddd;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .visa-header {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }
        .visa-flag {
            font-size: 24px;
            margin-right: 15px;
        }
        .visa-title {
            flex: 1;
        }
        .visa-title h3 {
            margin: 0 0 3px 0;
            color: #0C447C;
            font-size: 16px;
        }
        .visa-title p {
            margin: 0;
            color: #666;
            font-size: 12px;
        }
        .visa-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-bottom: 10px;
            font-size: 12px;
        }
        .visa-field {
            padding: 5px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .visa-label {
            color: #888;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .visa-value {
            color: #333;
            margin-top: 2px;
        }
        .price-tag {
            background: #E6F1FB;
            color: #0C447C;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            display: inline-block;
        }
        .documents-list {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #eee;
            font-size: 11px;
        }
        .doc-title {
            font-weight: bold;
            color: #666;
            text-transform: uppercase;
            font-size: 9px;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        .doc-item {
            display: flex;
            gap: 5px;
            margin-bottom: 3px;
            color: #555;
        }
        .doc-dot {
            width: 3px;
            height: 3px;
            background: #bbb;
            border-radius: 50%;
            margin-top: 4px;
            flex-shrink: 0;
        }
        .alert-box {
            background: #fff3cd;
            border-left: 3px solid #ffc107;
            padding: 8px;
            margin-top: 8px;
            font-size: 11px;
            color: #856404;
            border-radius: 2px;
        }
        .note-box {
            background: #f8f9fa;
            border-left: 3px solid #0C447C;
            padding: 8px;
            margin-top: 8px;
            font-size: 11px;
            color: #555;
            border-radius: 2px;
            font-style: italic;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #999;
            text-align: center;
        }
        @page {
            margin: 20mm;
            footer: page_footer;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>London Gate Travel</h1>
        <p>Visa Services Catalog & Pricing</p>
        <p>Generated: DATE_PLACEHOLDER</p>
    </div>
ITEMS_PLACEHOLDER
    <div class="footer">
        <p>London Gate Travel — Licensed Travel & Visa Services<br>
        Erbil, 30m Road, next to Parliament, Kurdistan Region, Iraq<br>
        Phone: +964 750 187 4006 | Email: info@londongate-travel.com</p>
    </div>
</body>
</html>
HTML;

// Build items HTML
$itemsHTML = '';
$currentCategory = '';

foreach ($visas as $visa) {
    if ($currentCategory !== $visa['category']) {
        $currentCategory = $visa['category'];
        $categoryName = ucfirst(str_replace('_', ' ', $currentCategory));
        $itemsHTML .= '<div class="category-title">' . htmlspecialchars($categoryName) . '</div>';
    }

    $itemsHTML .= '<div class="visa-item">';
    $itemsHTML .= '<div class="visa-header">';
    $itemsHTML .= '<div class="visa-flag">' . htmlspecialchars($visa['flag_emoji']) . '</div>';
    $itemsHTML .= '<div class="visa-title">';
    $itemsHTML .= '<h3>' . htmlspecialchars($visa['country']) . '</h3>';
    $itemsHTML .= '<p>' . htmlspecialchars($visa['visa_type']) . '</p>';
    $itemsHTML .= '</div></div>';

    $itemsHTML .= '<div class="visa-grid">';
    $itemsHTML .= '<div class="visa-field"><div class="visa-label">Price</div><div class="visa-value"><span class="price-tag">' . htmlspecialchars($visa['price']) . '</span></div></div>';
    $itemsHTML .= '<div class="visa-field"><div class="visa-label">Processing</div><div class="visa-value">' . htmlspecialchars($visa['processing_time']) . '</div></div>';
    $itemsHTML .= '<div class="visa-field"><div class="visa-label">Validity</div><div class="visa-value">' . htmlspecialchars($visa['validity']) . '</div></div>';
    $itemsHTML .= '<div class="visa-field"><div class="visa-label">Max Stay</div><div class="visa-value">' . htmlspecialchars($visa['max_stay']) . '</div></div>';
    $itemsHTML .= '</div>';

    if (!empty($visa['alert_note'])) {
        $itemsHTML .= '<div class="alert-box"><strong>⚠️</strong> ' . htmlspecialchars($visa['alert_note']) . '</div>';
    }

    if (!empty($visa['note'])) {
        $itemsHTML .= '<div class="note-box">' . htmlspecialchars($visa['note']) . '</div>';
    }

    if (!empty($visa['documents'])) {
        $itemsHTML .= '<div class="documents-list"><div class="doc-title">Required Documents</div>';
        foreach ($visa['documents'] as $doc) {
            $itemsHTML .= '<div class="doc-item"><span class="doc-dot"></span><span>' . htmlspecialchars($doc) . '</span></div>';
        }
        $itemsHTML .= '</div>';
    }

    $itemsHTML .= '</div>';
}

$html = str_replace('DATE_PLACEHOLDER', date('F d, Y H:i'), $html);
$html = str_replace('ITEMS_PLACEHOLDER', $itemsHTML, $html);

// Convert HTML to PDF using a simple approach (this would need a library like TCPDF or Dompdf)
// For now, we'll output HTML that can be printed to PDF
// In production, integrate TCPDF or similar

// Option 1: Output as HTML (user can print to PDF)
\App\Legacy\Runtime::header('Content-Type: text/html; charset=utf-8');
\App\Legacy\Runtime::header('Content-Disposition: inline; filename="' . $filename . '.html"');
echo $html;
?>
