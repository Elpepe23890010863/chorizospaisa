<?php
// Script de prueba POS - CLI
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/Factura.php';

$pm = new Producto();
$cm = new Cliente();
$vm = new Venta();
$fm = new Factura();

// Obtener primer producto disponible
$productos = $pm->getAll();
if (empty($productos)) {
    echo json_encode(['error' => 'No hay productos disponibles para la prueba']);
    exit(1);
}
$p = $productos[0];
$producto_id = (int)$p['id'];

// Crear cliente de prueba
$cliente_nombre = 'Cliente Prueba CLI';
$cliente_nit = '99999999';
// Crear cliente y obtener su ID directamente (evitar getAll que puede usar joins)
$cm->create($cliente_nombre, $cliente_nit, '', '', '', 'O');
$db = Database::getInstance();
$conn = $db->getConnection();
$cliente_id = null;
// Buscar cliente: si existe columna nit, preferirla; si no, buscar por nombre
$check = $conn->query("SHOW COLUMNS FROM clientes LIKE 'nit'");
if ($check && $check->num_rows > 0) {
    $s = $conn->prepare("SELECT id FROM clientes WHERE nit = ? LIMIT 1");
    if ($s) {
        $s->bind_param('s', $cliente_nit);
        $s->execute();
        $r = $s->get_result();
        $row = $r->fetch_assoc();
        $cliente_id = $row['id'] ?? null;
    }
}
if (!$cliente_id) {
    $s = $conn->prepare("SELECT id FROM clientes WHERE nombre = ? LIMIT 1");
    if ($s) {
        $s->bind_param('s', $cliente_nombre);
        $s->execute();
        $r = $s->get_result();
        $row = $r->fetch_assoc();
        $cliente_id = $row['id'] ?? null;
    }
}
if (!$cliente_id) {
    echo json_encode(['error' => 'No se pudo crear cliente de prueba']);
    exit(1);
}

// Usuario (ID) - ajustar si tu sistema tiene distinto
$usuario_id = 1;

// Crear venta
$tipo = 'presencial';
$metodo_pago = 'efectivo';
$ventaRes = $vm->create($tipo, $metodo_pago, $usuario_id, $cliente_id);
if (empty($ventaRes['success'])) {
    echo json_encode(['error' => 'No se pudo crear venta', 'detalle' => $ventaRes]);
    exit(1);
}
$venta_id = $ventaRes['id'] ?? $ventaRes['venta_id'] ?? null;
if (!$venta_id) {
    echo json_encode(['error' => 'ID de venta no retornado']);
    exit(1);
}

// Agregar detalle (cantidad 1)
$precio = $pm->getPrecioPorCantidad($producto_id, 1);
$add = $vm->agregarDetalle($venta_id, $producto_id, 1, $precio);
if (empty($add['success'])) {
    echo json_encode(['error' => 'No se pudo agregar detalle', 'detalle' => $add]);
    exit(1);
}

// Actualizar total
$vm->actualizarTotal($venta_id);

// Crear factura
$factRes = $fm->crearDesdeVenta($venta_id);

$result = [
    'venta_id' => $venta_id,
    'producto_id' => $producto_id,
    'cliente_id' => $cliente_id,
    'factura' => $factRes
];

echo json_encode($result, JSON_PRETTY_PRINT);
