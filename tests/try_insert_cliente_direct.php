<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
$db = Database::getInstance();
$conn = $db->getConnection();
$nombre='Cliente Prueba CLI'; $nit='99999999'; $t=''; $e=''; $d=''; $sexo='O';
$check = $conn->query("SHOW COLUMNS FROM clientes LIKE 'nit'");
var_export(['has_nit' => $check && $check->num_rows > 0]);
if ($check && $check->num_rows > 0) {
    $s = $conn->prepare("INSERT INTO clientes(nombre,sexo,telefono,email,direccion,nit)VALUES(?,?,?,?,?,?)");
    if (!$s) { echo '\nprepare_error: '.$conn->error; exit(1); }
    $s->bind_param('ssssss',$nombre,$sexo,$t,$e,$d,$nit);
    $ok = $s->execute();
    var_export(['ok'=>$ok,'error'=>$s->error]);
} else {
    $s = $conn->prepare("INSERT INTO clientes(nombre,sexo,telefono,email,direccion)VALUES(?,?,?,?,?)");
    if (!$s) { echo '\nprepare_error: '.$conn->error; exit(1); }
    $s->bind_param('sssss',$nombre,$sexo,$t,$e,$d);
    $ok = $s->execute();
    var_export(['ok'=>$ok,'error'=>$s->error]);
}
