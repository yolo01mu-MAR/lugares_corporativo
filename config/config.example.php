
<?php
declare(strict_types=1);

return [

    // BASE DE DATOS
    'DB_HOST'     => '',
    'DB_PORT'     => '3306',
    'DB_NAME'     => '',
    'DB_USER'     => '',
    'DB_PASSWORD' => '',

    // CONFIGURACION DE LA APLICACION
    'APP_ORIGIN'   => '',
    'CORS_ORIGINS' => '',
    'COOKIE_SECURE' => 'true',

    // REGLAS DE NEGOCIO
    'ZONA_HORARIA' => 'America/Mexico_City',
    'HORA_LIBERACION' => '19',
    'RESERVAR_MANANA_ANTES_DE_LIBERACION' => 'false',

    // REGISTRO Y ADMINISTRACION
    'CODIGO_REGISTRO' => '',
    'BOOTSTRAP_ADMIN_EMAIL' => '',
    'BOOTSTRAP_ADMIN_PASSWORD' => '',

    // MICROSOFT 365
    'MS365_TENANT_ID' => '',
    'MS365_CLIENT_ID' => '',
    'MS365_CLIENT_SECRET' => '',
    'MS365_MAILBOX' => '',
    'MS365_MAIL_FROM' => '',
    'MS365_MAIL_NAME' => 'Reserva de Lugares - Le Roy',

    // REGISTRO OTP
    'REGISTRO_DOMINIO' => 'leroy.com.mx',
    'OTP_EXPIRACION_MINUTOS' => '10',
    'OTP_MAX_INTENTOS' => '3',
    'OTP_REENVIO_SEGUNDOS' => '60',

];
