<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

\App\Legacy\Runtime::header('Content-Type: application/json');

if (!lg_isLoggedIn()) {
    \App\Legacy\Runtime::status(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    throw new \App\Legacy\LegacyExit;
}

$db = lg_getDB();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    \App\Legacy\Runtime::status(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    throw new \App\Legacy\LegacyExit;
}

$input = json_decode(file_get_contents('php://input'), true);
$type = $input['service_type'] ?? '';
$id = intval($input['service_id'] ?? 0);
$status = $input['status'] ?? '';

if (!in_array($type, ['ticket','visa','hotel']) || !$id || !in_array($status, ['paid','partial','unpaid'])) {
    \App\Legacy\Runtime::status(400);
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    throw new \App\Legacy\LegacyExit;
}

$table = $type . 's';
$stmt = $db->prepare("UPDATE $table SET payment_status=? WHERE id=?");
$stmt->execute([$status, $id]);

echo json_encode(['success' => true, 'message' => 'Payment status updated']);
