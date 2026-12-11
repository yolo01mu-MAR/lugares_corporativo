<?php

require_once __DIR__ . '/../config/config.php';

$db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($db->connect_errno) {
    die('Error de conexión a la base de datos.');
}

$db->set_charset('utf8mb4');

// Cierre automático al finalizar la ejecución
register_shutdown_function(function () use ($db) {
    if ($db instanceof mysqli) {
        $db->close();
    }
});