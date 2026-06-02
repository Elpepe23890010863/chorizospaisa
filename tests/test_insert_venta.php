<?php
require_once __DIR__ . '/../config/config.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$tipo='domicilio'; $clienteId = 0; $usuarioId = 0; $total=0.0; $metodoPago='efectivo';
$stmt = $conn->prepare("INSERT INTO ventas (tipo, cliente_id, usuario_id, total, metodo_pago, estado) VALUES (?, ?, ?, ?, ?, 'completada')");
if (!$stmt) { echo json_encode(['ok'=>false,'error'=>$conn->error]); exit; }
$stmt->bind_param('siids', $tipo, $clienteId, $usuarioId, $total, $metodoPago);
$ok = $stmt->execute();
echo json_encode(['ok'=>$ok,'error'=>$stmt->error,'conn_error'=>$conn->error]);
