
<?php

require_once __DIR__ . '/../../../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

function responder(bool $success, string $message, array $extra = []): void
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

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    responder(false, 'Método no permitido.');
}

// Verificar sesión
if (!usuarioAutenticado()) {
    http_response_code(401);
    responder(false, 'Tu sesión ha expirado.');
}

// Obtener usuario desde la sesión
$usuario = obtenerUsuarioSesion();
$usuarioId = (int)($usuario['ID'] ?? 0);

if ($usuarioId <= 0) {
    http_response_code(401);
    responder(false, 'No se pudo identificar al usuario.');
}

// Validar CSRF
$token = $_POST['csrf_token'] ?? '';

if (!validarTokenCSRF($token)) {
    http_response_code(403);
    responder(false, 'Token de seguridad inválido. Recarga la página.');
}

// Recibir datos
$coordenadaId = filter_input(
    INPUT_POST,
    'coordenada_id',
    FILTER_VALIDATE_INT
);

$fecha = $_POST['fecha'] ?? '';

if (!$coordenadaId || $coordenadaId <= 0) {
    responder(false, 'El asiento seleccionado no es válido.');
}

// Validar formato de fecha
$fechaObjeto = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

if (!$fechaObjeto || $fechaObjeto->format('Y-m-d') !== $fecha) {
    responder(false, 'La fecha seleccionada no es válida.');
}

// Permitir únicamente hoy y mañana
$hoy = new DateTimeImmutable('today');
$manana = $hoy->modify('+1 day');

if (
    $fecha !== $hoy->format('Y-m-d') &&
    $fecha !== $manana->format('Y-m-d')
) {
    responder(false, 'Solo puedes reservar para hoy o mañana.');
}

// Verificar si el usuario ya tiene una reserva ese día
if (usuarioTieneReservaFecha($db, $usuarioId, $fecha)) {
    responder(
        false,
        'Ya tienes un lugar reservado para esta fecha. Solo puedes reservar un lugar por día.'
    );
}

try {

    $db->begin_transaction();

    // Verificar que el asiento exista y esté activo
    $stmt = $db->prepare("
        SELECT ID
        FROM coordenadas
        WHERE ID = ?
          AND activo = 1
        FOR UPDATE
    ");

    $stmt->bind_param("i", $coordenadaId);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $coordenada = $resultado->fetch_assoc();

    $stmt->close();

    if (!$coordenada) {
        $db->rollback();
        responder(false, 'El asiento no existe o está desactivado.');
    }

    // Registrar reserva
    $stmt = $db->prepare("
        INSERT INTO reservas (
            coordenada_id,
            usuario_id,
            fecha,
            estado
        ) VALUES (?, ?, ?, 'APARTADO')
    ");

    $stmt->bind_param(
        "iis",
        $coordenadaId,
        $usuarioId,
        $fecha
    );

    $stmt->execute();

    $reservaId = $db->insert_id;

    $stmt->close();

    $db->commit();

    responder(true, 'Reserva realizada correctamente.', [
        'reserva_id' => $reservaId,
        'coordenada_id' => $coordenadaId,
        'fecha' => $fecha
    ]);

} catch (mysqli_sql_exception $e) {

    $db->rollback();

    // El índice único impide reservar dos veces
    // el mismo asiento en la misma fecha.
    if ((int)$e->getCode() === 1062) {
        http_response_code(409);
        responder(false, 'Este asiento ya fue reservado para esa fecha.');
    }

    error_log('Error al guardar reserva: ' . $e->getMessage());

    http_response_code(500);
    responder(false, 'Ocurrió un error al guardar la reserva.');

} catch (Throwable $e) {

    $db->rollback();

    error_log('Error inesperado en reserva: ' . $e->getMessage());

    http_response_code(500);
    responder(false, 'No fue posible completar la reserva.');
}
