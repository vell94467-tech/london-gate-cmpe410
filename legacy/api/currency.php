<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

\App\Legacy\Runtime::header('Content-Type: application/json');

$rate = lg_getCurrencyRate();

$amount = floatval($_GET['amount'] ?? 0);
$from = strtoupper($_GET['from'] ?? 'USD');

if ($from === 'USD') {
    $result = ['from' => 'USD', 'to' => 'IQD', 'amount' => $amount, 'converted' => $amount * $rate, 'rate' => $rate];
} else {
    $result = ['from' => 'IQD', 'to' => 'USD', 'amount' => $amount, 'converted' => $rate > 0 ? $amount / $rate : 0, 'rate' => $rate];
}

echo json_encode(['success' => true, 'rate' => $rate, 'data' => $result]);
