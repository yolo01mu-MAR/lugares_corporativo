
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

$rutaDestino = null;

try {

    // 1. Validar método.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(405, [
            'ok' => false,
            'mensaje' => 'Método no permitido.'
        ]);
    }

    // 2. Validar datos recibidos.
    $planoId = filter_input(
        INPUT_POST,
        'plano_id',
        FILTER_VALIDATE_INT
    );

    if (!$planoId || empty($_FILES['imagen'])) {
        responder(400, [
            'ok' => false,
            'mensaje' => 'Falta seleccionar el plano o la imagen.'
        ]);
    }

    $archivo = $_FILES['imagen'];

    // 3. Validar recepción del archivo.
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        responder(400, [
            'ok' => false,
            'mensaje' => 'Error al recibir el archivo. Código: ' . $archivo['error']
        ]);
    }

    // 4. Validar tamaño máximo: 10 MB.
    if ($archivo['size'] > 10 * 1024 * 1024) {
        responder(400, [
            'ok' => false,
            'mensaje' => 'La imagen no debe superar 10 MB.'
        ]);
    }

    // 5. Validar formato real del archivo.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($archivo['tmp_name']);

    $extensiones = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($extensiones[$mime])) {
        responder(400, [
            'ok' => false,
            'mensaje' => 'Formato no válido. Utiliza JPG, PNG o WEBP.'
        ]);
    }

    // 6. Validar que el plano exista y esté activo.
    if (!validarPlanoActivo($db, $planoId)) {
        responder(404, [
            'ok' => false,
            'mensaje' => 'No se encontró el plano activo.'
        ]);
    }

    // 7. Preparar directorio de almacenamiento.
    $directorio = __DIR__ . '/../../../uploads/planos';

    if (
        !is_dir($directorio) &&
        !mkdir($directorio, 0775, true) &&
        !is_dir($directorio)
    ) {
        responder(500, [
            'ok' => false,
            'mensaje' => 'No se pudo crear la carpeta uploads/planos.'
        ]);
    }

    // 8. Generar nombre y rutas del archivo.
    $nombreArchivo = 'plano_' . $planoId . '_' .
        date('Ymd_His') . '.' . $extensiones[$mime];

    $rutaDestino = $directorio . '/' . $nombreArchivo;

    $rutaBD = 'uploads/planos/' . $nombreArchivo;

    // 9. Mover imagen al servidor.
    if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
        responder(500, [
            'ok' => false,
            'mensaje' => 'No se pudo guardar la imagen en el servidor.'
        ]);
    }

    // 10. Obtener dimensiones de la imagen.
    $dimensiones = getimagesize($rutaDestino);

    if ($dimensiones === false) {
        throw new Exception('No se pudieron obtener las dimensiones de la imagen.');
    }

    $ancho = (int) $dimensiones[0];
    $alto = (int) $dimensiones[1];

    // 11. Actualizar información del plano mediante sql.php.
    actualizarImagenPlano(
        $db,
        $planoId,
        $rutaBD,
        $ancho,
        $alto
    );

    // 12. Respuesta exitosa.
    responder(200, [
        'ok' => true,
        'mensaje' => 'Imagen del plano guardada correctamente.',
        'url' => '../../' . $rutaBD,
        'ancho' => $ancho,
        'alto' => $alto
    ]);

} catch (Throwable $e) {

    // Si falla la actualización, eliminar la imagen recién subida.
    if ($rutaDestino !== null && is_file($rutaDestino)) {
        @unlink($rutaDestino);
    }

    responder(500, [
        'ok' => false,
        'mensaje' => 'No se pudo guardar la imagen del plano.'
    ]);
}
