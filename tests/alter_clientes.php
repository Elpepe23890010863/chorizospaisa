<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$res = $conn->query("ALTER TABLE clientes ADD COLUMN IF NOT EXISTS nit VARCHAR(100) DEFAULT NULL");
if ($res === false) echo json_encode(['success'=>false,'error'=>$conn->error]); else echo json_encode(['success'=>true]);
