<?php
/**
 * ═══════════════════════════════════════════════════════════════════
 * AuthController - Gestión de autenticación
 * ═══════════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/Usuario.php';

class AuthController {
    private $usuarioModel;
    
    public function __construct() {
        $this->usuarioModel = new Usuario();
    }

    /**
     * Realiza el login de un usuario
     */
    public function login() {
        // Validar que sea POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['error' => 'Método no permitido'];
        }

        // Obtener y validar datos
        $email = sanitizeEmail($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            return ['error' => 'Completa todos los campos'];
        }

        if (!isValidEmail($email)) {
            return ['error' => 'Correo inválido'];
        }

        // Buscar usuario
        $usuario = $this->usuarioModel->findByEmail($email);
        
        if (!$usuario) {
            // No revelar si existe o no el usuario (seguridad)
            return ['error' => 'Credenciales incorrectas'];
        }

        // Verificar contraseña
        if (!password_verify($password, $usuario['password'])) {
            return ['error' => 'Credenciales incorrectas'];
        }

        // Usuario inactivo
        if (!$usuario['activo']) {
            return ['error' => 'Tu cuenta está desactivada'];
        }

        // Regenerar ID de sesión (previene Session Fixation)
        session_regenerate_id(true);

        // Almacenar en sesión
        $_SESSION['user_id'] = $usuario['id'];
        $_SESSION['user_nombre'] = $usuario['nombre'];
        $_SESSION['user_email'] = $usuario['email'];
        $_SESSION['user_rol'] = $usuario['rol'];
        $_SESSION['login_time'] = time();

        return ['success' => true];
    }

    /**
     * Realiza logout del usuario
     */
    public function logout() {
        // Limpiar datos de sesión antes de destruir
        $_SESSION = [];

        // Eliminar cookie de sesión
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // Destruir sesión
        session_destroy();

        // Redirigir al login
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }

    /**
     * Cambia la contraseña del usuario
     */
    public function changePassword() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return ['error' => 'Método no permitido'];
        }

        // Validar sesión
        requireLogin();

        $usuarioId = $_SESSION['user_id'];
        $passwordActual = $_POST['password_actual'] ?? '';
        $passwordNueva = $_POST['password_nueva'] ?? '';
        $passwordConfirmar = $_POST['password_confirmar'] ?? '';

        // Validaciones
        if (empty($passwordActual) || empty($passwordNueva) || empty($passwordConfirmar)) {
            return ['error' => 'Completa todos los campos'];
        }

        if (strlen($passwordNueva) < 6) {
            return ['error' => 'La contraseña debe tener al menos 6 caracteres'];
        }

        if ($passwordNueva !== $passwordConfirmar) {
            return ['error' => 'Las contraseñas no coinciden'];
        }

        // Verificar contraseña actual
        $usuario = $this->usuarioModel->findById($usuarioId);
        if (!password_verify($passwordActual, $usuario['password'])) {
            return ['error' => 'Contraseña actual incorrecta'];
        }

        // Cambiar contraseña
        if ($this->usuarioModel->cambiarPassword($usuarioId, $passwordNueva)) {
            return ['success' => true, 'message' => 'Contraseña actualizada correctamente'];
        }

        return ['error' => 'Error al cambiar la contraseña'];
    }
}

// Manejar logout por GET
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $controller = new AuthController();
    $controller->logout();
}
