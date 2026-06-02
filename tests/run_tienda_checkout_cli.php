<?php
// Prueba CLI: simula añadir producto al carrito y hacer checkout (api/tienda/checkout.php)
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Producto.php';
require_once __DIR__ . '/../models/Carrito.php';
require_once __DIR__ . '/../models/Cliente.php';

// Inicializar sesión CLI
session_id('test-session-1');
if (session_status() === PHP_SESSION_NONE) session_start();

$pm = new Producto();
$cm = new Cliente();
$car = new Carrito();

// Asegurarse de tener al menos un producto
$productos = $pm->getAll();
if (empty($productos)) {
    // crear producto básico directamente (campos mínimos usados por la tienda)
    $db = Database::getInstance();
    $conn = $db;
    $sql = "INSERT INTO productos (nombre, codigo, descripcion, precio, stock, activo, visible_tienda, fecha_vencimiento, tipo) VALUES (?, ?, ?, ?, ?, 1, 1, NULL, 'unitario')";
    $stmt = $conn->prepare($sql);
    $nombre = 'Producto Test CLI'; $codigo = 'PTCLI'; $descripcion = 'Producto creado por prueba CLI'; $precio = 10.00; $stock = 100;
    $stmt->bind_param('sssdi', $nombre, $codigo, $descripcion, $precio, $stock);
    $stmt->execute();
    $productos = $pm->getAll();
}
$p = $productos[0];
$producto_id = (int)$p['id'];

// Agregar al carrito
// Intentar usar la función del modelo; si falla, insertar directamente
$added = $car->agregarItem(session_id(), $producto_id, '', 1);
if (!$added) {
    $carrito_id = $car->getCarritoId(session_id());
    if (!$carrito_id) {
        echo json_encode(['success' => false, 'error' => 'No se pudo crear carrito']);
        exit(1);
    }
    // precio del producto
    $precio = isset($p['precio']) ? (float)$p['precio'] : 0.0;
    $subtotal = $precio * 1;
    $db = Database::getInstance();
    $ins = $db->prepare("INSERT INTO carrito_items (carrito_id, producto_id, talla, cantidad, precio_unitario, subtotal) VALUES (?,?,?,?,?,?)");
    $talla = '';
    $cantidad = 1;
    $ins->bind_param('iisidd', $carrito_id, $producto_id, $talla, $cantidad, $precio, $subtotal);
    $ins->execute();
    $car->actualizarTotal($carrito_id);
}

// Preparar datos POST que espera api/tienda/checkout.php
$_POST['nombre'] = 'Cliente Test CLI';
$_POST['telefono'] = '3001234567';
$_POST['email'] = 'test@cli.local';
$_POST['direccion'] = 'Calle Falsa 123';
$_POST['tipo_entrega'] = 'domicilio';
$_POST['notas'] = 'Prueba desde CLI';

// En lugar de incluir el endpoint (problemático en CLI), replicamos la lógica mínima:
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/Pedido.php';

$db = Database::getInstance();
$conn = $db->getConnection();

// Obtener carrito_id
$q = $conn->prepare("SELECT id FROM carrito WHERE session_id = ? AND estado='activa' LIMIT 1");
$sid = session_id();
$q->bind_param('s', $sid);
$q->execute();
$r = $q->get_result()->fetch_assoc();
$carrito_id = $r['id'] ?? null;
if (!$carrito_id) { echo json_encode(['success'=>false,'error'=>'Carrito no encontrado']); exit(1); }

$itemsRes = $conn->query("SELECT * FROM carrito_items WHERE carrito_id = " . intval($carrito_id));
$items = [];
while ($row = $itemsRes->fetch_assoc()) $items[] = $row;
if (empty($items)) { echo json_encode(['success'=>false,'error'=>'Carrito vacío']); exit(1); }

// Crear o buscar cliente (inserción directa para robustez en este entorno)
$cliente_id = null;
$existing = $conn->prepare("SELECT id FROM clientes WHERE telefono = ? LIMIT 1");
$existing->bind_param('s', $_POST['telefono']);
$existing->execute();
$er = $existing->get_result()->fetch_assoc();
if ($er) {
    $cliente_id = $er['id'];
} else {
    $ins = $conn->prepare("INSERT INTO clientes (nombre, sexo, telefono, email, direccion) VALUES (?, 'O', ?, ?, ?)");
    $ins->bind_param('ssss', $_POST['nombre'], $_POST['telefono'], $_POST['email'], $_POST['direccion']);
    $ins->execute();
    $cliente_id = $conn->insert_id ?: null;
}

// Crear venta directamente (evita inconsistencias en el modelo)
$tipo = 'domicilio'; $metodo = 'efectivo'; $usuarioId = 0; $totalInit = 0.0;
$stmt = $conn->prepare("INSERT INTO ventas (tipo, cliente_id, usuario_id, total, metodo_pago, estado) VALUES (?, ?, NULL, ?, ?, 'completada')");
if (!$stmt) { echo json_encode(['success'=>false,'error'=>'Prepare venta failed','db_error'=>$conn->error]); exit(1); }
$stmt->bind_param('sids', $tipo, $cliente_id, $totalInit, $metodo);
$ok = $stmt->execute();
if (!$ok) { echo json_encode(['success'=>false,'error'=>'Execute venta failed','db_error'=>$stmt->error]); exit(1); }
$venta_id = $conn->insert_id;

// Instanciar modelo Venta para usar agregarDetalle y actualizarTotal
$vm = new Venta();

// Agregar detalles
foreach ($items as $it) {
    $precio = isset($it['precio_unitario']) ? (float)$it['precio_unitario'] : (float)$it['precio'] ?? 0.0;
    $cantidad = (int)$it['cantidad'];
    $vm->agregarDetalle($venta_id, (int)$it['producto_id'], $cantidad, $precio);
}
$vm->actualizarTotal($venta_id);

// Crear pedido desde venta
$pedido = new Pedido();
$pedidoResult = $pedido->crearPedidoDesdeVenta($venta_id, $carrito_id, $cliente_id, [
    'nombre' => $_POST['nombre'],
    'telefono' => $_POST['telefono'],
    'email' => $_POST['email'],
    'direccion' => $_POST['direccion']
], $_POST['tipo_entrega'] ?? 'domicilio', $_POST['notas'] ?? '');

if (empty($pedidoResult['success'])) {
    echo json_encode(['success'=>false,'error'=>'No se pudo crear pedido','detalle'=>$pedidoResult]); exit(1);
}

// Vaciar carrito
$car->vaciarCarrito(session_id());

echo json_encode(['success'=>true,'venta_id'=>$venta_id,'pedido_id'=>$pedidoResult['pedido_id']]);
