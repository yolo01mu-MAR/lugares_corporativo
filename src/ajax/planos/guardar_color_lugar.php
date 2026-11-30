
<?php

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/../../../config/bootstrap.php';

/**
 * Enviar respuesta JSON.
 */
function responderColor(int $codigo, array $datos): void
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

try {

    // 1. Validar método.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responderColor(405, [
            'ok' => false,
            'mensaje' => 'Método no permitido.'
        ]);
    }

    // 2. Recibir datos.
    $id = filter_input(
        INPUT_POST,
        'lugar_id',
        FILTER_VALIDATE_INT
    );

    $color = $_POST['color'] ?? '';

    // 3. Validar información.
    if (
        !$id ||
        !is_string($color) ||
        !preg_match('/^#[0-9A-Fa-f]{6}$/', $color)
    ) {
        responderColor(400, [
            'ok' => false,
            'mensaje' => 'Área o color inválido.'
        ]);
    }

    // 4. Actualizar color mediante sql.php.
    actualizarColorLugar(
        $db,
        $id,
        $color
    );

    // 5. Respuesta exitosa.
    responderColor(200, [
        'ok' => true,
        'mensaje' => 'Color guardado.'
    ]);

} catch (Throwable $e) {

    responderColor(500, [
        'ok' => false,
        'mensaje' => 'No se pudo guardar el color.'
    ]);
}
