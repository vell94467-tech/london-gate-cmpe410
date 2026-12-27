<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $db = lg_getDB();
    $stmt = $db->prepare('DELETE FROM travel_groups WHERE id = ?');
    $stmt->execute([$id]);
    lg_setFlash('success', 'Travel group deleted successfully.');
}

lg_redirect(APP_URL . '/admin/travel_groups/list.php');
