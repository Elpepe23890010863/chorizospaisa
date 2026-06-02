<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * GESTIÓN DE SESIONES - CHORIZO PAISA
 * ═══════════════════════════════════════════════════════════════════
 */

// Iniciar sesión si no está activa
if (session_status() === PHP_SESSION_NONE) {
    // Configuración segura de sesión
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    
    session_name(SESSION_NAME ?? 'CHORIZOPAISA_SESSION');
    session_set_cookie_params([
        'lifetime' => SESSION_TIMEOUT ?? 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    
    session_start();
}

// ─────────────────────────────────────────────────────────────────
// FUNCIONES DE VALIDACIÓN DE SESIÓN
// ─────────────────────────────────────────────────────────────────

/**
 * Verifica si hay un usuario logueado
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Obtiene el rol del usuario actual
 */
function getRol() {
    return $_SESSION['user_rol'] ?? '';
}

/**
 * Verifica si el usuario es administrador
 */
function isAdmin() {
    return getRol() === 'admin';
}

/**
 * Verifica si el usuario es vendedor
 */
function isVendedor() {
    return getRol() === 'vendedor';
}

/**
 * Verifica si el usuario es gestor de inventario
 */
function isGestor() {
    return getRol() === 'gestor_inventario';
}

/**
 * Verifica si el usuario puede gestionar inventario
 */
function puedeGestionarInventario() {
    return isAdmin() || isGestor();
}

/**
 * Obtiene los datos del usuario actual
 */
function getCurrentUser() {
    return [
        'id'     => $_SESSION['user_id']    ?? null,
        'nombre' => $_SESSION['user_nombre'] ?? '',
        'email'  => $_SESSION['user_email']  ?? '',
        'rol'    => $_SESSION['user_rol']    ?? '',
    ];
}

// ─────────────────────────────────────────────────────────────────
// FUNCIONES DE PROTECCIÓN DE RUTAS
// ─────────────────────────────────────────────────────────────────

/**
 * Requiere estar logueado para acceder
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }
}

/**
 * Requiere ser administrador para acceder
 */
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/views/dashboard.php');
        exit();
    }
}

/**
 * Requiere ser vendedor o admin
 */
function requireVendedor() {
    requireLogin();
    if (!isVendedor() && !isAdmin()) {
        header('Location: ' . BASE_URL . '/views/dashboard.php');
        exit();
    }
}

/**
 * Requiere ser gestor de inventario o admin
 */
function requireGestorOAdmin() {
    requireLogin();
    if (!isGestor() && !isAdmin()) {
        header('Location: ' . BASE_URL . '/views/dashboard.php');
        exit();
    }
}