
<?php

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/../../../config/bootstrap.php';

/**
 * Enviar respuesta JSON.
 */
function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);

    echo json_encode(
        $datos,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

$transaccion = false;

try {

    // 1. Validar método.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(405, [
            'ok' => false,
            'mensaje' => 'Método no permitido.'
        ]);
    }

    // 2. Recibir datos.
    $datos = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($datos)) {
        responder(400, [
            'ok' => false,
            'mensaje' => 'Datos no válidos.'
        ]);
    }

    $id = filter_var(
        $datos['coordenada_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $x = filter_var(
        $datos['pos_x'] ?? null,
        FILTER_VALIDATE_INT
    );

    $y = filter_var(
        $datos['pos_y'] ?? null,
        FILTER_VALIDATE_INT
    );

    // 3. Validar posición.
    if (
        !$id ||
        $x === false ||
        $y === false ||
        $x < 0 ||
        $y < 0
    ) {
        responder(400, [
            'ok' => false,
            'mensaje' => 'Los datos de la posición no son válidos.'
        ]);
    }

    // 4. Iniciar transacción.
    $db->begin_transaction();
    $transaccion = true;

    // 5. Verificar que el asiento exista y esté activo.
    $asiento = obtenerAsientoBloqueado($db, $id);

    if (!$asiento) {
        throw new RuntimeException(
            'No se encontró el asiento activo.'
        );
    }

    $lugarId = (int) $asiento['lugar_id'];

    // 6. Validar superficie del área.
    // La posición (0,0) se reserva para liberar el asiento.
    if ($x !== 0 || $y !== 0) {

        // Cada celda del plano mide 10 x 10 píxeles.
        $celdaX = intdiv($x, 10);
        $celdaY = intdiv($y, 10);

        $celdaValida = validarCeldaDeLugar(
            $db,
            $lugarId,
            $celdaX,
            $celdaY
        );

        if (!$celdaValida) {
            throw new RuntimeException(
                'No puedes colocar este asiento fuera de la superficie de su área.'
            );
        }

        // 7. Comprobar que la posición esté disponible.
        if (existeAsientoEnPosicion($db, $x, $y, $id)) {
            throw new RuntimeException(
                'Esa posición ya está ocupada por otro asiento.'
            );
        }
    }

    // 8. Actualizar posición o liberar asiento.
    actualizarPosicionAsiento(
        $db,
        $id,
        $x,
        $y
    );

    // 9. Confirmar transacción.
    $db->commit();
    $transaccion = false;

    responder(200, [
        'ok' => true,
        'liberado' => ($x === 0 && $y === 0),
        'mensaje' => ($x === 0 && $y === 0)
            ? 'Asiento liberado correctamente.'
            : 'Posición guardada correctamente.'
    ]);

} catch (Throwable $e) {

    if ($transaccion) {
        try {
            $db->rollback();
        } catch (Throwable $ignored) {
        }
    }

    responder(400, [
        'ok' => false,
        'mensaje' => $e->getMessage()
    ]);
}
