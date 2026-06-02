<?php
require_once __DIR__ . '/../config/config.php';
// Crear pedido no requiere login (publico), pero para acciones admin sí
require_once __DIR__ . '/../models/PedidoOnline.php';
require_once __DIR__ . '/../models/Producto.php';

class PedidoOnlineController {
    private $model;
    private $productoModel;

    public function __construct() {
        $this->model = new PedidoOnline();
        $this->productoModel = new Producto();
    }

    // Crear pedido (publico)
    public function crear() {
        $telefono = sanitize($_POST['telefono'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $direccion = sanitize($_POST['direccion'] ?? '');
        $metodoPago = sanitize($_POST['metodo_pago'] ?? 'efectivo');
        $nombre = sanitize($_POST['nombre'] ?? 'Cliente Online');
        $detalles = $_POST['detalles'] ?? [];

        if (empty($telefono) || empty($detalles)) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Teléfono y detalles requeridos']);
            return;
        }

        $pedidoRes = $this->model->create($telefono, $email, $direccion, $metodoPago, 0, $nombre);
        if (empty($pedidoRes['success'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'No se pudo crear pedido']);
            return;
        }

        $pedidoId = $pedidoRes['id'] ?? null;
        foreach ($detalles as $d) {
            $pid = (int)($d['producto_id'] ?? 0);
            $qty = (int)($d['cantidad'] ?? 1);
            $precio = $this->productoModel->getPrecioPorCantidad($pid, $qty);
            $this->model->agregarDetalle($pedidoId, $pid, $qty, $precio);
        }

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'pedido_id' => $pedidoId]);
    }

    // Obtener pendientes (admin)
    public function getPendientes() {
        requireLogin(); requireAdmin();
        $pend = $this->model->getPendientes();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'pendientes' => $pend]);
    }

    // Cambiar estado (admin/vendedor)
    public function cambiarEstado() {
        requireLogin();
        $id = (int)($_POST['id'] ?? 0);
        $nuevo = sanitize($_POST['estado'] ?? 'pendiente');
        $res = $this->model->cambiarEstado($id, $nuevo);
        header('Content-Type: application/json');
        if ($res['success']) echo json_encode(['success' => true]);
        else echo json_encode(['success' => false, 'error' => $res['error'] ?? 'Error al cambiar estado']);
    }

    // Buscar por numero (publico)
    public function buscarPorNumero() {
        $numero = sanitize($_GET['numero'] ?? '');
        $pedido = $this->model->findByNumero($numero);
        header('Content-Type: application/json');
        if ($pedido) echo json_encode(['success' => true, 'pedido' => $pedido]);
        else echo json_encode(['success' => false, 'error' => 'Pedido no encontrado']);
    }
}

$action = $_GET['action'] ?? 'crear';
$ctrl = new PedidoOnlineController();
if (method_exists($ctrl, $action)) $ctrl->$action();
else header('HTTP/1.1 404 Not Found');
