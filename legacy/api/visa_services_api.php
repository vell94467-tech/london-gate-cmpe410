<?php
require_once base_path('legacy/config/config.php');
require_once __DIR__ . '/../../config/database.php';
require_once base_path('legacy/includes/auth.php');
require_once base_path('legacy/includes/functions.php');

// Required for API - check authentication
lg_requireLogin();
if ($_SESSION['role'] !== 'admin') {
    \App\Legacy\Runtime::status(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    throw new \App\Legacy\LegacyExit;
}

\App\Legacy\Runtime::header('Content-Type: application/json');

$db = lg_getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? null;

try {
    switch ($action) {
        case 'list':
            // Get all visa services with documents
            $stmt = $db->query("
                SELECT * FROM visa_services 
                WHERE is_deleted = 0 
                ORDER BY category, country
            ");
            $visas = $stmt->fetchAll();

            // Get documents for each visa
            foreach ($visas as &$visa) {
                $docStmt = $db->prepare("
                    SELECT document_name FROM visa_service_documents 
                    WHERE service_id = ? 
                    ORDER BY display_order
                ");
                $docStmt->execute([$visa['id']]);
                $visa['documents'] = $docStmt->fetchAll(PDO::FETCH_COLUMN);
            }

            echo json_encode(['success' => true, 'data' => $visas]);
            break;

        case 'get':
            // Get single visa service
            $id = $_GET['id'] ?? null;
            if (!$id) throw new Exception('ID required');

            $stmt = $db->prepare("SELECT * FROM visa_services WHERE id = ?");
            $stmt->execute([$id]);
            $visa = $stmt->fetch();

            if (!$visa) throw new Exception('Visa not found');

            // Get documents
            $docStmt = $db->prepare("
                SELECT document_name FROM visa_service_documents 
                WHERE service_id = ? 
                ORDER BY display_order
            ");
            $docStmt->execute([$id]);
            $visa['documents'] = $docStmt->fetchAll(PDO::FETCH_COLUMN);

            echo json_encode(['success' => true, 'data' => $visa]);
            break;

        case 'save':
            // Save/create visa service
            $data = json_decode(file_get_contents('php://input'), true);

            $required = ['country', 'visa_type', 'category'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    throw new Exception("Missing required field: $field");
                }
            }

            if (isset($data['id']) && $data['id'] > 0) {
                // Update
                $stmt = $db->prepare("
                    UPDATE visa_services 
                    SET country = ?, flag_emoji = ?, visa_type = ?, price = ?, 
                        processing_time = ?, validity = ?, max_stay = ?, 
                        note = ?, alert_note = ?, category = ?, is_active = ?
                    WHERE id = ?
                ");
                $stmt->execute([
                    $data['country'],
                    $data['flag_emoji'] ?? '',
                    $data['visa_type'],
                    $data['price'] ?? '',
                    $data['processing_time'] ?? '',
                    $data['validity'] ?? '',
                    $data['max_stay'] ?? '',
                    $data['note'] ?? '',
                    $data['alert_note'] ?? '',
                    $data['category'],
                    isset($data['is_active']) ? 1 : 0,
                    $data['id']
                ]);
                $id = $data['id'];
            } else {
                // Create
                $stmt = $db->prepare("
                    INSERT INTO visa_services 
                    (service_key, country, flag_emoji, visa_type, price, 
                     processing_time, validity, max_stay, note, alert_note, category, is_active)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $data['service_key'] ?? 'visa_' . time(),
                    $data['country'],
                    $data['flag_emoji'] ?? '',
                    $data['visa_type'],
                    $data['price'] ?? '',
                    $data['processing_time'] ?? '',
                    $data['validity'] ?? '',
                    $data['max_stay'] ?? '',
                    $data['note'] ?? '',
                    $data['alert_note'] ?? '',
                    $data['category'],
                    isset($data['is_active']) ? 1 : 0
                ]);
                $id = $db->lastInsertId();
            }

            // Save documents
            $db->prepare("DELETE FROM visa_service_documents WHERE service_id = ?")->execute([$id]);
            if (isset($data['documents']) && is_array($data['documents'])) {
                foreach ($data['documents'] as $order => $doc) {
                    if (!empty(trim($doc))) {
                        $stmt = $db->prepare("
                            INSERT INTO visa_service_documents (service_id, document_name, display_order)
                            VALUES (?, ?, ?)
                        ");
                        $stmt->execute([$id, trim($doc), $order]);
                    }
                }
            }

            echo json_encode(['success' => true, 'message' => 'Visa service saved', 'id' => $id]);
            break;

        case 'delete':
            // Soft delete visa service
            $id = $_POST['id'] ?? null;
            if (!$id) throw new Exception('ID required');

            $stmt = $db->prepare("UPDATE visa_services SET is_deleted = 1 WHERE id = ?");
            $stmt->execute([$id]);

            echo json_encode(['success' => true, 'message' => 'Visa service deleted']);
            break;

        case 'export_pdf':
            // Export visa catalog as PDF
            // This would require a PDF library like TCPDF
            $filters = $_GET['filters'] ?? [];
            
            // Build query
            $query = "SELECT * FROM visa_services WHERE is_deleted = 0";
            $params = [];

            if (!empty($filters['category'])) {
                $query .= " AND category = ?";
                $params[] = $filters['category'];
            }

            if (!empty($filters['country'])) {
                $query .= " AND country LIKE ?";
                $params[] = "%{$filters['country']}%";
            }

            $query .= " ORDER BY category, country";

            $stmt = $db->prepare($query);
            $stmt->execute($params);
            $visas = $stmt->fetchAll();

            // Get documents for each
            foreach ($visas as &$visa) {
                $docStmt = $db->prepare("
                    SELECT document_name FROM visa_service_documents 
                    WHERE service_id = ? 
                    ORDER BY display_order
                ");
                $docStmt->execute([$visa['id']]);
                $visa['documents'] = $docStmt->fetchAll(PDO::FETCH_COLUMN);
            }

            // Record export
            $stmt = $db->prepare("
                INSERT INTO visa_reports (created_by, report_type, filters, file_path)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['id'] ?? 0,
                'pdf_export',
                json_encode($filters),
                'export_' . time() . '.pdf'
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Export started',
                'data' => $visas,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;

        case 'get_stats':
            // Get visa catalog statistics
            $totalVisa = $db->query("SELECT COUNT(*) as count FROM visa_services WHERE is_deleted = 0")->fetch();
            $activeVisa = $db->query("SELECT COUNT(*) as count FROM visa_services WHERE is_deleted = 0 AND is_active = 1")->fetch();
            $byCategory = $db->query("
                SELECT category, COUNT(*) as count 
                FROM visa_services 
                WHERE is_deleted = 0 
                GROUP BY category
            ")->fetchAll();

            echo json_encode([
                'success' => true,
                'total' => (int)$totalVisa['count'],
                'active' => (int)$activeVisa['count'],
                'by_category' => $byCategory
            ]);
            break;

        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    \App\Legacy\Runtime::status(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
