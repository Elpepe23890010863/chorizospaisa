<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * CHORIZO PAISA - CONFIGURACIÓN PRINCIPAL
 * ═══════════════════════════════════════════════════════════════════
 */

// ─────────────────────────────────────────────────────────────────
// BASE URL - Detecta automáticamente la ruta del proyecto en XAMPP
// ─────────────────────────────────────────────────────────────────
$defaultBase = 'http://localhost/chorizopaisa';
if (!empty($_SERVER['HTTP_HOST']) && !empty($_SERVER['DOCUMENT_ROOT'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $documentRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    $projectDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $basePath = '';
    if ($documentRoot && $projectDir && strpos($projectDir, $documentRoot) === 0) {
        $basePath = substr($projectDir, strlen($documentRoot));
    }
    $basePath = '/' . trim(str_replace('\\', '/', $basePath), '/');
    if ($basePath === '/') { $basePath = ''; }
    define('BASE_URL', rtrim($scheme . '://' . $host . $basePath, '/'));
} else {
    define('BASE_URL', $defaultBase);
}

// ─────────────────────────────────────────────────────────────────
// INFORMACIÓN DE LA APLICACIÓN
// ─────────────────────────────────────────────────────────────────
define('APP_NAME', 'Chorizo Paisa');
define('APP_DESCRIPTION', 'Sistema de gestión de ventas - Chorizo Paisa');
define('APP_VERSION', '1.0.0');

// ─────────────────────────────────────────────────────────────────
// COLORES DE LA TIENDA (Cálidos)
// ─────────────────────────────────────────────────────────────────
define('COLOR_PRIMARY', '#E87722');      // Naranja cálido
define('COLOR_SECONDARY', '#F5C518');    // Amarillo cálido
define('COLOR_ACCENT', '#5C3317');       // Café oscuro

// ─────────────────────────────────────────────────────────────────
// BASE DE DATOS - XAMPP LOCAL (MySQL)
// ─────────────────────────────────────────────────────────────────
// Las credenciales se pueden sobrescribir en config/local.php
if (file_exists(__DIR__ . '/local.php')) {
    require_once __DIR__ . '/local.php';
}

if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', 3306);
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'chorizo_paisa');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// ─────────────────────────────────────────────────────────────────
// CONFIGURACIÓN DE SESIÓN
// ─────────────────────────────────────────────────────────────────
define('SESSION_TIMEOUT', 3600); // 1 hora en segundos
define('SESSION_NAME', 'CHORIZOPAISA_SESSION');

// ─────────────────────────────────────────────────────────────────
// CONFIGURACIÓN DE ARCHIVOS
// ─────────────────────────────────────────────────────────────────
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');
define('UPLOAD_MAX_SIZE', 5242880); // 5MB en bytes
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

// ─────────────────────────────────────────────────────────────────
// ZONA HORARIA
// ─────────────────────────────────────────────────────────────────
date_default_timezone_set('America/Bogota');

// ─────────────────────────────────────────────────────────────────
// CARGAR ARCHIVOS NECESARIOS
// ─────────────────────────────────────────────────────────────────
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/session.php';

// ─────────────────────────────────────────────────────────────────
// CREAR DIRECTORIO DE UPLOADS SI NO EXISTE
// ─────────────────────────────────────────────────────────────────
if (!is_dir(UPLOAD_DIR)) {
    @mkdir(UPLOAD_DIR, 0755, true);
}
require_once __DIR__ . '/session.php';
?>