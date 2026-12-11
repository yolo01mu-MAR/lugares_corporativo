
<?php

require_once __DIR__ . '/config/bootstrap.php';

// Si ya inició sesión, enviarlo al inicio.
if (usuarioAutenticado()) {
    header('Location: ' . appUrl('src/views/inicio.php'));
    exit;
}

$error = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    requerirTokenCSRF();

    $correo = trim($_POST['correo'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($correo === '' || $password === '') {

        $error = 'Ingresa tu correo y contraseña.';

    } else {

        $sql = "
            SELECT
                u.ID,
                u.nombre,
                u.correo,
                u.pass,
                u.rol_id,
                r.nombre AS rol_nombre
            FROM usuarios u
            INNER JOIN rol r
                ON r.ID = u.rol_id
            WHERE u.correo = ?
              AND u.status = 1
              AND r.status = 1
            LIMIT 1
        ";

        $stmt = $db->prepare($sql);
        $stmt->bind_param('s', $correo);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $usuario = $resultado->fetch_assoc();

        $stmt->close();

        $accesoValido = false;

        if ($usuario) {

            $hashActual = $usuario['pass'];

            // Detectar si la contraseña ya está cifrada.
            $infoPassword = password_get_info($hashActual);

            $esHash = $infoPassword['algoName'] !== 'unknown';

            if ($esHash) {

                // Validar contraseña cifrada.
                $accesoValido = password_verify(
                    $password,
                    $hashActual
                );

                // Actualizar si necesita un nuevo hash.
                if (
                    $accesoValido &&
                    password_needs_rehash($hashActual, PASSWORD_DEFAULT)
                ) {

                    $nuevoHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $db->prepare("
                        UPDATE usuarios
                        SET pass = ?
                        WHERE ID = ?
                    ");

                    $stmt->bind_param(
                        'si',
                        $nuevoHash,
                        $usuario['ID']
                    );

                    $stmt->execute();
                    $stmt->close();
                }

            } else {

                // Compatibilidad temporal con contraseñas antiguas.
                $accesoValido = hash_equals(
                    (string) $hashActual,
                    (string) $password
                );

                if ($accesoValido) {

                    // Convertir contraseña antigua a hash seguro.
                    $nuevoHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $db->prepare("
                        UPDATE usuarios
                        SET pass = ?
                        WHERE ID = ?
                    ");

                    $stmt->bind_param(
                        'si',
                        $nuevoHash,
                        $usuario['ID']
                    );

                    $stmt->execute();
                    $stmt->close();
                }
            }
        }

        // Validar acceso.
        if ($usuario && $accesoValido) {

            // Regenerar identificador de sesión.
            session_regenerate_id(true);

            // Guardar información del usuario.
            $_SESSION['usuario'] = [
                'ID'         => (int) $usuario['ID'],
                'nombre'     => $usuario['nombre'],
                'correo'     => $usuario['correo'],
                'rol_id'     => (int) $usuario['rol_id'],
                'rol_nombre' => $usuario['rol_nombre']
            ];

            // Renovar token CSRF.
            unset($_SESSION['csrf_token']);
            generarTokenCSRF();

            // Entrar al sistema.
            header('Location: ' . appUrl('src/views/inicio.php'));
            exit;

        } else {

            $error = 'Correo o contraseña incorrectos.';
        }
    }
}

// Token para el formulario.
$csrfToken = generarTokenCSRF();

// Cargar interfaz.
require __DIR__ . '/src/views/login.php';
