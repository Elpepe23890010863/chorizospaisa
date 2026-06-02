<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * PedidoOnline Model - Gestión de pedidos desde tienda online
 * ═══════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/Database.php';

class PedidoOnline {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Obtiene todos los pedidos
     */
    public function getAll($estado = null, $limit = 50) {
        $sql = "SELECT po.*, 
                       COUNT(dpo.id) as total_items
                FROM pedidos_online po
                LEFT JOIN detalle_pedidos_online dpo ON po.id = dpo.pedido_id
                WHERE 1=1";
        
        if ($estado) {
            $sql .= " AND po.estado = ?";
        }
        
        $sql .= " GROUP BY po.id
                  ORDER BY po.fecha DESC
                  LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        
        if ($estado) {
            $stmt->bind_param("si", $estado, $limit);
        } else {
            $stmt->bind_param("i", $limit);
        }
        
        if (!$stmt->execute()) return [];
        
        $res = $stmt->get_result();
        $pedidos = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $pedidos[] = $row;
            }
        }
        
        return $pedidos;
    }

    /**
     * Obtiene un pedido por ID
     */
    public function findById($id) {
        $sql = "SELECT po.* FROM pedidos_online po WHERE po.id = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) return null;
        
        $res = $stmt->get_result();
        $pedido = $res ? $res->fetch_assoc() : null;
        
        if ($pedido) {
            $pedido['detalles'] = $this->getDetalles($id);
        }
        
        return $pedido;
    }

    /**
     * Obtiene un pedido por número de pedido
     */
    public function findByNumero($numeroPedido) {
        $sql = "SELECT po.* FROM pedidos_online po WHERE po.numero_pedido = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param("s", $numeroPedido);
        if (!$stmt->execute()) return null;
        
        $res = $stmt->get_result();
        $pedido = $res ? $res->fetch_assoc() : null;
        
        if ($pedido) {
            $pedido['detalles'] = $this->getDetalles($pedido['id']);
        }
        
        return $pedido;
    }

    /**
     * Obtiene detalles de un pedido
     */
    public function getDetalles($pedidoId) {
        $sql = "SELECT dpo.*, p.nombre as producto_nombre
                FROM detalle_pedidos_online dpo
                JOIN productos p ON dpo.producto_id = p.id
                WHERE dpo.pedido_id = ?
                ORDER BY dpo.id ASC";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("i", $pedidoId);
        if (!$stmt->execute()) return [];
        
        $res = $stmt->get_result();
        $detalles = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $detalles[] = $row;
            }
        }
        
        return $detalles;
    }

    /**
     * Crea un nuevo pedido online
     */
    public function create($telefonoCliente, $emailCliente, $direccionEntrega, $metodoPago, $total, $nombreCliente = 'Cliente Online', $clienteId = null) {
        // Generar número de pedido único
        $numeroPedido = generateOrderNumber();

        $sql = "INSERT INTO pedidos_online (numero_pedido, cliente_id, telefono_cliente, email_cliente, direccion_entrega, metodo_pago, total, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente')";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return ['error' => 'Error preparando pedido'];
        $stmt->bind_param("sissssd", $numeroPedido, $clienteId, $telefonoCliente, $emailCliente, $direccionEntrega, $metodoPago, $total);
        
        if ($stmt->execute()) {
            $pedidoId = $this->db->lastInsertId();
            
            // Si no existe cliente registrado, crear uno
            if (!$clienteId) {
                require_once __DIR__ . '/Cliente.php';
                $clienteModel = new Cliente();
                $clienteModel->create($nombreCliente, $telefonoCliente, $direccionEntrega, $emailCliente);
            }
            
            return ['success' => true, 'id' => $pedidoId, 'numero' => $numeroPedido];
        }

        return ['error' => 'Error al crear pedido'];
    }

    /**
     * Agrega detalle a un pedido
     */
    public function agregarDetalle($pedidoId, $productoId, $cantidad, $precioUnitario) {
        $subtotal = $cantidad * $precioUnitario;

        $sql = "INSERT INTO detalle_pedidos_online (pedido_id, producto_id, cantidad, precio_unitario, subtotal)
                VALUES (?, ?, ?, ?, ?)";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return ['error' => 'Error preparando detalle'];
        $stmt->bind_param("iiidd", $pedidoId, $productoId, $cantidad, $precioUnitario, $subtotal);
        
        if ($stmt->execute()) {
            $this->actualizarTotal($pedidoId);
            return ['success' => true];
        }

        return ['error' => 'Error al agregar detalle'];
    }

    /**
     * Actualiza el total de un pedido
     */
    public function actualizarTotal($pedidoId) {
        $sql = "UPDATE pedidos_online 
                SET total = (SELECT COALESCE(SUM(subtotal), 0) FROM detalle_pedidos_online WHERE pedido_id = ?),
                    updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return false;
        $stmt->bind_param("ii", $pedidoId, $pedidoId);
        
        return $stmt->execute();
    }

    /**
     * Cambia el estado de un pedido
     */
    public function cambiarEstado($id, $nuevoEstado) {
        $estadosValidos = ['pendiente', 'confirmado', 'en_camino', 'entregado', 'cancelado'];
        
        if (!in_array($nuevoEstado, $estadosValidos)) {
            return ['error' => 'Estado inválido'];
        }

        $sql = "UPDATE pedidos_online 
                SET estado = ?, updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return ['error' => 'Error preparando estado'];
        $stmt->bind_param("si", $nuevoEstado, $id);
        
        if ($stmt->execute()) {
            return ['success' => true];
        }

        return ['error' => 'Error al actualizar estado'];
    }

    /**
     * Obtiene pedidos pendientes
     */
    public function getPendientes() {
        $sql = "SELECT po.*, COUNT(dpo.id) as total_items
                FROM pedidos_online po
                LEFT JOIN detalle_pedidos_online dpo ON po.id = dpo.pedido_id
                WHERE po.estado = 'pendiente'
                GROUP BY po.id
                ORDER BY po.fecha ASC";
        
        $result = $this->db->query($sql);
        $pedidos = [];
        
        while ($row = $result->fetch_assoc()) {
            $pedidos[] = $row;
        }
        
        return $pedidos;
    }

    /**
     * Obtiene pedidos por teléfono (para seguimiento público)
     */
    public function findByTelefono($telefono) {
        $sql = "SELECT po.* FROM pedidos_online po WHERE po.telefono_cliente = ? ORDER BY po.fecha DESC LIMIT 10";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("s", $telefono);
        if (!$stmt->execute()) return [];
        
        $res = $stmt->get_result();
        $pedidos = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $pedidos[] = $row;
            }
        }
        
        return $pedidos;
    }

    /**
     * Cuenta pedidos
     */
    public function countAll() {
        $result = $this->db->query("SELECT COUNT(*) as total FROM pedidos_online WHERE estado != 'cancelado'");
        return (int)$result->fetch_assoc()['total'];
    }

    /**
     * Cuenta pedidos pendientes
     */
    public function countPendientes() {
        $result = $this->db->query("SELECT COUNT(*) as total FROM pedidos_online WHERE estado = 'pendiente'");
        return (int)$result->fetch_assoc()['total'];
    }
}
