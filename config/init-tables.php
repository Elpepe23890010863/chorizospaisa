<?php
/**
 * config/init-tables.php
 * Crea las tablas básicas de la BD si no existen.
 * Se ejecuta una sola vez al cargar la aplicación.
 */
require_once __DIR__ . '/database.php';

class TablesInitializer {
    private static $initialized = false;
    
    public static function init(): void {
        if (self::$initialized) return;
        self::$initialized = true;
        
        $db = Database::getInstance();
        
        try {
            // Verificar tabla usuarios
            $r = @$db->query("SHOW TABLES LIKE 'usuarios'");
            if (!$r || $r->num_rows === 0) {
                self::createBasicTables($db);
            }
        } catch (Exception $e) {
            error_log("TablesInitializer::init() error: " . $e->getMessage());
        }
    }
    
    private static function createBasicTables(Database $db): void {
        $tables = [
            "CREATE TABLE IF NOT EXISTS usuarios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                email VARCHAR(100) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                rol ENUM('administrador','gestor_inventario','vendedor') DEFAULT 'vendedor',
                activo TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS categorias (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) UNIQUE NOT NULL,
                descripcion TEXT,
                activa TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS productos (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(200) NOT NULL,
                descripcion TEXT,
                precio DECIMAL(10,2) NOT NULL,
                categoria_id INT,
                stock INT DEFAULT 0,
                imagen VARCHAR(255),
                activo TINYINT(1) DEFAULT 1,
                visible_tienda TINYINT(1) DEFAULT 0,
                fecha_vencimiento DATE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL,
                INDEX (categoria_id),
                INDEX (activo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS producto_tallas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                producto_id INT NOT NULL,
                talla VARCHAR(50) NOT NULL,
                stock INT DEFAULT 0,
                FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
                UNIQUE KEY uk_prod_talla (producto_id, talla),
                INDEX (producto_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS clientes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(150) NOT NULL,
                nit VARCHAR(50) UNIQUE,
                telefono VARCHAR(20),
                email VARCHAR(150) UNIQUE,
                direccion TEXT,
                sexo ENUM('M','F','O') DEFAULT 'O',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS ventas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                numero_factura VARCHAR(50),
                usuario_id INT,
                cliente_id INT,
                total DECIMAL(10,2) DEFAULT 0,
                descuento DECIMAL(10,2) DEFAULT 0,
                estado ENUM('pendiente','completada','cancelada') DEFAULT 'completada',
                tipo_venta VARCHAR(50),
                sexo ENUM('M','F','O') DEFAULT 'O',
                fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
                FOREIGN KEY (cliente_id) REFERENCES clientes(id),
                INDEX (numero_factura),
                INDEX (fecha)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS detalle_venta (
                id INT AUTO_INCREMENT PRIMARY KEY,
                venta_id INT NOT NULL,
                producto_id INT NOT NULL,
                cantidad INT NOT NULL,
                precio_unitario DECIMAL(10,2) NOT NULL,
                talla VARCHAR(20),
                FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
                FOREIGN KEY (producto_id) REFERENCES productos(id),
                INDEX (venta_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS configuracion (
                id INT AUTO_INCREMENT PRIMARY KEY,
                clave VARCHAR(100) UNIQUE NOT NULL,
                valor LONGTEXT,
                descripcion VARCHAR(255),
                tipo ENUM('string','number','boolean') DEFAULT 'string',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX (clave)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        ];
        
        foreach ($tables as $sql) {
            try {
                @$db->query($sql);
            } catch (Exception $e) {
                error_log("Error creating table: " . $e->getMessage());
            }
        }
        
        // Crear usuario admin si no existe
        self::ensureAdminUser($db);
        
        // Inicializar configuración por defecto
        self::initDefaultConfiguration($db);
    }
    
    private static function initDefaultConfiguration(Database $db): void {
        try {
            $r = @$db->query("SELECT COUNT(*) as c FROM configuracion WHERE clave='whatsapp_number'");
            if ($r && ($row = $r->fetch_assoc()) && $row['c'] == 0) {
                // Obtener el número de STORE_WHATSAPP_NUMBER si está definido
                $number = defined('STORE_WHATSAPP_NUMBER') ? STORE_WHATSAPP_NUMBER : '573125420576';
                
                $configs = [
                    ['whatsapp_number', $number, 'Número de WhatsApp de la tienda', 'string'],
                    ['admin_email', defined('ADMIN_EMAIL') ? ADMIN_EMAIL : 'admin@tienda.com', 'Email del administrador', 'string'],
                    ['nombre_tienda', 'Chorizo Paisa', 'Nombre de la tienda', 'string'],
                ];
                
                $stmt = @$db->prepare("INSERT INTO configuracion (clave, valor, descripcion, tipo) VALUES (?, ?, ?, ?)");
                if ($stmt) {
                    foreach ($configs as [$clave, $valor, $desc, $tipo]) {
                        $stmt->bind_param('ssss', $clave, $valor, $desc, $tipo);
                        @$stmt->execute();
                    }
                }
            }
        } catch (Exception $e) {
            error_log("initDefaultConfiguration() error: " . $e->getMessage());
        }
    }
    
    private static function ensureAdminUser(Database $db): void {
        try {
            $r = @$db->query("SELECT COUNT(*) as c FROM usuarios WHERE rol='administrador'");
            if ($r && ($row = $r->fetch_assoc()) && $row['c'] == 0) {
                $hashedPwd = password_hash('password', PASSWORD_DEFAULT);
                $stmt = @$db->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'administrador')");
                if ($stmt) {
                    $name = 'Administrador';
                    $email = 'admin@chorizopaisa.local';
                    $stmt->bind_param('sss', $name, $email, $hashedPwd);
                    @$stmt->execute();
                    error_log("Default admin user created: admin@chorizopaisa.local");
                }
            }
        } catch (Exception $e) {
            error_log("ensureAdminUser() error: " . $e->getMessage());
        }
    }
}

// Auto-init
TablesInitializer::init();
