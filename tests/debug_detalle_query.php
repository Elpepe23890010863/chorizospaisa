<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$sql = "SELECT dv.*, p.nombre as producto_nombre FROM detalle_ventas dv JOIN productos p ON dv.producto_id = p.id WHERE dv.venta_id = 1 ORDER BY dv.id ASC";
$res = $conn->query($sql);
if ($res === false) {
    echo json_encode(['error'=>true,'sql_error'=>$conn->error,'sql'=>$sql], JSON_PRETTY_PRINT);
} else {
    $rows=[]; while($row=$res->fetch_assoc()) $rows[]=$row; echo json_encode(['error'=>false,'count'=>count($rows),'rows'=>$rows], JSON_PRETTY_PRINT);
}
