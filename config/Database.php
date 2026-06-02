<?php
$localDbConfig = __DIR__ . '/local.php';
if (file_exists($localDbConfig)) {
    require_once $localDbConfig;
}

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') ?: '');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'dulceencanto');
}
if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}
if (!defined('DB_PORT')) {
    define('DB_PORT', 3306);
}

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        $this->connection = @new mysqli(DB_HOST, DB_USER, DB_PASS, null, DB_PORT);
        if ($this->connection->connect_error) {
            error_log('DB Connection Error: ' . $this->connection->connect_error);
            die('<div style="font-family:sans-serif;padding:30px;color:#c0392b">
                <h2>Error de conexión a BD</h2>
                <p>No se puede conectar al servidor MySQL.</p>
                <p style="font-size:0.9em;color:#666">Verifica que XAMPP (MySQL) esté en ejecución.</p>
            </div>');
        }
        
        // Intentar crear la BD si no existe
        @$this->connection->query("CREATE DATABASE IF NOT EXISTS " . DB_NAME);
        
        // Conectar a la BD específica
        if (!@$this->connection->select_db(DB_NAME)) {
            error_log('DB Selection Error: ' . $this->connection->error);
        }
        
        $this->connection->set_charset(DB_CHARSET);
    }

    public static function getInstance() {
        if (self::$instance === null) self::$instance = new Database();
        return self::$instance;
    }

    public function getConnection() { return $this->connection; }
    public function query($sql)     { return $this->connection->query($sql); }
    public function prepare($sql)   { return $this->connection->prepare($sql); }
    public function escape($v)      { return $this->connection->real_escape_string($v); }
    public function lastInsertId()  { return $this->connection->insert_id; }
    public function affectedRows()  { return $this->connection->affected_rows; }

    public function ensureTableCollation(string $tableName): void {
        $sql = "SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = '" . $this->connection->real_escape_string(DB_NAME) . "' AND TABLE_NAME = '" . $this->connection->real_escape_string($tableName) . "'";
        $result = $this->connection->query($sql);
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (!in_array($row['TABLE_COLLATION'], ['utf8mb4_unicode_ci', 'utf8mb4_general_ci'], true)) {
                $this->connection->query("ALTER TABLE `{$tableName}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
        }
    }
}
?>
