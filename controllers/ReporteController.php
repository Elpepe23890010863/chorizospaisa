<?php
require_once __DIR__ . '/../config/config.php';
requireLogin(); requireAdmin();
require_once __DIR__ . '/../models/Venta.php';
require_once __DIR__ . '/../models/Factura.php';
require_once __DIR__ . '/../config/Database.php';

class ReporteController {
    private $ventaModel;
    private $facturaModel;
    private $db;

    public function __construct() {
        $this->ventaModel = new Venta();
        $this->facturaModel = new Factura();
        $this->db = Database::getInstance();
    }

    public function ventasDelDia() {
        $ventas = $this->ventaModel->getDelDia();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'ventas' => $ventas]);
    }

    public function gananciasDelDia() {
        $gan = $this->ventaModel->getGananciasPorMetodo();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'ganancias' => $gan]);
    }

    public function productosVendidos() {
        $sql = "SELECT p.id, p.nombre, SUM(dv.cantidad) as total_vendido
                FROM detalle_ventas dv
                JOIN productos p ON dv.producto_id = p.id
                JOIN ventas v ON dv.venta_id = v.id
                WHERE DATE(v.fecha) = CURDATE()
                GROUP BY p.id ORDER BY total_vendido DESC";
        $res = $this->db->query($sql);
        $out = [];
        while ($r = $res->fetch_assoc()) $out[] = $r;
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'productos' => $out]);
    }

    // Exportar ventas del día como CSV (alternativa a PhpSpreadsheet)
    public function exportarCSV() {
        $ventas = $this->facturaModel->getDelDia();
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="reporte_ventas_del_dia.csv"');
        $outf = fopen('php://output', 'w');
        fputcsv($outf, ['numero_factura','fecha','total','metodo_pago','tipo_venta']);
        foreach ($ventas as $v) {
            fputcsv($outf, [$v['numero_factura'], $v['fecha'], $v['total'], $v['metodo_pago'], $v['tipo_venta']]);
        }
        fclose($outf);
        exit;
    }
}

$action = $_GET['action'] ?? 'ventasDelDia';
$ctrl = new ReporteController();
if (method_exists($ctrl, $action)) $ctrl->$action();
else header('HTTP/1.1 404 Not Found');
