<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$db = lg_getDB();
$id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("DELETE FROM expenses WHERE id=?");
$stmt->execute([$id]);
lg_setFlash('success', 'Expense deleted');
lg_redirect('list.php');
