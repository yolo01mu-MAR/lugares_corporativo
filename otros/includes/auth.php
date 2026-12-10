
<?php

require_once __DIR__ . '/../config/config.php';

/*
|--------------------------------------------------------------------------
| Configuración de sesiones
|--------------------------------------------------------------------------
*/

if (session_status() !== PHP_SESSION_ACTIVE) {

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_trans_sid', '0');

    // Nombre personalizado de la sesión.
    session_name('SISTEMA_SALAS_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => APP_BASE_PATH . '/',
        'secure' => APP_PRODUCCION,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/

/**
 * Comprobar si existe un usuario autenticado.
 */
function usuarioAutenticado(): bool
{
    return isset($_SESSION['usuario']['ID']);
}

/**
 * Obtener el usuario autenticado.
 */
function obtenerUsuarioSesion(): ?array
{
    return usuarioAutenticado()
        ? $_SESSION['usuario']
        : null;
}

/**
 * Exigir autenticación.
 */
function requerirLogin(): void
{
    if (!usuarioAutenticado()) {
        header('Location: ' . appUrl('login.php'));
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Roles
|--------------------------------------------------------------------------
*/

/**
 * Comprobar si el usuario tiene determinado rol.
 */
function usuarioTieneRol(int $rolId): bool
{
    return usuarioAutenticado()
        && (int) $_SESSION['usuario']['rol_id'] === $rolId;
}

/**
 * Exigir rol de administrador.
 */
function requerirAdministrador(): void
{
    requerirLogin();

    if (!usuarioTieneRol(1)) {
        http_response_code(403);
        exit('No tienes permisos para acceder a esta sección.');
    }
}

/*
|--------------------------------------------------------------------------
| Protección CSRF
|--------------------------------------------------------------------------
*/

/**
 * Generar token CSRF.
 */
function generarTokenCSRF(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

/**
 * Validar token CSRF.
 */
function validarTokenCSRF(?string $token): bool
{
    return isset($_SESSION['csrf_token']) &&
        is_string($token) &&
        hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Exigir token CSRF en operaciones POST.
 */
function requerirTokenCSRF(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método no permitido.');
    }

    $token = $_POST['csrf_token'] ?? null;

    if (!validarTokenCSRF($token)) {
        http_response_code(403);
        exit('Solicitud no válida. Actualiza la página e inténtalo nuevamente.');
    }
}
