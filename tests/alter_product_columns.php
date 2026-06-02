<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$alter = [];
$alter[] = "ALTER TABLE productos ADD COLUMN IF NOT EXISTS codigo VARCHAR(100) DEFAULT NULL";
$alter[] = "ALTER TABLE productos ADD COLUMN IF NOT EXISTS precio DECIMAL(10,2) DEFAULT 0";
$alter[] = "ALTER TABLE productos ADD COLUMN IF NOT EXISTS precio_mayorista DECIMAL(10,2) DEFAULT 0";
$alter[] = "ALTER TABLE productos ADD COLUMN IF NOT EXISTS stock_maximo INT DEFAULT 0";
$alter[] = "ALTER TABLE productos ADD COLUMN IF NOT EXISTS visible_tienda TINYINT(1) DEFAULT 1";
$alter[] = "ALTER TABLE productos ADD COLUMN IF NOT EXISTS fecha_vencimiento DATE DEFAULT NULL";
$alter[] = "ALTER TABLE productos ADD COLUMN IF NOT EXISTS categoria_id INT DEFAULT NULL";

$errors = [];
foreach ($alter as $sql) {
    $res = $conn->query($sql);
    if ($res === false) $errors[] = $conn->error;
}

if (!empty($errors)) echo json_encode(['success' => false, 'errors' => $errors]);
else echo json_encode(['success' => true]);
