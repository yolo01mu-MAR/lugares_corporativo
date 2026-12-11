<?php

declare(strict_types=1);

// Impedir la ejecución desde un navegador.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once dirname(__DIR__) . '/bootstrap.php';

try {
    $email = strtolower(trim(
        $_ENV['BOOTSTRAP_ADMIN_EMAIL'] ?? ''
    ));

    $password = $_ENV['BOOTSTRAP_ADMIN_PASSWORD'] ?? '';

    $nombre = 'Administrador de Sistemas';

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !str_ends_with($email, '@leroy.com.mx')
    ) {
        throw new RuntimeException(
            'El correo corporativo no es válido.'
        );
    }

    if (
        strlen($password) < 12 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^a-zA-Z0-9]/', $password)
    ) {
        throw new RuntimeException(
            'La contraseña no cumple los requisitos de seguridad.'
        );
    }

    $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
    $port = $_ENV['DB_PORT'] ?? '3306';
    $database = $_ENV['DB_NAME'] ?? '';
    $user = $_ENV['DB_USER'] ?? '';
    $dbPassword = $_ENV['DB_PASSWORD'] ?? '';

    if ($database === '') {
        throw new RuntimeException(
            'No se ha configurado la base de datos.'
        );
    }

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $user,
        $dbPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    $pdo->exec("SET time_zone = '+00:00'");

    $pdo->beginTransaction();

    // Bloquear el registro de control administrativo.
    $mutex = $pdo->query(
        'SELECT id FROM admin_mutex WHERE id = 1 FOR UPDATE'
    )->fetchColumn();

    if (!$mutex) {
        throw new RuntimeException(
            'No se ha inicializado admin_mutex.'
        );
    }

    // Evitar la creación de administradores adicionales.
    $existeAdmin = $pdo->query(
        "SELECT id FROM usuarios
         WHERE rol = 'SISTEMAS_ADMIN'
         AND deleted_at IS NULL
         LIMIT 1"
    )->fetchColumn();

    if ($existeAdmin) {
        throw new RuntimeException(
            'Ya existe un administrador activo.'
        );
    }

    $consulta = $pdo->prepare(
        'SELECT id FROM usuarios WHERE email = ?'
    );

    $consulta->execute([$email]);

    if ($consulta->fetchColumn()) {
        throw new RuntimeException(
            'El correo ya se encuentra registrado.'
        );
    }

    $hash = password_hash(
        $password,
        PASSWORD_ARGON2ID
    );

    $consulta = $pdo->prepare(
        "INSERT INTO usuarios
            (email, nombre, rol, hash)
         VALUES
            (?, ?, 'SISTEMAS_ADMIN', ?)"
    );

    $consulta->execute([
        $email,
        $nombre,
        $hash
    ]);

    $id = (int) $pdo->lastInsertId();

    // Registrar la creación en la auditoría.
    $auditoria = $pdo->prepare(
        "INSERT INTO audit_logs
            (
                usuario_id,
                accion,
                entidad,
                registro_id,
                datos_nuevos,
                ip_address
            )
         VALUES
            (?, 'CREATE', 'usuarios', ?, ?, ?)"
    );

    $auditoria->execute([
        $id,
        (string) $id,
        json_encode([
            'email' => $email,
            'nombre' => $nombre,
            'rol' => 'SISTEMAS_ADMIN',
            'origen' => 'Inicializacion del sistema'
        ], JSON_THROW_ON_ERROR),
        '127.0.0.1'
    ]);

    $pdo->commit();

    echo PHP_EOL;
    echo "====================================" . PHP_EOL;
    echo " ADMINISTRADOR CREADO CORRECTAMENTE" . PHP_EOL;
    echo "====================================" . PHP_EOL;
    echo "ID: {$id}" . PHP_EOL;
    echo "Correo: {$email}" . PHP_EOL;
    echo "Rol: SISTEMAS_ADMIN" . PHP_EOL;
    echo "====================================" . PHP_EOL;

    exit(0);

} catch (Throwable $e) {

    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $mensaje = $e instanceof PDOException
        ? 'Error en la operación de base de datos.'
        : $e->getMessage();

    fwrite(STDERR, 'ERROR: ' . $mensaje . PHP_EOL);

    exit(1);
}