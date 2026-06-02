<?php
/**
 * config/config-helper.php
 * Helper para leer y guardar configuración de la tienda desde la BD
 */

class StoreConfig {
    private static $cache = [];
    
    /**
     * Obtener un valor de configuración
     * @param string $clave La clave de configuración
     * @param mixed $default Valor por defecto si no existe
     * @return mixed El valor de configuración
     */
    public static function get($clave, $default = null) {
        // Si está en caché, retornar
        if (isset(self::$cache[$clave])) {
            return self::$cache[$clave];
        }
        
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare("SELECT valor FROM configuracion WHERE clave = ? LIMIT 1");
            if (!$stmt) return $default;
            
            $stmt->bind_param('s', $clave);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $valor = $row['valor'];
                self::$cache[$clave] = $valor;
                return $valor;
            }
        } catch (Exception $e) {
            error_log("StoreConfig::get($clave) error: " . $e->getMessage());
        }
        
        return $default;
    }
    
    /**
     * Guardar un valor de configuración
     * @param string $clave La clave de configuración
     * @param mixed $valor El valor a guardar
     * @param string $descripcion Descripción (opcional)
     * @param string $tipo El tipo: 'string', 'number', 'boolean'
     * @return bool Éxito
     */
    public static function set($clave, $valor, $descripcion = '', $tipo = 'string') {
        try {
            $db = Database::getInstance();
            
            // Convertir el valor según su tipo
            $valor_guardado = (string)$valor;
            
            // Verificar si existe
            $stmt = $db->prepare("SELECT id FROM configuracion WHERE clave = ? LIMIT 1");
            if (!$stmt) return false;
            
            $stmt->bind_param('s', $clave);
            $stmt->execute();
            $result = $stmt->get_result();
            $existe = $result->num_rows > 0;
            
            if ($existe) {
                // Actualizar
                $stmt = $db->prepare("UPDATE configuracion SET valor = ?, descripcion = ?, tipo = ? WHERE clave = ?");
                if (!$stmt) return false;
                $stmt->bind_param('ssss', $valor_guardado, $descripcion, $tipo, $clave);
            } else {
                // Insertar
                $stmt = $db->prepare("INSERT INTO configuracion (clave, valor, descripcion, tipo) VALUES (?, ?, ?, ?)");
                if (!$stmt) return false;
                $stmt->bind_param('ssss', $clave, $valor_guardado, $descripcion, $tipo);
            }
            
            $success = $stmt->execute();
            
            // Limpiar caché
            unset(self::$cache[$clave]);
            
            return $success;
        } catch (Exception $e) {
            error_log("StoreConfig::set($clave) error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener todas las configuraciones
     * @return array Array de configuraciones
     */
    public static function getAll() {
        try {
            $db = Database::getInstance();
            $result = $db->query("SELECT clave, valor, descripcion, tipo FROM configuracion ORDER BY clave");
            
            $configs = [];
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $configs[$row['clave']] = [
                        'valor' => $row['valor'],
                        'descripcion' => $row['descripcion'],
                        'tipo' => $row['tipo']
                    ];
                }
            }
            return $configs;
        } catch (Exception $e) {
            error_log("StoreConfig::getAll() error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener el número de WhatsApp de la tienda
     * @return string El número de WhatsApp
     */
    public static function getWhatsAppNumber() {
        return self::get('whatsapp_number', '573125420576');
    }
    
    /**
     * Limpiar el caché
     */
    public static function clearCache() {
        self::$cache = [];
    }
}
?>
