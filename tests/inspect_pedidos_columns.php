<?php
require_once __DIR__ . '/../config/config.php';
$db = Database::getInstance();
$r = $db->query('SHOW COLUMNS FROM pedidos');
if (!$r) { echo 'ERROR: ' . $db->getConnection()->error . PHP_EOL; exit(1); }
while ($row = $r->fetch_assoc()) {
    echo $row['Field'] . PHP_EOL;
}
