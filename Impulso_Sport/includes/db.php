<?php
// CONEXIÓN A LA BASE DE DATOS · editar credenciales por proyecto

define('DB_HOST',     'localhost');
define('DB_NAME',     'impulso_deportes');
define('DB_USER',     'root');
define('DB_PASSWORD', '');

// Modo demo: si MySQL no conecta, el sitio corre con datos de muestra (no se guardan cambios).
// Útil para previsualizar sin base de datos. En producción, configurá credenciales reales.
$pdo = null;
$DEMO_MODE = false;
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ]
    );
} catch (PDOException $e) {
    $DEMO_MODE = true;
}

require_once __DIR__ . '/config.php';
