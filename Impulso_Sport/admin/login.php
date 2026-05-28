<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: /admin/dashboard.php');
    exit;
}

$error = '';
$expired = isset($_GET['expired']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';
    $admin = null;

    if (!empty($DEMO_MODE)) {
        // Credenciales de modo demo (sin BD). Cambiar por las del proyecto.
        if ($usuario === 'admin' && $password === 'admin') {
            $admin = ['id' => 1, 'usuario' => 'admin'];
        }
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE usuario = ? LIMIT 1");
        $stmt->execute([$usuario]);
        $row = $stmt->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            $admin = $row;
        }
    }

    if ($admin) {
        session_regenerate_id(true);
        $_SESSION['admin_id']         = (int)$admin['id'];
        $_SESSION['admin_usuario']    = $admin['usuario'];
        $_SESSION['ultima_actividad'] = time();
        header('Location: /admin/dashboard.php');
        exit;
    }
    $error = 'Usuario o contraseña incorrectos';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin · <?= e(NOMBRE_TIENDA) ?></title>
<link rel="stylesheet" href="/assets/css/admin.css">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <h1><?= e(NOMBRE_TIENDA) ?></h1>
    <p>Panel administrativo</p>

    <?php if ($expired): ?>
      <div class="login-error">Tu sesión expiró por inactividad.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="login-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($DEMO_MODE)): ?>
      <div class="login-info">Modo demo: usuario <strong>admin</strong> · contraseña <strong>admin</strong></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form" style="background:transparent;border:none;padding:0">
        <div class="row">
          <div>
            <label>Usuario</label>
            <input type="text" name="usuario" required autofocus>
          </div>
        </div>
        <div class="row">
          <div>
            <label>Contraseña</label>
            <input type="password" name="password" required>
          </div>
        </div>
        <button type="submit" class="btn-a" style="width:100%;padding:12px">ENTRAR</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
