<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $db = lg_getDB();
    $db->prepare("DELETE FROM visas WHERE id=?")->execute([$id]);
    lg_setFlash('success', 'Visa deleted.');
}
lg_redirect(APP_URL . '/admin/visas/list.php');
