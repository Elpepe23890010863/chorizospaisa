<?php
require_once __DIR__ . '/../config/config.php';
$conn = Database::getInstance()->getConnection();
$newHash = password_hash('password', PASSWORD_BCRYPT, ['cost'=>10]);
$stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = 1");
$stmt->bind_param('s', $newHash);
$ok = $stmt->execute();
if (!$ok) echo json_encode(['success'=>false,'error'=>$stmt->error,'conn_error'=>$conn->error]);
else echo json_encode(['success'=>true,'message'=>'Password updated for user id 1']);
