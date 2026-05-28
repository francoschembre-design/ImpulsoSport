<?php
// Punto de entrada del panel: redirige según haya o no sesión activa.
require_once __DIR__ . '/../includes/auth.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: /admin/dashboard.php');
} else {
    header('Location: /admin/login.php');
}
exit;
