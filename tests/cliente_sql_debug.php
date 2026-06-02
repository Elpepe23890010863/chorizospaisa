<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$sql = "SELECT c.*, COALESCE(num_facturas, 0) as num_facturas FROM clientes c LEFT JOIN (SELECT v.cliente_id, COUNT(f.id) as num_facturas FROM ventas v LEFT JOIN facturas f ON v.id = f.venta_id GROUP BY v.cliente_id) vf ON c.id = vf.cliente_id ORDER BY c.nombre";
$res = $conn->query($sql);
if ($res === false) echo json_encode(['error' => true, 'sql_error' => $conn->error, 'sql' => $sql], JSON_PRETTY_PRINT);
else { $rows = []; while($row = $res->fetch_assoc()) $rows[] = $row; echo json_encode(['error'=>false,'count'=>count($rows)], JSON_PRETTY_PRINT); }
