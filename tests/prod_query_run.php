<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$sql = "SELECT p.id, p.codigo, p.nombre, p.tipo, p.descripcion, p.foto AS imagen, p.activo, p.precio, p.precio_mayorista, p.stock, p.stock_minimo, p.stock_maximo, p.visible_tienda, p.fecha_vencimiento, p.created_at, p.categoria_id FROM productos p WHERE activo = 1 ORDER BY tipo ASC, nombre ASC";
$res = $conn->query($sql);
if ($res === false) echo json_encode(['error'=>true,'sql_error'=>$conn->error,'sql'=>$sql], JSON_PRETTY_PRINT);
else { $a=[]; while($row=$res->fetch_assoc()) $a[]=$row; echo json_encode(['error'=>false,'count'=>count($a)], JSON_PRETTY_PRINT); }
