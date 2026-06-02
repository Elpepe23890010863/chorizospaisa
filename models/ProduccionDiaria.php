<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * ProduccionDiaria Model - Gestión de producción diaria
 * ═══════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/Database.php';

class ProduccionDiaria {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Obtiene la producción de hoy
     */
    public function getHoy() {
        $sql = "SELECT pd.*, p.nombre as producto_nombre
                FROM produccion_diaria pd
                JOIN productos p ON pd.producto_id = p.id
                WHERE pd.fecha = CURDATE()
                ORDER BY p.nombre ASC";
        
        $result = $this->db->query($sql);
        $produccion = [];
        
        while ($row = $result->fetch_assoc()) {
            $produccion[] = $row;
        }
        
        return $produccion;
    }

    /**
     * Obtiene la producción de una fecha específica
     */
    public function getByFecha($fecha) {
        $sql = "SELECT pd.*, p.nombre as producto_nombre
                FROM produccion_diaria pd
                JOIN productos p ON pd.producto_id = p.id
                WHERE pd.fecha = ?
                ORDER BY p.nombre ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $fecha);
        $stmt->execute();
        
        $produccion = [];
        while ($row = $stmt->get_result()->fetch_assoc()) {
            $produccion[] = $row;
        }
        
        return $produccion;
    }

    /**
     * Obtiene un registro de producción por ID
     */
    public function findById($id) {
        $sql = "SELECT pd.*, p.nombre as producto_nombre
                FROM produccion_diaria pd
                JOIN productos p ON pd.producto_id = p.id
                WHERE pd.id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Crea o actualiza la producción de un producto para hoy
     */
    public function createOUpdate($productoId, $unidadesProducidas, $usuarioId = null) {
        // Verificar si ya existe un registro para hoy
        $sql = "SELECT id FROM produccion_diaria 
                WHERE producto_id = ? AND fecha = CURDATE()";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $productoId);
        $stmt->execute();
        
        $existe = $stmt->get_result()->fetch_assoc();
        
        if ($existe) {
            // Actualizar
            $sqlUpdate = "UPDATE produccion_diaria 
                         SET unidades_producidas = ?,
                             unidades_disponibles = ?,
                             updated_at = NOW()
                         WHERE id = ?";
            
            $stmtUpdate = $this->db->prepare($sqlUpdate);
            $stmtUpdate->bind_param("iii", $unidadesProducidas, $unidadesProducidas, $existe['id']);
            
            if ($stmtUpdate->execute()) {
                return ['success' => true, 'id' => $existe['id']];
            }
        } else {
            // Crear
            $sqlInsert = "INSERT INTO produccion_diaria 
                         (producto_id, fecha, unidades_producidas, unidades_disponibles, creada_por)
                         VALUES (?, CURDATE(), ?, ?, ?)";
            
            $stmtInsert = $this->db->prepare($sqlInsert);
            $stmtInsert->bind_param("iiii", $productoId, $unidadesProducidas, $unidadesProducidas, $usuarioId);
            
            if ($stmtInsert->execute()) {
                return ['success' => true, 'id' => $this->db->lastInsertId()];
            }
        }

        return ['error' => 'Error al guardar producción'];
    }

    /**
     * Obtiene el stock disponible hoy para un producto
     */
    public function getStockDisponibleHoy($productoId) {
        $sql = "SELECT unidades_disponibles FROM produccion_diaria 
                WHERE producto_id = ? AND fecha = CURDATE()";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $productoId);
        $stmt->execute();
        
        $result = $stmt->get_result()->fetch_assoc();
        return $result ? (int)$result['unidades_disponibles'] : 0;
    }

    /**
     * Alertas: productos con bajo stock
     */
    public function getAlertasBajoStock($umbral = 10) {
        $sql = "SELECT pd.*, p.nombre as producto_nombre
                FROM produccion_diaria pd
                JOIN productos p ON pd.producto_id = p.id
                WHERE pd.fecha = CURDATE()
                  AND pd.unidades_disponibles < ?
                ORDER BY pd.unidades_disponibles ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $umbral);
        $stmt->execute();
        
        $alertas = [];
        while ($row = $stmt->get_result()->fetch_assoc()) {
            $alertas[] = $row;
        }
        
        return $alertas;
    }

    /**
     * Decrementa el stock disponible
     */
    public function decrementarStock($productoId, $cantidad) {
        $sql = "UPDATE produccion_diaria 
                SET unidades_disponibles = unidades_disponibles - ?
                WHERE producto_id = ? AND fecha = CURDATE()
                  AND unidades_disponibles >= ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iii", $cantidad, $productoId, $cantidad);
        
        return $stmt->execute() && $this->db->affectedRows() > 0;
    }

    /**
     * Historial de producción (últimos 30 días)
     */
    public function getHistorial($productoId = null, $dias = 30) {
        $sql = "SELECT pd.*, p.nombre as producto_nombre, u.nombre as usuario_nombre
                FROM produccion_diaria pd
                JOIN productos p ON pd.producto_id = p.id
                LEFT JOIN usuarios u ON pd.creada_por = u.id
                WHERE pd.fecha >= DATE_SUB(CURDATE(), INTERVAL ? DAY)";
        
        if ($productoId) {
            $sql .= " AND pd.producto_id = ?";
        }
        
        $sql .= " ORDER BY pd.fecha DESC, p.nombre ASC";
        
        $stmt = $this->db->prepare($sql);
        if ($productoId) {
            $stmt->bind_param("ii", $dias, $productoId);
        } else {
            $stmt->bind_param("i", $dias);
        }
        
        $stmt->execute();
        
        $historial = [];
        while ($row = $stmt->get_result()->fetch_assoc()) {
            $historial[] = $row;
        }
        
        return $historial;
    }
}
