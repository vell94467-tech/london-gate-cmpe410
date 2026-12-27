<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$db = lg_getDB();
$id = intval($_GET['id'] ?? 0);
$db->prepare("DELETE FROM capital_investments WHERE id=?")->execute([$id]);
lg_setFlash('success', 'Investment deleted');
lg_redirect('investments.php');
