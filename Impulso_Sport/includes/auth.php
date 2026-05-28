<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['admin_id'])) {
    if (isset($_SESSION['ultima_actividad']) &&
        (time() - $_SESSION['ultima_actividad']) > SESION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: /admin/login.php?expired=1');
        exit;
    }
    $_SESSION['ultima_actividad'] = time();
}

function requerirLogin(): void {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
}
function requireAdmin(): void { requerirLogin(); }
