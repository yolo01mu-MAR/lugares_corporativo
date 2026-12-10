
<?php

/**
 * Obtener todos los lugares registrados.
 */
function obtenerLugares(mysqli $db): array
{
    $sql = "
        SELECT
            ID,
            nombre,
            prefijo,
            cupo,
            color
        FROM lugares
        ORDER BY nombre ASC
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute();

    $lugares = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $lugares;
}

/**
 * Validar que un plano exista y esté activo.
 */
function validarPlanoActivo(mysqli $db, int $planoId): bool
{
    $sql = "SELECT id
            FROM planos
            WHERE id = ? AND estado = 1";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $planoId);
    $stmt->execute();

    $existe = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $existe;
}

/**
 * Crear una nueva área.
 */
function crearLugar(
    mysqli $db,
    string $nombre,
    string $prefijo,
    int $cupo,
    string $color
): int {

    $sql = "INSERT INTO lugares
                (nombre, prefijo, cupo, color)
            VALUES (?, ?, ?, ?)";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('ssis', $nombre, $prefijo, $cupo, $color);
    $stmt->execute();

    $id = $db->insert_id;

    $stmt->close();

    return $id;
}

/**
 * Guardar una celda perteneciente a un área.
 */
function guardarCeldaPlano(
    mysqli $db,
    int $planoId,
    int $lugarId,
    int $x,
    int $y
): void {

    $sql = "INSERT INTO plano_celdas
                (plano_id, lugar_id, celda_x, celda_y)
            VALUES (?, ?, ?, ?)";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('iiii', $planoId, $lugarId, $x, $y);
    $stmt->execute();

    $stmt->close();
}

/**
 * Obtener un área y bloquearla durante una transacción.
 */
function obtenerAreaBloqueada(mysqli $db, int $lugarId): ?array
{
    $sql = "SELECT ID, cupo
            FROM lugares
            WHERE ID = ?
            FOR UPDATE";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $lugarId);
    $stmt->execute();

    $area = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $area ?: null;
}

/**
 * Comprobar si un prefijo ya pertenece a otra área.
 */
function existePrefijoLugar(
    mysqli $db,
    string $prefijo,
    int $lugarId
): bool {

    $sql = "SELECT ID
            FROM lugares
            WHERE prefijo = ?
              AND ID <> ?
            LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('si', $prefijo, $lugarId);
    $stmt->execute();

    $existe = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $existe;
}

/**
 * Contar los asientos ubicados que serían eliminados
 * al reducir el cupo de un área.
 */
function contarAsientosUbicados(
    mysqli $db,
    int $lugarId,
    int $nuevoCupo
): int {

    $sql = "SELECT COUNT(*) AS total
            FROM coordenadas
            WHERE lugar_id = ?
              AND consecutivo > ?
              AND activo = 1
              AND (pos_x <> 0 OR pos_y <> 0)";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('ii', $lugarId, $nuevoCupo);
    $stmt->execute();

    $total = (int)$stmt->get_result()->fetch_assoc()['total'];

    $stmt->close();

    return $total;
}

/**
 * Actualizar los datos de un área.
 */
function actualizarLugar(
    mysqli $db,
    int $lugarId,
    string $nombre,
    string $prefijo,
    int $cupo,
    string $color
): void {

    $sql = "UPDATE lugares
            SET nombre = ?,
                prefijo = ?,
                cupo = ?,
                color = ?
            WHERE ID = ?";

    $stmt = $db->prepare($sql);

    $stmt->bind_param(
        'ssisi',
        $nombre,
        $prefijo,
        $cupo,
        $color,
        $lugarId
    );

    $stmt->execute();
    $stmt->close();
}

/**
 * Contar los asientos activos de un área.
 */
function contarAsientosActivos(mysqli $db, int $lugarId): int
{
    $sql = "SELECT COUNT(*) AS total
            FROM coordenadas
            WHERE lugar_id = ?
              AND activo = 1";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $lugarId);
    $stmt->execute();

    $total = (int)$stmt->get_result()->fetch_assoc()['total'];

    $stmt->close();

    return $total;
}

/**
 * Actualizar la imagen y dimensiones de un plano.
 */
function actualizarImagenPlano(
    mysqli $db,
    int $planoId,
    string $imagen,
    int $ancho,
    int $alto
): void {

    $sql = "UPDATE planos
            SET imagen = ?,
                ancho = ?,
                alto = ?
            WHERE id = ?";

    $stmt = $db->prepare($sql);

    $stmt->bind_param(
        'siii',
        $imagen,
        $ancho,
        $alto,
        $planoId
    );

    $stmt->execute();
    $stmt->close();
}

/**
 * Obtener un plano activo y bloquearlo durante una transacción.
 */
function obtenerPlanoActivoBloqueado(
    mysqli $db,
    int $planoId
): ?array {

    $sql = "SELECT id
            FROM planos
            WHERE id = ? AND estado = 1
            FOR UPDATE";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $planoId);
    $stmt->execute();

    $plano = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $plano ?: null;
}

/**
 * Comprobar que un área exista.
 */
function existeLugar(mysqli $db, int $lugarId): bool
{
    $sql = "SELECT ID
            FROM lugares
            WHERE ID = ?
            LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $lugarId);
    $stmt->execute();

    $existe = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $existe;
}

/**
 * Eliminar todas las celdas guardadas de un plano.
 */
function eliminarCeldasPlano(mysqli $db, int $planoId): void
{
    $sql = "DELETE FROM plano_celdas
            WHERE plano_id = ?";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $planoId);
    $stmt->execute();
    $stmt->close();
}

/**
 * Insertar la distribución completa de celdas de un plano.
 *
 * Recibe las celdas previamente validadas.
 */
function insertarCeldasPlano(
    mysqli $db,
    int $planoId,
    array $celdas
): void {

    $sql = "INSERT INTO plano_celdas
                (plano_id, lugar_id, celda_x, celda_y)
            VALUES (?, ?, ?, ?)";

    $stmt = $db->prepare($sql);

    foreach ($celdas as $celda) {

        $lugarId = $celda['lugar_id'];
        $x = $celda['celda_x'];
        $y = $celda['celda_y'];

        $stmt->bind_param(
            'iiii',
            $planoId,
            $lugarId,
            $x,
            $y
        );

        $stmt->execute();
    }

    $stmt->close();
}
/**
 * Actualizar el color de un área.
 */
function actualizarColorLugar(
    mysqli $db,
    int $lugarId,
    string $color
): void {

    $sql = "UPDATE lugares
            SET color = ?
            WHERE ID = ?";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('si', $color, $lugarId);
    $stmt->execute();
    $stmt->close();
}

/**
 * Obtener un asiento activo y bloquearlo durante la operación.
 */
function obtenerAsientoBloqueado(
    mysqli $db,
    int $coordenadaId
): ?array {

    $sql = "SELECT ID, lugar_id
            FROM coordenadas
            WHERE ID = ?
              AND activo = 1
            FOR UPDATE";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $coordenadaId);
    $stmt->execute();

    $asiento = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    return $asiento ?: null;
}

/**
 * Validar que una celda pertenezca a la superficie
 * del área dentro de un plano activo.
 */
function validarCeldaDeLugar(
    mysqli $db,
    int $lugarId,
    int $celdaX,
    int $celdaY
): bool {

    $sql = "SELECT 1
            FROM planos p
            INNER JOIN plano_celdas pc
                ON pc.plano_id = p.id
            WHERE p.estado = 1
              AND pc.lugar_id = ?
              AND pc.celda_x = ?
              AND pc.celda_y = ?
            LIMIT 1";

    $stmt = $db->prepare($sql);

    $stmt->bind_param(
        'iii',
        $lugarId,
        $celdaX,
        $celdaY
    );

    $stmt->execute();

    $valida = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $valida;
}

/**
 * Comprobar si una posición está ocupada por otro asiento activo.
 */
function existeAsientoEnPosicion(
    mysqli $db,
    int $x,
    int $y,
    int $coordenadaId
): bool {

    $sql = "SELECT ID
            FROM coordenadas
            WHERE pos_x = ?
              AND pos_y = ?
              AND activo = 1
              AND ID <> ?
            LIMIT 1
            FOR UPDATE";

    $stmt = $db->prepare($sql);

    $stmt->bind_param(
        'iii',
        $x,
        $y,
        $coordenadaId
    );

    $stmt->execute();

    $ocupado = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $ocupado;
}

/**
 * Actualizar la posición de un asiento.
 *
 * La posición (0,0) representa un asiento liberado.
 */
function actualizarPosicionAsiento(
    mysqli $db,
    int $coordenadaId,
    int $x,
    int $y
): void {

    $sql = "UPDATE coordenadas
            SET pos_x = ?,
                pos_y = ?
            WHERE ID = ?
              AND activo = 1";

    $stmt = $db->prepare($sql);

    $stmt->bind_param(
        'iii',
        $x,
        $y,
        $coordenadaId
    );

    $stmt->execute();
    $stmt->close();
}
/**
 * Obtener los asientos activos de un área.
 */
function obtenerCoordenadasLugar(
    mysqli $db,
    int $lugarId
): array {

    $sql = "SELECT ID, lugar_id, consecutivo, pos_x, pos_y
            FROM coordenadas
            WHERE lugar_id = ?
              AND activo = 1
            ORDER BY consecutivo ASC";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $lugarId);
    $stmt->execute();

    $asientos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $asientos;
}

/**
 * Obtener el plano activo.
 */
function obtenerPlanoActivo(mysqli $db): ?array
{
    $sql = "SELECT id, nombre, imagen, ancho, alto
            FROM planos
            WHERE estado = 1
            ORDER BY id ASC
            LIMIT 1";

    $resultado = $db->query($sql);

    return $resultado->fetch_assoc() ?: null;
}

/**
 * Obtener las áreas pertenecientes a un plano.
 */
function obtenerAreasPlano(
    mysqli $db,
    int $planoId
): array {

    $sql = "SELECT DISTINCT
                l.ID,
                l.nombre,
                l.prefijo,
                l.cupo,
                l.color
            FROM lugares l
            INNER JOIN plano_celdas pc
                ON pc.lugar_id = l.ID
            WHERE pc.plano_id = ?
            ORDER BY l.nombre ASC";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $planoId);
    $stmt->execute();

    $areas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $areas;
}

/**
 * Obtener las celdas que forman las áreas de un plano.
 */
function obtenerCeldasPlano(
    mysqli $db,
    int $planoId
): array {

    $sql = "SELECT
                lugar_id,
                celda_x,
                celda_y
            FROM plano_celdas
            WHERE plano_id = ?
            ORDER BY lugar_id, celda_y, celda_x";

    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $planoId);
    $stmt->execute();

    $celdas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $celdas;
}
function obtenerReservasUsuario(mysqli $db, int $usuarioId): array
{
    $sql = "
        SELECT
            r.id AS reserva_id,
            r.fecha,
            r.estado,
            r.fecha_registro,
            c.ID AS coordenada_id,
            c.consecutivo AS asiento,
            l.ID AS lugar_id,
            l.nombre AS sala
        FROM reservas r
        INNER JOIN coordenadas c
            ON c.ID = r.coordenada_id
        INNER JOIN lugares l
            ON l.ID = c.lugar_id
        WHERE r.usuario_id = ?
        ORDER BY r.fecha DESC, r.fecha_registro DESC
    ";

    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $usuarioId);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $reservas = $resultado->fetch_all(MYSQLI_ASSOC);

    $stmt->close();

    return $reservas;
}
function usuarioTieneReservaFecha(
    mysqli $db,
    int $usuarioId,
    string $fecha
): bool {

    $sql = "
        SELECT id
        FROM reservas
        WHERE usuario_id = ?
          AND fecha = ?
          AND estado = 'APARTADO'
        LIMIT 1
    ";

    $stmt = $db->prepare($sql);
    $stmt->bind_param("is", $usuarioId, $fecha);
    $stmt->execute();

    $existe = $stmt->get_result()->num_rows > 0;

    $stmt->close();

    return $existe;
}