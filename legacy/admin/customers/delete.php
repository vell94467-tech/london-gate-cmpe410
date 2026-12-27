<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$db = lg_getDB();
$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("DELETE FROM customers WHERE id=?");
$stmt->execute([$id]);
lg_setFlash('success', 'Customer deleted');
lg_redirect('list.php');
