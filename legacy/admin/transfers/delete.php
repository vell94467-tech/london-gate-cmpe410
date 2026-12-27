<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $db = lg_getDB();
    $stmt = $db->prepare('DELETE FROM transfers WHERE id = ?');
    $stmt->execute([$id]);
    lg_setFlash('success', 'Transfer deleted successfully.');
}

lg_redirect(APP_URL . '/admin/transfers/list.php');
