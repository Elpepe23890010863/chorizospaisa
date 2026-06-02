<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * FUNCIONES AUXILIARES - CHORIZO PAISA
 * ═══════════════════════════════════════════════════════════════════
 */

// ─────────────────────────────────────────────────────────────────
// FUNCIONES DE ESCAPADO Y SANEAMIENTO
// ─────────────────────────────────────────────────────────────────

/**
 * Escapa caracteres HTML especiales
 */
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Saneamiento básico de texto (trimming y elimina etiquetas)
 */
function sanitize($value) {
    return trim(strip_tags((string)$value));
}

/**
 * Valida y saneamiento de email
 */
function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}

/**
 * Valida y saneamiento de número teléfono
 */
function sanitizePhone($phone) {
    return preg_replace('/[^0-9+\-\s]/', '', trim($phone));
}

// ─────────────────────────────────────────────────────────────────
// FUNCIONES DE FORMATO
// ─────────────────────────────────────────────────────────────────

/**
 * Formatea cantidad en moneda colombiana (COP)
 */
function formatMoney($amount) {
    return '$' . number_format((float)$amount, 0, ',', '.');
}

/**
 * Formatea fecha en formato legible (formato español)
 */
function formatDate($date) {
    if (empty($date)) return '';
    $timestamp = strtotime($date);
    return strftime('%d de %B de %Y', $timestamp);
}

/**
 * Formatea fecha y hora en formato legible
 */
function formatDateTime($datetime) {
    if (empty($datetime)) return '';
    $timestamp = strtotime($datetime);
    return strftime('%d de %B de %Y a las %H:%M', $timestamp);
}

/**
 * Formatea solo la hora (HH:MM)
 */
function formatTime($time) {
    if (empty($time)) return '';
    return date('H:i', strtotime($time));
}

// ─────────────────────────────────────────────────────────────────
// FUNCIONES DE REDIRECCIÓN Y NAVEGACIÓN
// ─────────────────────────────────────────────────────────────────

/**
 * Redirige a una ruta específica
 */
function redirect($path) {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/**
 * Redirige al login
 */
function redirectLogin() {
    redirect('index.php');
}

/**
 * Redirige al dashboard
 */
function redirectDashboard() {
    redirect('views/dashboard.php');
}

/**
 * Redirige a la tienda online
 */
function redirectTienda() {
    redirect('tienda/');
}

// ─────────────────────────────────────────────────────────────────
// FUNCIONES DE MENSAJES FLASH
// ─────────────────────────────────────────────────────────────────

/**
 * Establece un mensaje flash en sesión
 */
function flashSet($type, $message) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Obtiene y borra un mensaje flash
 */
function flashGet() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Renderiza un mensaje flash en HTML
 */
function flashRender() {
    $flash = flashGet();
    if (!$flash) return '';
    
    $type = in_array($flash['type'], ['success', 'error', 'warning', 'info']) ? $flash['type'] : 'info';
    $message = e($flash['message']);
    
    $icons = [
        'success' => '✓',
        'error' => '✕',
        'warning' => '⚠',
        'info' => 'ℹ'
    ];
    
    return sprintf(
        '<div class="alert alert-%s">%s %s</div>',
        $type,
        $icons[$type] ?? '',
        $message
    );
}

// ─────────────────────────────────────────────────────────────────
// FUNCIONES DE VALIDACIÓN
// ─────────────────────────────────────────────────────────────────

/**
 * Valida si un valor es un número entero positivo
 */
function isPositiveInt($value) {
    return filter_var($value, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1]
    ]) !== false;
}

/**
 * Valida si un email es válido
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Valida si una URL es válida
 */
function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// ─────────────────────────────────────────────────────────────────
// FUNCIONES DE UTILIDAD GENERAL
// ─────────────────────────────────────────────────────────────────

/**
 * Genera un número de referencia/pedido único
 */
function generateOrderNumber() {
    return 'ORD-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Genera un número de factura único
 */
function generateInvoiceNumber() {
    return 'FAC-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Obtiene el nombre del mes en español
 */
function getMonthName($month) {
    $months = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
    ];
    return $months[(int)$month - 1] ?? '';
}

/**
 * Obtiene un array de años para selects
 */
function getYearsArray($startYear = null, $endYear = null) {
    $startYear = $startYear ?? (date('Y') - 5);
    $endYear = $endYear ?? (date('Y') + 5);
    
    $years = [];
    for ($i = $endYear; $i >= $startYear; $i--) {
        $years[$i] = $i;
    }
    return $years;
}

function csrfToken() {
    sessionStart();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfValidate() {
    sessionStart();
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Token CSRF inválido.');
    }
}

function formatPrecio($valor) {
    return '$' . number_format($valor, 0, ',', '.');
}

function formatFecha($fecha) {
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    return $dt ? $dt->format('d/m/Y') : $fecha;
}

function generarNumeroPedido($id) {
    return 'CP-' . date('Ymd') . '-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}

function generarNumeroFactura($id) {
    return 'FAC-' . date('Ymd') . '-' . str_pad($id, 4, '0', STR_PAD_LEFT);
}

function subirFotoProducto(array $file) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Error al subir archivo.');
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        throw new RuntimeException('Imagen demasiado grande.');
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mimeType, UPLOAD_ALLOWED_TYPES, true)) {
        throw new RuntimeException('Formato de imagen no permitido.');
    }
    $ext = match ($mimeType) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'jpg',
    };
    $filename = 'prod_' . uniqid() . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_PATH . $filename)) {
        throw new RuntimeException('No se pudo guardar la imagen.');
    }
    return $filename;
}

function eliminarFotoProducto($filename) {
    if (!$filename) {
        return;
    }
    $path = UPLOAD_PATH . $filename;
    if (file_exists($path)) {
        unlink($path);
    }
}
