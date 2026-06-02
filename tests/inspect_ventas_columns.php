<?php
require_once __DIR__ . '/../config/config.php';
$db = Database::getInstance()->getConnection();
$r = $db->query('SHOW COLUMNS FROM ventas');
$out = [];
while ($row = $r->fetch_assoc()) $out[] = $row;
echo json_encode($out, JSON_PRETTY_PRINT);
