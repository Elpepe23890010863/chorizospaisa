<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$r = $conn->query("SHOW COLUMNS FROM detalle_ventas");
$cols = [];
if ($r) while ($row = $r->fetch_assoc()) $cols[] = $row;
header('Content-Type: application/json');
echo json_encode($cols, JSON_PRETTY_PRINT);
