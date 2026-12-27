<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

\App\Legacy\Runtime::header('Content-Type: application/json');

if (!lg_isLoggedIn()) {
    \App\Legacy\Runtime::status(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    throw new \App\Legacy\LegacyExit;
}

$reminders = lg_getUnpaidReminders();

echo json_encode([
    'success' => true,
    'data' => $reminders,
    'count' => count($reminders)
]);
