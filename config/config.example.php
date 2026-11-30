<?php
  date_default_timezone_set('America/Mexico_City');
  define( 'DB_HOST', 'localhost' );          // Set database host
  define( 'DB_USER', 'root' );             // Set database user
  define( 'DB_PASS', '*****' );             // Set database password
  define( 'DB_NAME', 'db_pruebas' );        // Set database name

    // Configuración de aplicación.
    define('APP_NAME', 'Sistema de Salas');
    define('APP_BASE_PATH', '/sistema-salas');
    define('APP_DOMAIN', '');

    // Detectar entorno por dominio.
    $host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');

    // Quitar puerto si existe.
    $host = explode(':', $host)[0];

    define(
        'APP_PRODUCCION',
        $host === ''
    );

    // Generar rutas internas.
    function appUrl(string $ruta = ''): string
    {
        return APP_BASE_PATH . '/' . ltrim($ruta, '/');
    }

    // Generar rutas públicas.
    function appPublicUrl(string $ruta = ''): string
    {
        return APP_DOMAIN . '/' . ltrim($ruta, '/');
    }
?>