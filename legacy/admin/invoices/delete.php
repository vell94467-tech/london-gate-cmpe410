<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
lg_requireLogin();
$db = lg_getDB();
$id = intval($_GET['id'] ?? 0);
$db->prepare("DELETE FROM invoice_items WHERE invoice_id=?")->execute([$id]);
$db->prepare("DELETE FROM invoices WHERE id=?")->execute([$id]);
lg_setFlash('success', 'Invoice deleted');
lg_redirect('list.php');
