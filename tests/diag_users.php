<?php
require_once __DIR__ . '/../config/config.php';
$conn = Database::getInstance()->getConnection();
$q = $conn->query("SELECT id,email FROM usuarios LIMIT 10");
if ($q === false) { echo json_encode(['error'=>$conn->error]); exit(1);} 
$out = [];
while ($r = $q->fetch_assoc()) $out[] = $r;
echo json_encode($out, JSON_PRETTY_PRINT);
