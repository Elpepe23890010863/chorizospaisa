<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();
require_once __DIR__ . '/../models/ProduccionDiaria.php';

class ProduccionDiariaController {
    private $model;

    public function __construct() {
        $this->model = new ProduccionDiaria();
    }

    public function getHoy() {
        $data = $this->model->getHoy();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'produccion' => $data]);
    }

    public function registrar() {
        requireAdmin();
        $productoId = (int)($_POST['producto_id'] ?? 0);
        $unidades = (int)($_POST['unidades'] ?? 0);
        $usuarioId = getCurrentUser()['id'] ?? null;

        if (!$productoId || $unidades <= 0) {
            flashSet('error', 'Datos inválidos');
            redirect('views/inventario.php');
        }

        $res = $this->model->createOUpdate($productoId, $unidades, $usuarioId);
        if ($res['success']) flashSet('success', 'Producción registrada');
        else flashSet('error', $res['error'] ?? 'Error al registrar');

        redirect('views/inventario.php');
    }

    public function alertas() {
        $umbral = (int)($_GET['umbral'] ?? 10);
        $alerts = $this->model->getAlertasBajoStock($umbral);
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'alertas' => $alerts]);
    }
}

$action = $_GET['action'] ?? 'getHoy';
$ctrl = new ProduccionDiariaController();
if (method_exists($ctrl, $action)) $ctrl->$action();
else header('HTTP/1.1 404 Not Found');
