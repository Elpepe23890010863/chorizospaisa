<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * Venta Model - Gestión de ventas presencial/domicilio
 * ═══════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/Database.php';

class Venta {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Obtiene todas las ventas (con filtros opcionales)
     */
    public function getAll($tipo = null, $fecha = null, $limit = 50) {
        // Adaptado a esquema simplificado: la tabla `ventas` puede contener `cliente_nombre` en lugar de cliente_id
        $base = "SELECT v.*, (SELECT COUNT(*) FROM detalle_ventas dv WHERE dv.venta_id = v.id) as total_items FROM ventas v WHERE 1=1";
        $params = [];
        if ($tipo) {
            $base .= " AND v.tipo = ?";
            $params[] = $tipo;
        }
        if ($fecha) {
            $base .= " AND DATE(v.fecha) = ?";
            $params[] = $fecha;
        }
        $base .= " ORDER BY v.fecha DESC LIMIT " . intval($limit);

        if (empty($params)) {
            $result = $this->db->query($base);
            if (!$result) return [];
            $ventas = [];
            while ($row = $result->fetch_assoc()) $ventas[] = $row;
            return $ventas;
        }

        $stmt = $this->db->prepare($base);
        if ($stmt) {
            // bind dynamically
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                if ($res) {
                    $ventas = [];
                    while ($row = $res->fetch_assoc()) $ventas[] = $row;
                    return $ventas;
                }
            }
        }
        return [];
    }

    /**
     * Obtiene una venta por ID con sus detalles
     */
    public function findById($id) {
        $sql = "SELECT v.* FROM ventas v WHERE v.id = ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) return null;
        $res = $stmt->get_result();
        $venta = $res ? $res->fetch_assoc() : null;
        if ($venta) $venta['detalles'] = $this->getDetalles($id);
        return $venta;
    }

    /**
     * Obtiene los detalles de una venta
     */
    public function getDetalles($ventaId) {
        $sql = "SELECT dv.*, p.nombre as producto_nombre
                FROM detalle_ventas dv
                JOIN productos p ON dv.producto_id = p.id
                WHERE dv.venta_id = ?
                ORDER BY dv.id ASC";
        
        $stmt = $this->db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $ventaId);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
            }
        }
        $detalles = [];
        if ($res === false || $res === null) {
            // fallback: ejecutar query directo
            $conn = $this->db->getConnection();
            $r = $conn->query("SELECT dv.*, p.nombre as producto_nombre FROM detalle_ventas dv JOIN productos p ON dv.producto_id = p.id WHERE dv.venta_id = " . intval($ventaId) . " ORDER BY dv.id ASC");
            if ($r) while ($row = $r->fetch_assoc()) $detalles[] = $row;
            return $detalles;
        }

        while ($row = $res->fetch_assoc()) {
            $detalles[] = $row;
        }
        
        return $detalles;
    }

    public function getComprasPorCliente($clienteId) {
        $clienteId = intval($clienteId);
        if ($clienteId <= 0) return [];

        $sql = "SELECT v.* FROM ventas v WHERE v.cliente_id = ? ORDER BY v.fecha DESC";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param('i', $clienteId);
        if (!$stmt->execute()) return [];
        $res = $stmt->get_result();
        if (!$res) return [];

        $compras = [];
        while ($row = $res->fetch_assoc()) {
            $compras[] = $row;
        }
        return $compras;
    }

    public function countComprasPorCliente($clienteId) {
        $clienteId = intval($clienteId);
        if ($clienteId <= 0) return 0;

        $sql = "SELECT COUNT(*) as total FROM ventas WHERE cliente_id = ? AND estado = 'completada'";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return 0;
        $stmt->bind_param('i', $clienteId);
        if (!$stmt->execute()) return 0;
        $res = $stmt->get_result();
        if (!$res) return 0;

        $row = $res->fetch_assoc();
        return $row ? (int)($row['total'] ?? 0) : 0;
    }

    /**
     * Crea una nueva venta
     */
    public function create($tipo, $metodoPago, $usuarioId, $clienteId = null) {
        if (!in_array($tipo, ['presencial', 'domicilio'])) {
            return ['error' => 'Tipo de venta inválido'];
        }
        if (!in_array($metodoPago, ['efectivo', 'transferencia'])) {
            return ['error' => 'Método de pago inválido'];
        }

        $total = 0;
        $sql = "INSERT INTO ventas (tipo, cliente_id, usuario_id, total, metodo_pago, estado)
                VALUES (?, ?, ?, ?, ?, 'completada')";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return ['error' => 'Error preparando consulta'];
        $stmt->bind_param("siids", $tipo, $clienteId, $usuarioId, $total, $metodoPago);
        
        if ($stmt->execute()) {
            return ['success' => true, 'id' => $this->db->lastInsertId()];
        }

        return ['error' => 'Error al crear venta'];
    }

    /**
     * Agrega un detalle a una venta
     */
    public function agregarDetalle($ventaId, $productoId, $cantidad, $precioUnitario) {
        $subtotal = $cantidad * $precioUnitario;

        // Adaptar al esquema existente: columna de precio puede llamarse `precio_unit`
        // Intentar insertar con el nombre moderno, si falla usar el alterno
        $sql = "INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unit, subtotal) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("iiidd", $ventaId, $productoId, $cantidad, $precioUnitario, $subtotal);
        } else {
            // intentar con columna alternativa
            $sql = "INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)";
            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("iiidd", $ventaId, $productoId, $cantidad, $precioUnitario, $subtotal);
            } else {
                return ['error' => 'Error preparando insert detalle: ' . $this->db->getConnection()->error];
            }
        }
        
        if ($stmt->execute()) {
            $this->actualizarTotal($ventaId);
            return ['success' => true];
        }

        return ['error' => 'Error al agregar detalle'];
    }

    /**
     * Actualiza el total de una venta
     */
    public function actualizarTotal($ventaId) {
        $sql = "UPDATE ventas 
                SET total = (SELECT COALESCE(SUM(subtotal), 0) FROM detalle_ventas WHERE venta_id = ?),
                    updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("ii", $ventaId, $ventaId);
        
        return $stmt->execute();
    }

    /**
     * Obtiene ventas del día
     */
    public function getDelDia() {
        $sql = "SELECT v.*, 
                       COALESCE(c.nombre, 'Mayoreo') as cliente_nombre,
                       u.nombre as usuario_nombre,
                       COUNT(dv.id) as total_items
                FROM ventas v
                LEFT JOIN clientes c ON v.cliente_id = c.id
                LEFT JOIN usuarios u ON v.usuario_id = u.id
                LEFT JOIN detalle_ventas dv ON v.id = dv.venta_id
                WHERE DATE(v.fecha) = CURDATE()
                  AND v.estado = 'completada'
                GROUP BY v.id
                ORDER BY v.fecha DESC";
        
        $result = $this->db->query($sql);
        $ventas = [];
        
        while ($row = $result->fetch_assoc()) {
            $ventas[] = $row;
        }
        
        return $ventas;
    }

    /**
     * Resumen de ventas del día
     */
    public function getResumenDelDia() {
        $sql = "SELECT 
                    COUNT(DISTINCT v.id) as total_ventas,
                    COALESCE(SUM(v.total), 0) as monto_total,
                    v.metodo_pago,
                    v.tipo
                FROM ventas v
                WHERE DATE(v.fecha) = CURDATE()
                  AND v.estado = 'completada'
                GROUP BY v.metodo_pago, v.tipo";
        
        $result = $this->db->query($sql);
        $resumen = [];
        
        while ($row = $result->fetch_assoc()) {
            $resumen[] = $row;
        }
        
        return $resumen;
    }

    /**
     * Ganancias por método de pago del día
     */
    public function getGananciasPorMetodo() {
        $sql = "SELECT 
                    v.metodo_pago,
                    COUNT(DISTINCT v.id) as total_ventas,
                    COALESCE(SUM(v.total), 0) as total
                FROM ventas v
                WHERE DATE(v.fecha) = CURDATE()
                  AND v.estado = 'completada'
                GROUP BY v.metodo_pago";
        
        $result = $this->db->query($sql);
        $ganancias = [];
        
        while ($row = $result->fetch_assoc()) {
            $ganancias[] = $row;
        }
        
        return $ganancias;
    }

    /**
     * Cancelar una venta
     */
    public function cancelar($id) {
        $sql = "UPDATE ventas 
                SET estado = 'cancelada', updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }

    /**
     * Cuenta ventas
     */
    public function countAll() {
        $result = $this->db->query("SELECT COUNT(*) as total FROM ventas WHERE estado = 'completada'");
        return (int)$result->fetch_assoc()['total'];
    }

    // Compatibilidad: algunos módulos esperan getById()
    public function getById($id) { return $this->findById($id); }
}

?>
