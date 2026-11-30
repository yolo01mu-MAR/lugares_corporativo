
<?php

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/../../../config/bootstrap.php';

try {

    // 1. Validar método.
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);

        echo json_encode([
            'ok' => false,
            'mensaje' => 'Método no permitido.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // 2. Recibir y validar área.
    $lugarId = filter_input(
        INPUT_GET,
        'lugar_id',
        FILTER_VALIDATE_INT
    );

    if (!$lugarId) {
        http_response_code(400);

        echo json_encode([
            'ok' => false,
            'mensaje' => 'Área no válida.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // 3. Obtener asientos mediante sql.php.
    $asientos = obtenerCoordenadasLugar(
        $db,
        $lugarId
    );

    // 4. Respuesta.
    echo json_encode([
        'ok' => true,
        'asientos' => $asientos
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'mensaje' => 'No se pudieron obtener las coordenadas.'
    ], JSON_UNESCAPED_UNICODE);
}
