<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Venta.php';

class Pedido {
    private $db;
    private $venta;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->venta = new Venta();
        $this->crearTablasSiNoExisten();
    }

    private function crearTablasSiNoExisten() {
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS pedidos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                venta_id INT NULL,
                carrito_id INT NULL,
                cliente_id INT NULL,
                nombre VARCHAR(255) NOT NULL,
                telefono VARCHAR(80) NOT NULL,
                email VARCHAR(150) NULL,
                direccion TEXT NULL,
                tipo_entrega ENUM('domicilio','recoger_tienda') DEFAULT 'domicilio',
                estado ENUM('pendiente','pagado','enviado','entregado','cancelado') DEFAULT 'pendiente',
                total DECIMAL(10,2) NOT NULL,
                notas TEXT NULL,
                creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // Asegurarse de que la columna carrito_id exista (compatibilidad con esquemas antiguos)
        $checkCarrito = $this->db->query("SHOW COLUMNS FROM pedidos LIKE 'carrito_id'");
        if ($checkCarrito !== false && $checkCarrito->num_rows === 0) {
            @$this->db->query("ALTER TABLE pedidos ADD COLUMN carrito_id INT NULL AFTER venta_id");
        }

        $this->db->query(
            "CREATE TABLE IF NOT EXISTS pedido_detalle (
                id INT AUTO_INCREMENT PRIMARY KEY,
                pedido_id INT NOT NULL,
                producto_id INT NOT NULL,
                talla VARCHAR(50) NULL,
                cantidad INT NOT NULL,
                precio_unitario DECIMAL(10,2) NOT NULL,
                subtotal DECIMAL(10,2) NOT NULL,
                FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
                FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->db->ensureTableCollation('pedidos');
        $this->db->ensureTableCollation('pedido_detalle');
    }

    public function crearPedidoDesdeVenta($venta_id, $carrito_id, $cliente_id, $datosCliente, $tipo_entrega, $notas = '') {
        $venta = $this->venta->getById($venta_id);
        if (!$venta) return ['success' => false, 'error' => 'Venta no encontrada'];

        $total = (float)$venta['total'];
        $nombre = trim($datosCliente['nombre'] ?? 'Cliente Online');
        $telefono = trim($datosCliente['telefono'] ?? '');
        $email = trim($datosCliente['email'] ?? '');
        $direccion = trim($datosCliente['direccion'] ?? '');

        // Adaptar insert a esquema actual de la tabla pedidos (campos envio_*)
        $s = $this->db->prepare(
            "INSERT INTO pedidos (venta_id, carrito_id, cliente_id, envio_nombre, envio_telefono, envio_direccion, tipo_entrega, estado, subtotal, total, notas)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', ?, ?, ?)"
        );
        if (!$s) {
            return ['success' => false, 'error' => 'Error preparando consulta: ' . $this->db->getConnection()->error];
        }
        $subtotal = $total; // usar total de la venta como subtotal por compatibilidad
        $s->bind_param("iiissssdds", $venta_id, $carrito_id, $cliente_id, $nombre, $telefono, $direccion, $tipo_entrega, $subtotal, $total, $notas);
        if (!$s->execute()) return ['success' => false, 'error' => 'Error al crear pedido: ' . $this->db->getConnection()->error];

        $pedido_id = $this->db->getConnection()->insert_id;
        $items = $this->db->query("SELECT * FROM carrito_items WHERE carrito_id = " . intval($carrito_id));
        if ($items) {
            while ($item = $items->fetch_assoc()) {
                $detalle = $this->db->prepare(
                    "INSERT INTO pedido_detalle (pedido_id, producto_id, talla, cantidad, precio_unitario, subtotal) VALUES (?,?,?,?,?,?)"
                );
                if ($detalle) {
                    $detalle->bind_param("iisidd", $pedido_id, $item['producto_id'], $item['talla'], $item['cantidad'], $item['precio_unitario'], $item['subtotal']);
                    $detalle->execute();
                }
            }
        }

        return ['success' => true, 'pedido_id' => $pedido_id];
    }

    public function getAll($estado = '') {
        $sql = "SELECT p.*, c.nombre as cliente_nombre, c.telefono as cliente_telefono, v.tipo_venta, v.estado as venta_estado
                FROM pedidos p
                LEFT JOIN clientes c ON p.cliente_id = c.id
                LEFT JOIN ventas v ON p.venta_id = v.id";
        if ($estado) {
            $sql .= " WHERE p.estado = '" . $this->db->escape($estado) . "'";
        }
        $sql .= " ORDER BY p.creado DESC";
        $r = $this->db->query($sql);
        $a = [];
        while ($row = $r->fetch_assoc()) $a[] = $row;
        return $a;
    }

    public function getById($id) {
        $s = $this->db->prepare("SELECT * FROM pedidos WHERE id = ?");
        $s->bind_param("i", $id);
        $s->execute();
        return $s->get_result()->fetch_assoc();
    }

    public function getDetalle($pedido_id) {
        $s = $this->db->prepare(
            "SELECT pd.*, p.nombre as producto_nombre, p.codigo, p.imagen
             FROM pedido_detalle pd
             JOIN productos p ON pd.producto_id = p.id
             WHERE pd.pedido_id = ?"
        );
        $s->bind_param("i", $pedido_id);
        $s->execute();
        $a = [];
        $r = $s->get_result();
        while ($row = $r->fetch_assoc()) $a[] = $row;
        return $a;
    }

    public function actualizarEstado($id, $estado) {
        $allowed = ['pendiente','pagado','enviado','entregado','cancelado'];
        if (!in_array($estado, $allowed, true)) return false;
        $s = $this->db->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
        $s->bind_param("si", $estado, $id);
        if (!$s->execute()) return false;
        return true;
    }
}
?>