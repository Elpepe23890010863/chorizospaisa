<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Producto.php';

class ProductoController {
    private $m;

    public function __construct() { 
        requireLogin(); 
        $this->m = new Producto(); 
    }

    public function index() {
        $productos = $this->m->getAll(true);
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'productos' => $productos]);
    }

    public function show() {
        $id = intval($_GET['id'] ?? 0);
        $producto = $this->m->findById($id);
        header('Content-Type: application/json');
        if ($producto) echo json_encode(['success' => true, 'producto' => $producto]);
        else echo json_encode(['success' => false, 'error' => 'Producto no encontrado']);
    }

    public function create() {
        requireGestorOAdmin();
        $nombre        = trim($_POST['nombre'] ?? '');
        $desc          = trim($_POST['descripcion'] ?? '');
        $precio        = floatval($_POST['precio'] ?? 0);
        $precioMayor   = floatval($_POST['precio_mayorista'] ?? 0);
        $stock         = intval($_POST['stock'] ?? 0);
        $stockMinimo   = intval($_POST['stock_minimo'] ?? 0);
        $stockMaximo   = intval($_POST['stock_maximo'] ?? 0);
        $unidadMedida  = trim($_POST['unidad_medida'] ?? '');
        $marca         = trim($_POST['marca'] ?? '');
        $subcategoria  = trim($_POST['subcategoria'] ?? '');
        $tipoVariante  = trim($_POST['tipo_variante'] ?? '');
        $lote          = trim($_POST['lote'] ?? '');
        $fechaVenc     = trim($_POST['fecha_vencimiento'] ?? '');
        $fechaVenc     = $fechaVenc !== '' ? $fechaVenc : null;
        $cat           = intval($_POST['categoria_id'] ?? 0);
        $visibleTienda = isset($_POST['visible_tienda']) ? 1 : 0;

        if (empty($nombre) || $precio <= 0) return ['error' => 'Nombre y precio obligatorios'];

        $conn = Database::getInstance()->getConnection();
        $s = $conn->prepare(
            "INSERT INTO productos (nombre,descripcion,precio,precio_mayorista,stock,stock_minimo,stock_maximo,unidad_medida,marca,subcategoria,tipo_variante,lote,fecha_vencimiento,categoria_id,visible_tienda) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        if (!$s) return ['error' => 'Error preparando consulta'];
        $s->bind_param("ssddiiissssssii", $nombre, $desc, $precio, $precioMayor, $stock, $stockMinimo, $stockMaximo, $unidadMedida, $marca, $subcategoria, $tipoVariante, $lote, $fechaVenc, $cat, $visibleTienda);
        if ($s->execute()) return ['success' => 'Producto registrado'];
        return ['error' => 'Error al registrar'];
    }

    public function update() {
        requireGestorOAdmin();
        $id            = intval($_POST['id'] ?? 0);
        $nombre        = trim($_POST['nombre'] ?? '');
        $desc          = trim($_POST['descripcion'] ?? '');
        $precio        = floatval($_POST['precio'] ?? 0);
        $precioMayor   = floatval($_POST['precio_mayorista'] ?? 0);
        $stock         = intval($_POST['stock'] ?? 0);
        $stockMinimo   = intval($_POST['stock_minimo'] ?? 0);
        $stockMaximo   = intval($_POST['stock_maximo'] ?? 0);
        $unidadMedida  = trim($_POST['unidad_medida'] ?? '');
        $marca         = trim($_POST['marca'] ?? '');
        $subcategoria  = trim($_POST['subcategoria'] ?? '');
        $tipoVariante  = trim($_POST['tipo_variante'] ?? '');
        $lote          = trim($_POST['lote'] ?? '');
        $fechaVenc     = trim($_POST['fecha_vencimiento'] ?? '');
        $fechaVenc     = $fechaVenc !== '' ? $fechaVenc : null;
        $cat           = intval($_POST['categoria_id'] ?? 0);
        $visibleTienda = isset($_POST['visible_tienda']) ? 1 : 0;

        if ($id <= 0 || empty($nombre) || $precio <= 0) return ['error' => 'Datos inválidos'];
        $conn = Database::getInstance()->getConnection();
        $s = $conn->prepare(
            "UPDATE productos SET nombre=?,descripcion=?,precio=?,precio_mayorista=?,stock=?,stock_minimo=?,stock_maximo=?,unidad_medida=?,marca=?,subcategoria=?,tipo_variante=?,lote=?,fecha_vencimiento=?,categoria_id=?,visible_tienda=? WHERE id=?"
        );
        if (!$s) return ['error' => 'Error preparando consulta'];
        $s->bind_param("ssddiiisssssiii", $nombre, $desc, $precio, $precioMayor, $stock, $stockMinimo, $stockMaximo, $unidadMedida, $marca, $subcategoria, $tipoVariante, $lote, $fechaVenc, $cat, $visibleTienda, $id);
        if ($s->execute()) return ['success' => 'Producto actualizado'];
        return ['error' => 'Error al actualizar'];
    }

    public function delete() {
        requireGestorOAdmin();
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) return ['error' => 'ID inválido'];
        if ($this->m->delete($id)) return ['success' => 'Producto eliminado'];
        return ['error' => 'Error al eliminar'];
    }

}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'index');
$ctrl = new ProductoController();
if (method_exists($ctrl, $action)) $ctrl->$action();
else header('HTTP/1.1 404 Not Found');
