<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$r = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $r->fetch_row()) $tables[] = $row[0];
header('Content-Type: application/json');
echo json_encode($tables, JSON_PRETTY_PRINT);
