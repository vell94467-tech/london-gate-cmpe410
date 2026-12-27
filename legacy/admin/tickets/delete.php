<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $db = lg_getDB();
    $stmt = $db->prepare("DELETE FROM tickets WHERE id = ?");
    $stmt->execute([$id]);
    lg_setFlash('success', 'Ticket deleted successfully.');
} else {
    lg_setFlash('danger', 'Invalid ticket ID.');
}
lg_redirect(APP_URL . '/admin/tickets/list.php');
