<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Producto.php';
$pm = new Producto();
$db = $pm->db ?? null; // db is private though; use Database::getInstance()
require_once __DIR__ . '/../config/Database.php';
$dbi = Database::getInstance();
$conn = $dbi->getConnection();
$sql = "SELECT p.id, p.codigo, p.nombre, p.tipo, p.descripcion, p.foto AS imagen, p.activo, p.precio, p.precio_mayorista, p.stock, p.stock_minimo, p.stock_maximo, p.visible_tienda, p.fecha_vencimiento, p.created_at, c.nombre AS categoria_nombre, p.categoria_id
            FROM productos p
            LEFT JOIN categorias c ON p.categoria_id = c.id ";

if (true) $sql .= "ORDER BY tipo ASC, nombre ASC";

$res = $conn->query($sql);
if ($res === false) {
    echo json_encode(['error' => true, 'sql_error' => $conn->error, 'sql' => $sql], JSON_PRETTY_PRINT);
} else {
    $rows = [];
    while ($row = $res->fetch_assoc()) $rows[] = $row;
    echo json_encode(['error' => false, 'count' => count($rows)], JSON_PRETTY_PRINT);
}
