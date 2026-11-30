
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
        throw new RuntimeException('Datos no válidos.');
    }

    $planoId = filter_var(
        $datos['plano_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $celdas = $datos['celdas'] ?? null;

    if (!$planoId || !is_array($celdas)) {
        throw new RuntimeException('Datos incompletos.');
    }

    if (count($celdas) > 100000) {
        responder(413, [
            'ok' => false,
            'mensaje' => 'Demasiadas celdas para guardar.'
        ]);
    }

    // 3. Iniciar transacción.
    $db->begin_transaction();
    $transaccion = true;

    // 4. Validar y bloquear el plano activo.
    $plano = obtenerPlanoActivoBloqueado($db, $planoId);

    if (!$plano) {
        throw new RuntimeException(
            'El plano activo no existe.'
        );
    }

    // 5. Validar áreas y coordenadas.
    $areas = [];
    $coordenadas = [];
    $celdasValidadas = [];

    foreach ($celdas as $celda) {

        if (!is_array($celda)) {
            throw new RuntimeException(
                'Formato de celda incorrecto.'
            );
        }

        $lugarId = filter_var(
            $celda['lugar_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $x = filter_var(
            $celda['celda_x'] ?? null,
            FILTER_VALIDATE_INT
        );

        $y = filter_var(
            $celda['celda_y'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !$lugarId ||
            $x === false ||
            $y === false ||
            $x < 0 ||
            $y < 0
        ) {
            throw new RuntimeException(
                'Se encontró una celda con datos inválidos.'
            );
        }

        // 6. Verificar que el área exista.
        if (!isset($areas[$lugarId])) {

            if (!existeLugar($db, $lugarId)) {
                throw new RuntimeException(
                    "El área {$lugarId} no existe."
                );
            }

            $areas[$lugarId] = true;
        }

        // 7. Evitar celdas duplicadas.
        $key = $x . ',' . $y;

        if (isset($coordenadas[$key])) {
            throw new RuntimeException(
                "La celda {$key} está duplicada."
            );
        }

        $coordenadas[$key] = true;

        $celdasValidadas[] = [
            'lugar_id' => $lugarId,
            'celda_x' => $x,
            'celda_y' => $y
        ];
    }

    // 8. Reemplazar la distribución completa.
    eliminarCeldasPlano($db, $planoId);

    insertarCeldasPlano(
        $db,
        $planoId,
        $celdasValidadas
    );

    $total = count($celdasValidadas);

    // 9. Confirmar transacción.
    $db->commit();
    $transaccion = false;

    responder(200, [
        'ok' => true,
        'total' => $total,
        'mensaje' => 'Zonas guardadas correctamente.'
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
