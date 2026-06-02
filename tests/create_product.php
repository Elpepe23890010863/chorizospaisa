<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();

$sql = "CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(100) DEFAULT NULL,
    nombre VARCHAR(255) NOT NULL,
    tipo VARCHAR(50) DEFAULT 'unitario',
    descripcion TEXT DEFAULT NULL,
    foto VARCHAR(255) DEFAULT NULL,
    activo TINYINT(1) DEFAULT 1,
    precio DECIMAL(10,2) DEFAULT 0,
    precio_mayorista DECIMAL(10,2) DEFAULT 0,
    stock INT DEFAULT 0,
    stock_minimo INT DEFAULT 0,
    stock_maximo INT DEFAULT 0,
    visible_tienda TINYINT(1) DEFAULT 1,
    fecha_vencimiento DATE DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    categoria_id INT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$res = $conn->query($sql);
if ($res === false) { echo json_encode(['success'=>false,'error'=>$conn->error]); exit(1); }

// Insert sample product if none exists
$r = $conn->query("SELECT COUNT(*) as c FROM productos"); $row = $r->fetch_assoc();
if (intval($row['c']) === 0) {
    $conn->query("INSERT INTO productos (codigo,nombre,precio,stock,categoria_id) VALUES ('P-TEST','Producto Test',10000,10,1)");
}

echo json_encode(['success' => true]);
