<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$out = [
    'connected' => !$conn->connect_error,
    'connect_error' => $conn->connect_error,
    'errno' => $conn->connect_errno,
    'db_name' => defined('DB_NAME') ? DB_NAME : null,
    'selected_db' => @$conn->query('SELECT DATABASE()')->fetch_row()[0] ?? null,
    'last_error' => $conn->error
];
header('Content-Type: application/json');
echo json_encode($out, JSON_PRETTY_PRINT);
