<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Http\HttpError;

final class RegistroOtpService
{
    public function __construct(
        private PDO $db,
        private MailService $mail
    ) {
    }

    private function debug(string $etapa, string $mensaje): void
    {
        $clave = $_ENV['OTP_DEBUG_KEY'] ?? '';
        $recibida = $_SERVER['HTTP_X_OTP_DEBUG_KEY'] ?? '';
        if (is_string($clave) && strlen($clave) >= 32 && is_string($recibida)
            && hash_equals($clave, $recibida) && !headers_sent()) {
            header('Cache-Control: no-store');
            header('X-OTP-' . $etapa . ': ' . $mensaje);
        }
    }

    private function email(mixed $v): string
    {
        $e = is_string($v) ? strtolower(trim($v)) : '';

        if (
            strlen($e) > 254 ||
            !filter_var($e, FILTER_VALIDATE_EMAIL) ||
            substr(strrchr($e, '@'), 1) !==
                strtolower($_ENV['REGISTRO_DOMINIO'] ?? 'leroy.com.mx')
        ) {
            throw new HttpError(
                422,
                'DOMINIO',
                'Utiliza tu correo corporativo.'
            );
        }

        return $e;
    }

    private function q(
        string $sql,
        array $args = []
    ): \PDOStatement {
        $s = $this->db->prepare($sql);
        $s->execute($args);

        return $s;
    }

    private function lock(string $email): array
    {
        $this->q(
            'INSERT INTO registro_otp(email)
             VALUES(?)
             ON DUPLICATE KEY UPDATE email=email',
            [$email]
        );

        return $this->q(
            'SELECT * FROM registro_otp
             WHERE email=?
             FOR UPDATE',
            [$email]
        )->fetch();
    }

    public function solicitar(array $d): array
    {
        $this->debug('Version', 'V5.1.2');
        $this->debug('00', 'Solicitud recibida');
        $e = $this->email($d['email'] ?? null);

        $code = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        $hash = password_hash(
            $code,
            PASSWORD_ARGON2ID
        );

        $now = time();

        $this->db->beginTransaction();

        try {
            $r = $this->lock($e);

            // Tiempo mínimo entre solicitudes.
            if ((int) $r['ultimo_envio'] > $now - 60) {
                throw new HttpError(
                    429,
                    'ESPERA',
                    'Espera 60 segundos antes de reenviar.'
                );
            }

            // Límite de solicitudes por correo.
            $window = (int) $r['ventana'];
            $count = (int) $r['envios'];

            if ($window <= $now - 3600) {
                $window = $now;
                $count = 0;
            }

            if ($count >= 5) {
                throw new HttpError(
                    429,
                    'LIMITE',
                    'Límite de envíos alcanzado. Intenta más tarde.'
                );
            }

            // Límite de solicitudes por IP.
            $ip = hash(
                'sha256',
                $_SERVER['REMOTE_ADDR'] ?? 'local'
            );

            $this->q(
                'INSERT INTO registro_otp_ip(ip,ventana,envios)
                 VALUES(?,?,0)
                 ON DUPLICATE KEY UPDATE ip=ip',
                [$ip, $now]
            );

            $i = $this->q(
                'SELECT ventana,envios
                 FROM registro_otp_ip
                 WHERE ip=?
                 FOR UPDATE',
                [$ip]
            )->fetch();

            $iw = (int) $i['ventana'];
            $ic = (int) $i['envios'];

            if ($iw <= $now - 3600) {
                $iw = $now;
                $ic = 0;
            }

            if ($ic >= 30) {
                throw new HttpError(
                    429,
                    'LIMITE',
                    'Demasiadas solicitudes. Intenta más tarde.'
                );
            }

            $this->q(
                'UPDATE registro_otp_ip
                 SET ventana=?,envios=?
                 WHERE ip=?',
                [$iw, $ic + 1, $ip]
            );

            // Comprobar si el usuario ya existe.
            $exists = $this->q(
                'SELECT id FROM usuarios WHERE email=?',
                [$e]
            )->fetchColumn();

            // Guardar el código protegido mediante hash.
            $this->q(
                'UPDATE registro_otp
                 SET codigo_hash=?,
                     expira=?,
                     intentos=0,
                     ultimo_envio=?,
                     ventana=?,
                     envios=?
                 WHERE email=?',
                [
                    $exists ? null : $hash,
                    $now + 600,
                    $now,
                    $window,
                    $count + 1,
                    $e
                ]
            );

            $this->db->commit();

        } catch (\Throwable $x) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $x;
        }

        // Enviar el código únicamente a usuarios nuevos.
        error_log($exists
            ? "[OTP] Usuario existente. Envío omitido."
            : "[OTP] Usuario nuevo. Iniciando envío.");

        $this->debug('01', 'Solicitud procesada');
        $this->debug('02', $exists ? 'Usuario existente' : 'Usuario nuevo');

        if (!$exists) {

            try {
                $html = '
                <div style="
                    font-family:Arial,sans-serif;
                    color:#222;
                    max-width:600px;
                    margin:auto;
                    border:1px solid #e5e7eb;
                ">

                    <div style="
                        background:#FFD100;
                        padding:24px;
                        text-align:center;
                    ">
                        <h1 style="margin:0;color:#222;">
                            LE ROY
                        </h1>

                        <p style="margin:10px 0 0;">
                            Sistema de Reserva de Lugares
                        </p>
                    </div>

                    <div style="padding:30px;">

                        <h2>Código de verificación</h2>

                        <p>
                            Tu código para crear tu cuenta
                            en el Sistema de Reserva de
                            Lugares es:
                        </p>

                        <div style="
                            background:#f5f5f5;
                            border:1px solid #ddd;
                            border-radius:8px;
                            padding:20px;
                            text-align:center;
                            font-size:32px;
                            font-weight:bold;
                            letter-spacing:6px;
                            margin:25px 0;
                        ">'
                            . $code .
                        '</div>

                        <p>
                            Este código tiene una vigencia
                            de <strong>10 minutos.</strong>
                        </p>

                        <p style="color:#C8102E;">
                            No compartas este código
                            con ninguna persona.
                        </p>

                        <p>
                            Si no solicitaste este registro,
                            puedes ignorar este mensaje.
                        </p>

                    </div>

                    <div style="
                        background:#f5f5f5;
                        padding:20px;
                        font-size:12px;
                        color:#666;
                        text-align:center;
                        border-top:3px solid #C8102E;
                    ">
                        Departamento de Sistemas<br>
                        Le Roy<br>
                        Mensaje automático. No responder.
                    </div>

                </div>';

                $this->mail->enviar(
                    $e,
                    'Le Roy | Código de verificación',
                    $html
                );

            } catch (\Throwable $x) {

                // Diagnóstico sin exponer credenciales.
                $detalle = $x->getMessage();

                $patron = '/^(Error de conexión cURL: \d+'
                    . '|Microsoft HTTP \d+ \([a-zA-Z0-9_.-]+\)'
                    . '|Falta configuración: MS365_[A-Z_]+)$/D';

                if (!preg_match($patron, $detalle)) {
                    $detalle = get_class($x);
                }

                $mensaje = date('Y-m-d H:i:s')
                    . ' | Registro OTP: '
                    . $detalle
                    . ' | Archivo: '
                    . basename($x->getFile())
                    . ' | Linea: '
                    . $x->getLine()
                    . PHP_EOL;

                // Registrar en el log habitual de PHP.
                error_log($mensaje);
                $this->debug('Error', 'Fallo en servicio de correo');

                // Invalidar el código si el envío falla.
                $this->q(
                    'UPDATE registro_otp
                     SET codigo_hash=NULL
                     WHERE email=? AND codigo_hash=?',
                    [$e, $hash]
                );

                throw new HttpError(
                    503,
                    'CORREO',
                    'No fue posible enviar el código. Intenta más tarde.'
                );
            }
        }

        return ['ok' => true];
    }

    public function verificar(
        string $email,
        string $nombre,
        string $password,
        mixed $code
    ): int {

        $e = $this->email($email);

        // Validar formato del código.
        if (
            !is_string($code) ||
            !preg_match('/^[0-9]{6}$/D', $code)
        ) {
            throw new HttpError(
                422,
                'CODIGO',
                'Introduce seis dígitos.'
            );
        }

        $this->db->beginTransaction();

        try {
            $r = $this->lock($e);

            // Comprobar vigencia e intentos disponibles.
            if (
                !$r['codigo_hash'] ||
                (int) $r['expira'] <= time() ||
                (int) $r['intentos'] >= 3
            ) {
                throw new HttpError(
                    403,
                    'CODIGO',
                    'Código vencido o no disponible. Solicita otro.'
                );
            }

            // Validar el código recibido.
            if (!password_verify($code, $r['codigo_hash'])) {

                $this->q(
                    'UPDATE registro_otp
                     SET intentos=intentos+1
                     WHERE email=?',
                    [$e]
                );

                $this->db->commit();

                throw new HttpError(
                    403,
                    'CODIGO',
                    'Código incorrecto. Intentos restantes: '
                    . (2 - (int) $r['intentos'])
                );
            }

            // Crear la cuenta con el rol USUARIO.
            $this->q(
                "INSERT INTO usuarios(email,nombre,hash,rol)
                 VALUES(?,?,?,'USUARIO')",
                [
                    $e,
                    $nombre,
                    password_hash(
                        $password,
                        PASSWORD_ARGON2ID
                    )
                ]
            );

            $id = (int) $this->db->lastInsertId();

            // Invalidar el código utilizado.
            $this->q(
                'UPDATE registro_otp
                 SET codigo_hash=NULL,expira=0
                 WHERE email=?',
                [$e]
            );

            $this->db->commit();

            return $id;

        } catch (\Throwable $x) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $x;
        }
    }
}
