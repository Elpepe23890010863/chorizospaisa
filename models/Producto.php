<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * Producto Model - Gestión de productos
 * ═══════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/Database.php';

class Producto {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->ensureProductColumns();
    }

    private function ensureProductColumns() {
        $columns = [
            'codigo'           => "VARCHAR(100) DEFAULT NULL",
            'precio_mayorista' => "DECIMAL(12,2) NOT NULL DEFAULT 0",
            'stock_minimo'     => "INT NOT NULL DEFAULT 0",
            'stock_maximo'     => "INT NOT NULL DEFAULT 0",
            'unidad_medida'    => "VARCHAR(50) DEFAULT NULL",
            'marca'            => "VARCHAR(100) DEFAULT NULL",
            'subcategoria'     => "VARCHAR(100) DEFAULT NULL",
            'tipo_variante'    => "VARCHAR(150) DEFAULT NULL",
            'lote'             => "VARCHAR(100) DEFAULT NULL",
            'fecha_vencimiento'=> "DATE DEFAULT NULL",
            'visible_tienda'   => "TINYINT(1) NOT NULL DEFAULT 0",
            'imagen'           => "VARCHAR(255) DEFAULT NULL",
            'categoria_id'     => "INT DEFAULT NULL",
            'activo'           => "TINYINT(1) NOT NULL DEFAULT 1",
            'tipo'             => "ENUM('unitario','combo') NOT NULL DEFAULT 'unitario'"
        ];

        foreach ($columns as $name => $definition) {
            $check = $this->db->query("SHOW COLUMNS FROM productos LIKE '{$name}'");
            if (!$check || $check->num_rows === 0) {
                @$this->db->query("ALTER TABLE productos ADD COLUMN {$name} {$definition}");
            }
        }
    }

    /**
     * Obtiene todos los productos activos
     */
    public function getAll($soloActivos = true) {
        $sql = "SELECT p.*, c.nombre AS categoria_nombre FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id ";
        
        if ($soloActivos) {
            $sql .= "WHERE p.activo = 1 ";
        }
        
        $sql .= "ORDER BY p.tipo ASC, p.nombre ASC";
        
        $result = $this->db->query($sql);
        if ($result === false) {
            error_log('Producto::getAll error: ' . $this->db->getConnection()->error);
            return [];
        }

        $productos = [];
        
        while ($row = $result->fetch_assoc()) {
            $productos[] = array_merge([
                'precio'           => 0,
                'precio_mayorista' => 0,
                'stock'            => 0,
                'stock_minimo'     => 0,
                'stock_maximo'     => 0,
                'unidad_medida'    => '',
                'marca'            => '',
                'subcategoria'     => '',
                'tipo_variante'    => '',
                'lote'             => '',
                'visible_tienda'   => 0,
                'fecha_vencimiento'=> null,
                'imagen'           => null,
                'codigo'           => null,
                'categoria_id'     => null,
                'tipo'             => 'unitario',
                'descripcion'      => ''
            ], $row);
        }
        
        return $productos;
    }

    /**
     * Obtiene un producto por ID con sus precios escalonados
     */
    public function findById($id) {
        $sql = "SELECT p.* FROM productos p WHERE p.id = ?";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) return null;
        
        $producto = $stmt->get_result()->fetch_assoc();
        
        if ($producto) {
            // Agregar precios escalonados
            $producto['precios'] = $this->getPreciosEscalonados($id);
        }
        
        return $producto;
    }

    /**
     * Obtiene los precios escalonados de un producto
     */
    public function getPreciosEscalonados($productoId) {
        $sql = "SELECT id, cantidad_min, cantidad_max, precio, created_at 
                FROM precios_escalonados 
                WHERE producto_id = ? 
                ORDER BY cantidad_min ASC";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return [];
        $stmt->bind_param("i", $productoId);
        $stmt->execute();
        
        $precios = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $precios[] = $row;
        }
        
        return $precios;
    }

    /**
     * Obtiene el precio de un producto según cantidad
     */
    public function getPrecioPorCantidad($productoId, $cantidad) {
        $sql = "SELECT precio FROM precios_escalonados 
                WHERE producto_id = ? 
                AND cantidad_min <= ? 
                AND cantidad_max >= ?
                LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $p = $this->findById($productoId);
            if ($p) {
                if ($cantidad > 1 && floatval($p['precio_mayorista'] ?? 0) > 0) {
                    return floatval($p['precio_mayorista']);
                }
                return floatval($p['precio'] ?? 0);
            }
            return 0;
        }

        $stmt->bind_param("iii", $productoId, $cantidad, $cantidad);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        if ($row && isset($row['precio'])) return (float)$row['precio'];

        $p = $this->findById($productoId);
        if ($p) {
            if ($cantidad > 1 && floatval($p['precio_mayorista'] ?? 0) > 0) {
                return floatval($p['precio_mayorista']);
            }
            return floatval($p['precio'] ?? 0);
        }

        return 0;
    }

    /**
     * Crea un nuevo producto
     */
    public function create($nombre, $descripcion = '', $precio = 0, $precioMayor = 0, $stock = 0, $stockMinimo = 0, $stockMaximo = 0, $unidadMedida = '', $marca = '', $subcategoria = '', $tipoVariante = '', $lote = '', $fechaVenc = null, $categoriaId = null, $visibleTienda = 0, $imagen = null, $codigo = null) {
        if ($precio <= 0) {
            return ['error' => 'El precio debe ser mayor a 0'];
        }

        $tipo = !empty($tipoVariante) ? 'combo' : 'unitario';
        if (empty($codigo)) {
            $codigo = $this->generarCodigo();
        }

        $sql = "INSERT INTO productos (nombre, tipo, descripcion, precio, precio_mayorista, stock, stock_minimo, stock_maximo, unidad_medida, marca, subcategoria, tipo_variante, lote, fecha_vencimiento, categoria_id, visible_tienda, imagen, codigo, activo) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return ['error' => 'Error preparando consulta'];
        }

        $stmt->bind_param(
            "sssddiiissssssiiis",
            $nombre,
            $tipo,
            $descripcion,
            $precio,
            $precioMayor,
            $stock,
            $stockMinimo,
            $stockMaximo,
            $unidadMedida,
            $marca,
            $subcategoria,
            $tipoVariante,
            $lote,
            $fechaVenc,
            $categoriaId,
            $visibleTienda,
            $imagen,
            $codigo
        );
        
        if ($stmt->execute()) {
            return ['success' => true, 'id' => $this->db->lastInsertId(), 'codigo' => $codigo];
        }

        return ['error' => 'Error al crear producto'];
    }

    /**
     * Actualiza un producto
     */
    public function update($id, $nombre, $descripcion = '', $precio = 0, $precioMayor = 0, $stock = 0, $stockMinimo = 0, $stockMaximo = 0, $unidadMedida = '', $marca = '', $subcategoria = '', $tipoVariante = '', $lote = '', $fechaVenc = null, $categoriaId = null, $visibleTienda = 0, $imagen = null, $codigo = null) {
        if ($id <= 0 || $precio <= 0) {
            return ['error' => 'Datos inválidos para actualizar'];
        }

        $tipo = !empty($tipoVariante) ? 'combo' : 'unitario';
        if ($codigo === null) {
            $actual = $this->getById($id);
            $codigo = $actual['codigo'] ?? null;
        }

        if ($imagen === null) {
            $sql = "UPDATE productos 
                    SET nombre = ?, tipo = ?, descripcion = ?, precio = ?, precio_mayorista = ?, stock = ?, stock_minimo = ?, stock_maximo = ?, unidad_medida = ?, marca = ?, subcategoria = ?, tipo_variante = ?, lote = ?, fecha_vencimiento = ?, categoria_id = ?, visible_tienda = ?, codigo = ?, updated_at = NOW() 
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) return ['error' => 'Error preparando consulta'];
            $stmt->bind_param(
                "sssddiiissssssiii",
                $nombre,
                $tipo,
                $descripcion,
                $precio,
                $precioMayor,
                $stock,
                $stockMinimo,
                $stockMaximo,
                $unidadMedida,
                $marca,
                $subcategoria,
                $tipoVariante,
                $lote,
                $fechaVenc,
                $categoriaId,
                $visibleTienda,
                $codigo,
                $id
            );
        } else {
            $sql = "UPDATE productos 
                    SET nombre = ?, tipo = ?, descripcion = ?, precio = ?, precio_mayorista = ?, stock = ?, stock_minimo = ?, stock_maximo = ?, unidad_medida = ?, marca = ?, subcategoria = ?, tipo_variante = ?, lote = ?, fecha_vencimiento = ?, categoria_id = ?, visible_tienda = ?, imagen = ?, codigo = ?, updated_at = NOW() 
                    WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            if (!$stmt) return ['error' => 'Error preparando consulta'];
            $stmt->bind_param(
                "sssddiiissssssiiisi",
                $nombre,
                $tipo,
                $descripcion,
                $precio,
                $precioMayor,
                $stock,
                $stockMinimo,
                $stockMaximo,
                $unidadMedida,
                $marca,
                $subcategoria,
                $tipoVariante,
                $lote,
                $fechaVenc,
                $categoriaId,
                $visibleTienda,
                $imagen,
                $codigo,
                $id
            );
        }
        
        if ($stmt->execute()) {
            return ['success' => true];
        }

        return ['error' => 'Error al actualizar producto'];
    }

    /**
     * Alterna el estado activo/inactivo
     */
    public function toggleActivo($id) {
        $sql = "UPDATE productos 
                SET activo = NOT activo, updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }

    /**
     * Elimina un producto (soft delete)
     */
    public function delete($id) {
        $sql = "UPDATE productos 
                SET activo = 0, updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }

    /**
     * Actualiza la foto de un producto
     */
    public function updateFoto($id, $fotoUrl) {
        $sql = "UPDATE productos 
                SET foto = ?, updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("si", $fotoUrl, $id);
        
        return $stmt->execute();
    }

    /**
     * Cuenta productos activos
     */
    public function countAll() {
        $result = $this->db->query("SELECT COUNT(*) as total FROM productos WHERE activo = 1");
        return (int)$result->fetch_assoc()['total'];
    }

    // Alias usado por vistas
    public function getById($id) { return $this->findById($id); }

    public function getByCodigo($codigo) {
        $c = trim(strtoupper($codigo));
        $sql = "SELECT p.id, p.codigo, p.nombre, p.precio, p.stock, p.imagen AS imagen, c.nombre AS categoria_nombre
                FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id
                WHERE UPPER(p.codigo) = ? LIMIT 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) return null;
        $stmt->bind_param("s", $c);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function generarCodigo() {
        $fecha = date('Ymd');
        $r = $this->db->query("SELECT COUNT(*) as total FROM productos WHERE DATE(created_at)=CURDATE()");
        $count = ($r ? (int)$r->fetch_assoc()['total'] : 0) + 1;
        return 'CP-' . $fecha . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    public function updatePrecio($id, $precio) {
        $sql = "UPDATE productos SET precio = ?, updated_at = NOW() WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("di", $precio, $id);
        return $stmt->execute();
    }

    public function countLowStock($umbral = 5) {
        $sql = "SELECT COUNT(*) as total FROM productos WHERE stock <= ? AND activo = 1";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param('i', $umbral);
        if (!$stmt->execute()) {
            return 0;
        }
        $res = $stmt->get_result();
        return $res ? (int)$res->fetch_assoc()['total'] : 0;
    }

    public function countExpired() {
        $sql = "SELECT COUNT(*) as total FROM productos WHERE fecha_vencimiento IS NOT NULL AND DATE(fecha_vencimiento) < CURDATE()";
        $res = $this->db->query($sql);
        return $res ? (int)$res->fetch_assoc()['total'] : 0;
    }

    public function countNearExpiry($dias = 14) {
        $sql = "SELECT COUNT(*) as total FROM productos WHERE fecha_vencimiento IS NOT NULL AND DATE(fecha_vencimiento) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param('i', $dias);
        if (!$stmt->execute()) {
            return 0;
        }
        $res = $stmt->get_result();
        return $res ? (int)$res->fetch_assoc()['total'] : 0;
    }

    public function getNearExpiry($dias = 14, $limit = 5) {
        $sql = "SELECT id, nombre, fecha_vencimiento, precio, stock FROM productos WHERE fecha_vencimiento IS NOT NULL AND DATE(fecha_vencimiento) BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY) ORDER BY fecha_vencimiento ASC LIMIT ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('ii', $dias, $limit);
        if (!$stmt->execute()) {
            return [];
        }
        $out = [];
        $res = $stmt->get_result();
        if ($res) {
            while ($r = $res->fetch_assoc()) $out[] = $r;
        }
        return $out;
    }

    public function getExpired($limit = 5) {
        $sql = "SELECT id, nombre, fecha_vencimiento, precio, stock FROM productos WHERE fecha_vencimiento IS NOT NULL AND DATE(fecha_vencimiento) < CURDATE() ORDER BY fecha_vencimiento DESC LIMIT ?";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->bind_param('i', $limit);
        if (!$stmt->execute()) {
            return [];
        }
        $out = [];
        $res = $stmt->get_result();
        if ($res) {
            while ($r = $res->fetch_assoc()) $out[] = $r;
        }
        return $out;
    }
}
