<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/Producto.php';

class VentaController {
    private $ventaModel;
    private $productoModel;

    public function __construct() {
        $this->ventaModel = new Venta();
        $this->productoModel = new Producto();
    }

    // Retorna ventas del día
    public function getDelDia() {
        $ventas = $this->ventaModel->getDelDia();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'ventas' => $ventas]);
    }

    // Agrega un detalle al carrito/venta temporal (AJAX)
    public function agregarDetalle() {
        $productoId = (int)($_POST['producto_id'] ?? 0);
        $cantidad = (int)($_POST['cantidad'] ?? 1);

        $precio = $this->productoModel->getPrecioPorCantidad($productoId, $cantidad);
        if ($precio === null) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Precio no definido']);
            return;
        }

        $subtotal = $precio * $cantidad;
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'producto_id' => $productoId, 'cantidad' => $cantidad, 'precio_unitario' => $precio, 'subtotal' => $subtotal]);
    }

    // Completa la venta y crea registros
    public function completar() {
        $tipo = sanitize($_POST['tipo'] ?? 'presencial');
        $metodoPago = sanitize($_POST['metodo_pago'] ?? 'efectivo');
        $usuarioId = getCurrentUser()['id'] ?? null;
        $clienteId = isset($_POST['cliente_id']) ? (int)$_POST['cliente_id'] : null;
        $detalles = $_POST['detalles'] ?? [];

        // Soportar 'detalles' como JSON string (envío desde JS)
        if (is_string($detalles) && (strpos(trim($detalles), '[') === 0 || strpos(trim($detalles), '{') === 0)) {
            $decoded = json_decode($detalles, true);
            if (is_array($decoded)) $detalles = $decoded;
        }

        if (empty($detalles) || !$usuarioId) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
            return;
        }

        $ventaRes = $this->ventaModel->create($tipo, $metodoPago, $usuarioId, $clienteId);
        if (empty($ventaRes['success'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'No se pudo crear la venta']);
            return;
        }

        $ventaId = $ventaRes['id'] ?? $ventaRes['venta_id'] ?? null;
        foreach ($detalles as $d) {
            $pid = (int)($d['producto_id'] ?? 0);
            $qty = (int)($d['cantidad'] ?? 1);
            $precio = $this->productoModel->getPrecioPorCantidad($pid, $qty);
            $this->ventaModel->agregarDetalle($ventaId, $pid, $qty, $precio);
        }

        $this->ventaModel->actualizarTotal($ventaId);

        // Generar factura automáticamente y devolver número
        require_once __DIR__ . '/../models/Factura.php';
        $factModel = new Factura();
        $fres = $factModel->crearDesdeVenta($ventaId);

        header('Content-Type: application/json');
        if (!empty($fres['success'])) {
            echo json_encode(['success' => true, 'venta_id' => $ventaId, 'numero_factura' => $fres['numero_factura'] ?? null, 'factura_id' => $fres['id'] ?? null]);
        } else {
            echo json_encode(['success' => true, 'venta_id' => $ventaId, 'warning' => 'Venta creada pero no se pudo generar factura', 'error_factura' => $fres['error'] ?? null]);
        }
    }
}

$action = $_GET['action'] ?? 'getDelDia';
$ctrl = new VentaController();
if (method_exists($ctrl, $action)) $ctrl->$action();
else header('HTTP/1.1 404 Not Found');

