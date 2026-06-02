<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * Usuario Model - Gestión de usuarios
 * ═══════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/Database.php';

class Usuario {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Obtiene todos los usuarios activos
     */
    public function getAll() {
        $sql = "SELECT id, nombre, email, rol, activo, created_at 
                FROM usuarios 
                WHERE activo = 1
                ORDER BY rol ASC, nombre ASC";
        
        $result = $this->db->query($sql);
        $usuarios = [];
        
        while ($row = $result->fetch_assoc()) {
            $usuarios[] = $row;
        }
        
        return $usuarios;
    }

    /**
     * Obtiene un usuario por ID
     */
    public function findById($id) {
        $sql = "SELECT id, nombre, email, rol, activo, created_at, updated_at 
                FROM usuarios 
                WHERE id = ? AND activo = 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Obtiene un usuario por email
     */
    public function findByEmail($email) {
        $sql = "SELECT id, nombre, email, password, rol, activo, created_at 
                FROM usuarios 
                WHERE email = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Verifica si un email ya existe
     */
    public function emailExiste($email, $excluirId = 0) {
        $sql = "SELECT id FROM usuarios WHERE email = ? AND id != ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("si", $email, $excluirId);
        $stmt->execute();
        
        return $stmt->get_result()->num_rows > 0;
    }

    /**
     * Crea un nuevo usuario
     */
    public function create($nombre, $email, $password, $rol = 'vendedor') {
        // Validar que el email no exista
        if ($this->emailExiste($email)) {
            return ['error' => 'El correo ya está registrado'];
        }

        // Validar rol
        if (!in_array($rol, ['admin', 'vendedor'])) {
            return ['error' => 'Rol inválido'];
        }

        // Hash de contraseña
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

        // Insertar usuario
        $sql = "INSERT INTO usuarios (nombre, email, password, rol, activo) 
                VALUES (?, ?, ?, ?, 1)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ssss", $nombre, $email, $passwordHash, $rol);
        
        if ($stmt->execute()) {
            return ['success' => true, 'id' => $this->db->lastInsertId()];
        }

        return ['error' => 'Error al crear usuario'];
    }

    /**
     * Actualiza un usuario
     */
    public function update($id, $nombre, $email, $rol, $activo = 1) {
        // Validar que el email no esté en uso por otro usuario
        if ($this->emailExiste($email, $id)) {
            return ['error' => 'El correo ya está en uso'];
        }

        // Validar rol
        if (!in_array($rol, ['admin', 'vendedor'])) {
            return ['error' => 'Rol inválido'];
        }

        $sql = "UPDATE usuarios 
                SET nombre = ?, email = ?, rol = ?, activo = ?, updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("sssii", $nombre, $email, $rol, $activo, $id);
        
        if ($stmt->execute()) {
            return ['success' => true];
        }

        return ['error' => 'Error al actualizar usuario'];
    }

    /**
     * Cambia la contraseña de un usuario
     */
    public function cambiarPassword($id, $password) {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
        
        $sql = "UPDATE usuarios 
                SET password = ?, updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("si", $passwordHash, $id);
        
        return $stmt->execute();
    }

    /**
     * Verifica si una contraseña es correcta para un usuario
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Alterna el estado activo/inactivo de un usuario
     */
    public function toggleActivo($id) {
        $sql = "UPDATE usuarios 
                SET activo = NOT activo, updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }

    /**
     * Desactiva (soft delete) un usuario
     */
    public function delete($id) {
        $sql = "UPDATE usuarios 
                SET activo = 0, updated_at = NOW()
                WHERE id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }

    /**
     * Cuenta usuarios activos
     */
    public function countAll() {
        $result = $this->db->query("SELECT COUNT(*) as total FROM usuarios WHERE activo = 1");
        return (int)$result->fetch_assoc()['total'];
    }

    /**
     * Obtiene ventas de un usuario (vendedor)
     */
    public function getVentasPorUsuario($usuarioId, $limit = 50) {
        $sql = "SELECT v.*, c.nombre as cliente_nombre
                FROM ventas v
                LEFT JOIN clientes c ON v.cliente_id = c.id
                WHERE v.usuario_id = ? AND v.estado = 'completada'
                ORDER BY v.fecha DESC
                LIMIT ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ii", $usuarioId, $limit);
        $stmt->execute();
        
        $result = $stmt->get_result();
        $ventas = [];
        
        while ($row = $result->fetch_assoc()) {
            $ventas[] = $row;
        }
        
        return $ventas;
    }

    /**
     * Obtiene resumen de ventas de un usuario
     */
    public function getResumenVentas($usuarioId) {
        $sql = "SELECT 
                    COUNT(DISTINCT v.id) as total_ventas,
                    COALESCE(SUM(v.total), 0) as total_monto
                FROM ventas v
                WHERE v.usuario_id = ? AND v.estado = 'completada'";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $usuarioId);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_assoc();
    }
}
?>
