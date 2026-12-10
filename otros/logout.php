
<?php

require_once __DIR__ . '/config/bootstrap.php';

// Solo permitir solicitudes POST con CSRF válido.
requerirTokenCSRF();

// Limpiar datos de sesión.
$_SESSION = [];

// Eliminar cookie de sesión.
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?? 'Lax'
    ]);
}

// Destruir sesión.
session_destroy();

// Regresar al login.
header('Location: ' . appUrl('login.php'));
exit;
