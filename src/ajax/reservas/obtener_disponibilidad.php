
<?php

require_once __DIR__ . '/../../../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function responderDisponibilidad(bool $success, string $message, array $extra = []): void
{
    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message
        ], $extra),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    responderDisponibilidad(false, 'Método no permitido.');
}

if (!usuarioAutenticado()) {
    http_response_code(401);
    responderDisponibilidad(false, 'Tu sesión ha expirado.');
}

$lugarId = filter_input(INPUT_GET, 'lugar_id', FILTER_VALIDATE_INT);
$fecha = $_GET['fecha'] ?? '';

if (!$lugarId || $lugarId <= 0) {
    responderDisponibilidad(false, 'El área seleccionada no es válida.');
}

// Validar fecha
$fechaObjeto = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

if (!$fechaObjeto || $fechaObjeto->format('Y-m-d') !== $fecha) {
    responderDisponibilidad(false, 'La fecha no es válida.');
}

$hoy = new DateTimeImmutable('today');
$manana = $hoy->modify('+1 day');

if (
    $fecha !== $hoy->format('Y-m-d') &&
    $fecha !== $manana->format('Y-m-d')
) {
    responderDisponibilidad(false, 'Solo puedes consultar hoy o mañana.');
}

try {

    $sql = "
        SELECT
            c.ID AS id,
            c.lugar_id,
            c.consecutivo,
            c.pos_x AS x,
            c.pos_y AS y,
            CASE
                WHEN r.id IS NOT NULL THEN 'ocupado'
                ELSE 'libre'
            END AS estado
        FROM coordenadas c
        LEFT JOIN reservas r
            ON r.coordenada_id = c.ID
            AND r.fecha = ?
            AND r.estado = 'APARTADO'
        WHERE c.lugar_id = ?
          AND c.activo = 1
        ORDER BY c.consecutivo
    ";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('si', $fecha, $lugarId);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $asientos = [];

    while ($fila = $resultado->fetch_assoc()) {
        $asientos[] = [
            'id' => (int)$fila['id'],
            'lugar_id' => (int)$fila['lugar_id'],
            'consecutivo' => $fila['consecutivo'],
            'x' => (int)$fila['x'],
            'y' => (int)$fila['y'],
            'estado' => $fila['estado']
        ];
    }

    $stmt->close();

    responderDisponibilidad(true, 'Disponibilidad consultada.', [
        'fecha' => $fecha,
        'lugar_id' => (int)$lugarId,
        'asientos' => $asientos
    ]);

} catch (Throwable $e) {

    error_log('Error al consultar disponibilidad: ' . $e->getMessage());

    http_response_code(500);
    responderDisponibilidad(false, 'No fue posible consultar la disponibilidad.');
}
