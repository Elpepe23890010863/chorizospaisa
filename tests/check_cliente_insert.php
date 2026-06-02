<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$cliente_nit = '99999999';
$res = $conn->query("SELECT * FROM clientes WHERE nit='".$conn->real_escape_string($cliente_nit)."' LIMIT 1");
var_export($res ? $res->fetch_assoc() : null);
