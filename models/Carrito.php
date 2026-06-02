<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Producto.php';

class Carrito {
    private $db;
    private $producto;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->producto = new Producto();
        $this->crearTablasSiNoExisten();
    }

    private function crearTablasSiNoExisten() {
        try {
            @$this->db->query(
                "CREATE TABLE IF NOT EXISTS carrito (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    session_id VARCHAR(128) NOT NULL,
                    cliente_id INT NULL,
                    estado ENUM('activa','reservada','pagada','cancelada') DEFAULT 'activa',
                    total DECIMAL(10,2) DEFAULT 0,
                    creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    actualizado TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY uk_session (session_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            @$this->db->query(
                "CREATE TABLE IF NOT EXISTS carrito_items (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    carrito_id INT NOT NULL,
                    producto_id INT NOT NULL,
                    talla VARCHAR(50) NULL,
                    cantidad INT NOT NULL,
                    precio_unitario DECIMAL(10,2) NOT NULL,
                    subtotal DECIMAL(10,2) NOT NULL,
                    creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (carrito_id) REFERENCES carrito(id) ON DELETE CASCADE,
                    FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            @$this->db->ensureTableCollation('carrito');
            @$this->db->ensureTableCollation('carrito_items');
        } catch (Exception $e) {
            error_log("Carrito: Error creando tablas: " . $e->getMessage());
        }
    }

    public function getCarritoId($session_id) {
        $s = $this->db->prepare("SELECT id FROM carrito WHERE session_id = ? AND estado = 'activa'");
        if ($s) {
            $s->bind_param("s", $session_id);
            if ($s->execute()) {
                $result = $s->get_result();
                $row = $result ? $result->fetch_assoc() : null;
                if ($row) return $row['id'];
            }
        }

        $s2 = $this->db->prepare("INSERT INTO carrito (session_id) VALUES (?)");
        if ($s2) {
            $s2->bind_param("s", $session_id);
            if ($s2->execute()) return $s2->insert_id;
        }
        return null;
    }

    public function getItems($session_id) {
        $carrito_id = $this->getCarritoId($session_id);
        if (!$carrito_id) return [];
        $s = $this->db->prepare(
            "SELECT ci.*, p.nombre, p.codigo, p.imagen, p.visible_tienda,
                    COALESCE((SELECT stock FROM producto_tallas WHERE producto_id = p.id AND talla = ci.talla COLLATE utf8mb4_unicode_ci), p.stock) as stock_disponible
             FROM carrito_items ci
             JOIN productos p ON ci.producto_id = p.id
             WHERE ci.carrito_id = ?"
        );
        if (!$s) return [];
        $s->bind_param("i", $carrito_id);
        if (!$s->execute()) return [];
        $r = $s->get_result(); $items = [];
        if ($r) {
            while ($row = $r->fetch_assoc()) {
                $items[] = $row;
            }
        }
        return $items;
    }

    public function agregarItem($session_id, $producto_id, $talla, $cantidad) {
        $carrito_id = $this->getCarritoId($session_id);
        if (!$carrito_id) return false;

        $producto = $this->producto->getById($producto_id);
        if (!$producto) return false;
        if (isset($producto['activo']) && !$producto['activo']) return false;
        if (isset($producto['visible_tienda']) && !$producto['visible_tienda']) return false;
        if ($cantidad <= 0) return false;

        if (!empty($talla)) {
            $stock = (int)$this->producto->getStockTotal($producto_id);
            $productoTalla = $this->db->prepare("SELECT stock FROM producto_tallas WHERE producto_id = ? AND talla = ?");
            if ($productoTalla) {
                $productoTalla->bind_param("is", $producto_id, $talla);
                if ($productoTalla->execute()) {
                    $stockData = $productoTalla->get_result();
                    $stockRow = $stockData ? $stockData->fetch_assoc() : null;
                    $stock = $stockRow ? (int)$stockRow['stock'] : 0;
                }
            }
        } else {
            $stock = isset($producto['stock']) ? (int)$producto['stock'] : 0;
        }
        if ($cantidad > $stock) return false;

        $precioUnitario = isset($producto['precio']) ? (float)$producto['precio'] : 0.0;
        $subtotal = $precioUnitario * $cantidad;

        $existing = $this->db->prepare("SELECT id, cantidad FROM carrito_items WHERE carrito_id = ? AND producto_id = ? AND talla <=> ?");
        $row = null;
        if ($existing) {
            $existing->bind_param("iis", $carrito_id, $producto_id, $talla);
            if ($existing->execute()) {
                $existingRes = $existing->get_result();
                $row = $existingRes ? $existingRes->fetch_assoc() : null;
            }
        }

        if ($row) {
            $cantidadNueva = $row['cantidad'] + $cantidad;
            if ($cantidadNueva > $stock) return false;
            $update = $this->db->prepare("UPDATE carrito_items SET cantidad = ?, subtotal = ? WHERE id = ?");
            if ($update) {
                $update->bind_param("idi", $cantidadNueva, $precioUnitario * $cantidadNueva, $row['id']);
                $update->execute();
            }
        } else {
            $insert = $this->db->prepare(
                "INSERT INTO carrito_items (carrito_id, producto_id, talla, cantidad, precio_unitario, subtotal) VALUES (?,?,?,?,?,?)"
            );
            if ($insert) {
                $insert->bind_param("iisidd", $carrito_id, $producto_id, $talla, $cantidad, $precioUnitario, $subtotal);
                $insert->execute();
            }
        }

        $this->actualizarTotal($carrito_id);
        return true;
    }

    public function actualizarCantidad($session_id, $item_id, $cantidad) {
        $carrito_id = $this->getCarritoId($session_id);
        if (!$carrito_id || $cantidad < 1) return false;
        $item = $this->db->prepare("SELECT producto_id, talla FROM carrito_items WHERE id = ? AND carrito_id = ?");
        if (!$item) return false;
        $item->bind_param("ii", $item_id, $carrito_id);
        if (!$item->execute()) return false;
        $itemRes = $item->get_result();
        $row = $itemRes ? $itemRes->fetch_assoc() : null;
        if (!$row) return false;

        $producto = $this->producto->getById($row['producto_id']);
        if (!$producto) return false;

        if (!empty($row['talla'])) {
            $st = $this->db->prepare("SELECT stock FROM producto_tallas WHERE producto_id = ? AND talla = ?");
            if ($st) {
                $st->bind_param("is", $row['producto_id'], $row['talla']);
                if ($st->execute()) {
                    $stockRes = $st->get_result();
                    $stockRow = $stockRes ? $stockRes->fetch_assoc() : null;
                    if (!$stockRow || $cantidad > (int)$stockRow['stock']) return false;
                }
            }
        } elseif ($cantidad > (int)($producto['stock'] ?? 0)) {
            return false;
        }

        $update = $this->db->prepare("UPDATE carrito_items SET cantidad = ?, subtotal = ? WHERE id = ? AND carrito_id = ?");
        if ($update) {
            $update->bind_param("idii", $cantidad, $producto['precio'] * $cantidad, $item_id, $carrito_id);
            $update->execute();
        }
        $this->actualizarTotal($carrito_id);
        return true;
    }

    public function eliminarItem($session_id, $item_id) {
        $carrito_id = $this->getCarritoId($session_id);
        if (!$carrito_id) return false;
        $delete = $this->db->prepare("DELETE FROM carrito_items WHERE id = ? AND carrito_id = ?");
        if ($delete) {
            $delete->bind_param("ii", $item_id, $carrito_id);
            $delete->execute();
        }
        $this->actualizarTotal($carrito_id);
        return true;
    }

    public function vaciarCarrito($session_id) {
        $carrito_id = $this->getCarritoId($session_id);
        if (!$carrito_id) return false;
        $this->db->query("DELETE FROM carrito_items WHERE carrito_id = " . intval($carrito_id));
        $this->actualizarTotal($carrito_id);
        return true;
    }

    public function actualizarTotal($carrito_id) {
        $s = $this->db->prepare("SELECT COALESCE(SUM(subtotal),0) as total FROM carrito_items WHERE carrito_id = ?");
        $total = 0;
        if ($s) {
            $s->bind_param("i", $carrito_id);
            if ($s->execute()) {
                $r = $s->get_result();
                $row = $r ? $r->fetch_assoc() : null;
                $total = $row ? (float)$row['total'] : 0;
            }
        }
        $u = $this->db->prepare("UPDATE carrito SET total = ? WHERE id = ?");
        if ($u) {
            $u->bind_param("di", $total, $carrito_id);
            $u->execute();
        }
    }

    public function getTotal($session_id) {
        $carrito_id = $this->getCarritoId($session_id);
        if (!$carrito_id) return 0;
        $s = $this->db->prepare("SELECT total FROM carrito WHERE id = ?");
        if (!$s) return 0;
        $s->bind_param("i", $carrito_id);
        if (!$s->execute()) return 0;
        $r = $s->get_result();
        $row = $r ? $r->fetch_assoc() : null;
        return $row ? (float)$row['total'] : 0;
    }

    public function cerrarCarrito($session_id) {
        $carrito_id = $this->getCarritoId($session_id);
        if (!$carrito_id) return false;
        $u = $this->db->prepare("UPDATE carrito SET estado = 'reservada' WHERE id = ?");
        if (!$u) return false;
        $u->bind_param("i", $carrito_id);
        return $u->execute();
    }
}
?>