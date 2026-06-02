<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();

$sql = "CREATE TABLE IF NOT EXISTS categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$res = $conn->query($sql);
if ($res === false) {
    echo json_encode(['success' => false, 'error' => $conn->error]);
    exit(1);
}
// Insert a default category if none exists
$res2 = $conn->query("SELECT COUNT(*) as c FROM categorias");
$row = $res2->fetch_assoc();
if (intval($row['c']) === 0) {
    $conn->query("INSERT INTO categorias (nombre) VALUES ('Sin categoría')");
}

echo json_encode(['success' => true]);
