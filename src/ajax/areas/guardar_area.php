
<?php

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/../../../config/bootstrap.php';

$transaccionIniciada = false;

try {

    // 1. Validar método de petición.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido.');
    }

    // 2. Recibir datos.
    $datos = json_decode(file_get_contents('php://input'), true);

    if (!is_array($datos)) {
        throw new Exception('No se recibieron datos válidos.');
    }

    $planoId = filter_var(
        $datos['plano_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $nombre = is_string($datos['nombre'] ?? null)
        ? trim($datos['nombre'])
        : '';

    $prefijo = is_string($datos['prefijo'] ?? null)
        ? strtoupper(trim($datos['prefijo']))
        : '';

    $cupo = filter_var(
        $datos['cupo'] ?? null,
        FILTER_VALIDATE_INT
    );

    $color = $datos['color'] ?? '#4F8FC0';
    $celdas = $datos['celdas'] ?? [];

    // 3. Validaciones.
    if (!$planoId || $nombre === '' || $prefijo === '') {
        throw new Exception(
            'Completa el nombre, prefijo y plano.'
        );
    }

    if ($cupo === false || $cupo < 1) {
        throw new Exception(
            'El cupo debe ser mayor que cero.'
        );
    }

    if (
        !is_string($color) ||
        !preg_match('/^#[0-9A-Fa-f]{6}$/', $color)
    ) {
        throw new Exception('El color no es válido.');
    }

    if (!is_array($celdas) || count($celdas) === 0) {
        throw new Exception(
            'Primero dibuja el área en el plano.'
        );
    }

    // 4. Validar que el plano exista y esté activo.
    if (!validarPlanoActivo($db, $planoId)) {
        throw new Exception(
            'El plano seleccionado no existe o está inactivo.'
        );
    }

    // 5. Validar las celdas recibidas.
    $celdasValidadas = [];

    foreach ($celdas as $celda) {

        if (!is_array($celda)) {
            throw new Exception(
                'El dibujo contiene coordenadas inválidas.'
            );
        }

        $x = filter_var(
            $celda['celda_x'] ?? null,
            FILTER_VALIDATE_INT
        );

        $y = filter_var(
            $celda['celda_y'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($x === false || $y === false || $x < 0 || $y < 0) {
            throw new Exception(
                'El dibujo contiene coordenadas inválidas.'
            );
        }

        $celdasValidadas["$x,$y"] = [
            'x' => $x,
            'y' => $y
        ];
    }

    if (!$celdasValidadas) {
        throw new Exception('El dibujo del área está vacío.');
    }

    // 6. Iniciar transacción.
    $db->begin_transaction();
    $transaccionIniciada = true;

    // 7. Crear el área.
    $lugarId = crearLugar(
        $db,
        $nombre,
        $prefijo,
        $cupo,
        $color
    );

    // 8. Guardar las celdas del área.
    foreach ($celdasValidadas as $celda) {

        guardarCeldaPlano(
            $db,
            $planoId,
            $lugarId,
            $celda['x'],
            $celda['y']
        );
    }

    // 9. Consultar los asientos generados por el trigger.
    $totalAsientos = contarAsientosActivos($db, $lugarId);

    // 10. Confirmar transacción.
    $db->commit();
    $transaccionIniciada = false;

    echo json_encode([
        'ok' => true,
        'mensaje' => 'Área creada correctamente.',
        'lugar_id' => $lugarId,
        'total_celdas' => count($celdasValidadas),
        'total_asientos' => $totalAsientos
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    if ($transaccionIniciada) {
        try {
            $db->rollback();
        } catch (Throwable $ignored) {
        }
    }

    http_response_code(400);

    echo json_encode([
        'ok' => false,
        'mensaje' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
