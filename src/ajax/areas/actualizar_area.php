
<?php

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/../../../config/bootstrap.php';

$transaccion = false;

try {

    // 1. Validar método de petición.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Método no permitido.');
    }

    // 2. Recibir datos.
    $datos = json_decode(file_get_contents('php://input'), true);

    if (!is_array($datos)) {
        throw new Exception('Datos no válidos.');
    }

    $id = filter_var(
        $datos['lugar_id'] ?? null,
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

    $color = $datos['color'] ?? '';

    // 3. Validaciones.
    if (!$id || $nombre === '' || $prefijo === '') {
        throw new Exception('Completa todos los campos.');
    }

    if ($cupo === false || $cupo < 1) {
        throw new Exception('El cupo debe ser mayor que cero.');
    }

    if (
        !is_string($color) ||
        !preg_match('/^#[0-9A-Fa-f]{6}$/', $color)
    ) {
        throw new Exception('El color no es válido.');
    }

    // 4. Iniciar transacción.
    $db->begin_transaction();
    $transaccion = true;

    // 5. Obtener y bloquear el área.
    $areaActual = obtenerAreaBloqueada($db, $id);

    if (!$areaActual) {
        throw new Exception('El área no existe.');
    }

    // 6. Validar que el prefijo no esté registrado en otra área.
    if (existePrefijoLugar($db, $prefijo, $id)) {
        throw new Exception(
            'Ese prefijo ya está registrado en otra área.'
        );
    }

    // 7. Si se reduce el cupo, validar los asientos ubicados.
    if ($cupo < (int)$areaActual['cupo']) {

        $ubicados = contarAsientosUbicados(
            $db,
            $id,
            $cupo
        );

        if ($ubicados > 0) {
            throw new Exception(
                "No se puede reducir el cupo: hay {$ubicados} asiento(s) ubicado(s) que serían eliminados."
            );
        }
    }

    // 8. Actualizar el área.
    actualizarLugar(
        $db,
        $id,
        $nombre,
        $prefijo,
        $cupo,
        $color
    );

    // 9. Consultar los asientos activos.
    $totalAsientos = contarAsientosActivos($db, $id);

    // 10. Confirmar transacción.
    $db->commit();
    $transaccion = false;

    echo json_encode([
        'ok' => true,
        'mensaje' => 'Área actualizada correctamente.',
        'lugar_id' => $id,
        'total_asientos' => $totalAsientos
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    // Revertir cambios si la transacción sigue activa.
    if ($transaccion) {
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
