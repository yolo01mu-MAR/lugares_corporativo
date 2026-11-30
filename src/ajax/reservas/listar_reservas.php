<?php

require_once __DIR__ . '/../../../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!usuarioAutenticado()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Tu sesión ha expirado.'
    ]);
    exit;
}

$usuario = obtenerUsuarioSesion();
$usuarioId = (int)($usuario['ID'] ?? 0);

if ($usuarioId <= 0) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'No se pudo identificar al usuario.'
    ]);
    exit;
}

try {
    $reservas = obtenerReservasUsuario($db, $usuarioId);

    echo json_encode([
        'success' => true,
        'message' => 'Reservas consultadas correctamente.',
        'reservas' => $reservas,
        'total' => count($reservas)
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('Error al listar reservas: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'No fue posible consultar tus reservas.'
    ], JSON_UNESCAPED_UNICODE);
}