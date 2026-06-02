<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * Factura Model - Gestión de facturas
 * ═══════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/Database.php';

class Factura {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Obtiene todas las facturas
     */
    public function getAll($limit = 50) {
        $sql = "SELECT f.* FROM facturas f
                ORDER BY f.fecha DESC
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("i", $limit);
        if (!$stmt->execute()) return [];
        
        $res = $stmt->get_result();
        $facturas = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $facturas[] = $row;
            }
        }
        
        return $facturas;
    }

    /**
     * Obtiene una factura por ID
     */
    public function findById($id) {
        $sql = "SELECT f.* FROM facturas f WHERE f.id = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) return null;
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    /**
     * Obtiene una factura por número
     */
    public function findByNumero($numero) {
        $sql = "SELECT f.* FROM facturas f WHERE f.numero_factura = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param("s", $numero);
        if (!$stmt->execute()) return null;
        $res = $stmt->get_result();
        return $res ? $res->fetch_assoc() : null;
    }

    /**
     * Crea una factura para una venta presencial/domicilio
     */
    public function crearDesdeVenta($ventaId) {
        require_once __DIR__ . '/Venta.php';
        $ventaModel = new Venta();
        $venta = $ventaModel->findById($ventaId);
        
        if (!$venta) {
            return ['error' => 'Venta no encontrada'];
        }

        $numeroFactura = generateInvoiceNumber();

        $sql = "INSERT INTO facturas (numero_factura, venta_id, fecha, total, metodo_pago, tipo_venta, generada_en)
                VALUES (?, ?, NOW(), ?, ?, ?, 'venta')";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return ['error' => 'Error preparando factura'];
        $stmt->bind_param("sidss", $numeroFactura, $ventaId, $venta['total'], $venta['metodo_pago'], $venta['tipo']);
        
        if ($stmt->execute()) {
            return ['success' => true, 'id' => $this->db->lastInsertId(), 'numero_factura' => $numeroFactura];
        }

        return ['error' => 'Error al crear factura'];
    }

    /**
     * Crea una factura para un pedido online
     */
    public function criarDesdePedido($pedidoId) {
        require_once __DIR__ . '/PedidoOnline.php';
        $pedidoModel = new PedidoOnline();
        $pedido = $pedidoModel->findById($pedidoId);
        
        if (!$pedido) {
            return ['error' => 'Pedido no encontrado'];
        }

        $numeroFactura = generateInvoiceNumber();

        $sql = "INSERT INTO facturas (numero_factura, pedido_id, fecha, total, metodo_pago, tipo_venta, generada_en)
                VALUES (?, ?, NOW(), ?, ?, 'online', 'pedido')";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return ['error' => 'Error preparando factura'];
        $stmt->bind_param("sidss", $numeroFactura, $pedidoId, $pedido['total'], $pedido['metodo_pago']);
        
        if ($stmt->execute()) {
            return ['success' => true, 'id' => $this->db->lastInsertId(), 'numero_factura' => $numeroFactura];
        }

        return ['error' => 'Error al crear factura'];
    }

    /**
     * Obtiene facturas del día
     */
    public function getDelDia() {
        $sql = "SELECT f.* FROM facturas f
                WHERE DATE(f.fecha) = CURDATE()
                ORDER BY f.fecha DESC";
        
        $result = $this->db->query($sql);
        $facturas = [];
        
        while ($row = $result->fetch_assoc()) {
            $facturas[] = $row;
        }
        
        return $facturas;
    }

    /**
     * Obtiene facturas de una venta específica
     */
    public function getByVenta($ventaId) {
        $sql = "SELECT f.* FROM facturas f 
                WHERE f.venta_id = ?
                ORDER BY f.fecha DESC";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("i", $ventaId);
        if (!$stmt->execute()) return [];
        $res = $stmt->get_result();
        $facturas = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $facturas[] = $row;
            }
        }
        
        return $facturas;
    }

    /**
     * Obtiene facturas de un pedido específico
     */
    public function getByPedido($pedidoId) {
        $sql = "SELECT f.* FROM facturas f 
                WHERE f.pedido_id = ?
                ORDER BY f.fecha DESC";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("i", $pedidoId);
        if (!$stmt->execute()) return [];
        $res = $stmt->get_result();
        $facturas = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $facturas[] = $row;
            }
        }
        
        return $facturas;
    }

    /**
     * Total de ingresos del día
     */
    public function getIngresoDelDia() {
        $sql = "SELECT COALESCE(SUM(total), 0) as total FROM facturas 
                WHERE DATE(fecha) = CURDATE()";
        
        $result = $this->db->query($sql);
        $row = $result->fetch_assoc();
        
        return (float)$row['total'];
    }

    /**
     * Total de ingresos por tipo de venta
     */
    public function getIngresosPorTipo() {
        $sql = "SELECT tipo_venta, 
                       COUNT(*) as total_facturas,
                       COALESCE(SUM(total), 0) as total_ingresos
                FROM facturas
                WHERE DATE(fecha) = CURDATE()
                GROUP BY tipo_venta";
        
        $result = $this->db->query($sql);
        $ingresos = [];
        
        while ($row = $result->fetch_assoc()) {
            $ingresos[] = $row;
        }
        
        return $ingresos;
    }

    /**
     * Cuenta total de facturas
     */
    public function countAll() {
        $result = $this->db->query("SELECT COUNT(*) as total FROM facturas");
        return (int)$result->fetch_assoc()['total'];
    }
    /**
     * Crear factura rápida (compatibilidad con vistas antiguas)
     * @param int|null $ventaId
     */
    public function crear($ventaId, $cliente_nombre, $cliente_documento, $subtotal, $descuento, $total) {
        $numero = generateInvoiceNumber();

        // intentar obtener metodo_pago y tipo desde la venta
        $metodo_pago = null;
        $tipo_venta = 'presencial';
        if ($ventaId) {
            $s = $this->db->prepare("SELECT metodo_pago, tipo FROM ventas WHERE id = ? LIMIT 1");
            if ($s) {
                $s->bind_param("i", $ventaId);
                if ($s->execute()) {
                    $res = $s->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    if ($row) {
                        $metodo_pago = $row['metodo_pago'] ?? null;
                        $tipo_venta = $row['tipo'] ?? $tipo_venta;
                    }
                }
            }
        }

        $sql = "INSERT INTO facturas (numero_factura, venta_id, cliente_nombre, cliente_documento, subtotal, descuento, total, metodo_pago, tipo_venta, generada_en, fecha)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'venta', NOW())";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) return ['error' => 'Error preparando factura'];
        $stmt->bind_param("sissddsss", $numero, $ventaId, $cliente_nombre, $cliente_documento, $subtotal, $descuento, $total, $metodo_pago, $tipo_venta);

        if ($stmt->execute()) {
            return ['success' => true, 'id' => $this->db->lastInsertId(), 'numero_factura' => $numero];
        }

        return ['error' => 'Error al crear factura'];
    }
}

?>
