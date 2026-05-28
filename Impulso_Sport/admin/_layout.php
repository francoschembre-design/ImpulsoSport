<?php
// Helpers para encabezado/footer del admin
// Uso:
//   $activo = 'productos'; render_admin_header('Productos', $activo);
//   ... contenido HTML ...
//   render_admin_footer();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerirLogin();
$csrf = generarCSRF();

function render_admin_header($titulo, $activo = '') {
  global $csrf, $DEMO_MODE;
  $GLOBALS['admin_activo'] = $activo;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0a0a0a">
<meta name="csrf" content="<?= e($csrf) ?>">
<title><?= e($titulo) ?> · Admin <?= e(NOMBRE_TIENDA) ?></title>
<link rel="stylesheet" href="/assets/css/admin.css">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>

<header class="admin-topbar">
  <div class="brand">
    <span class="menu-name"><?= e(NOMBRE_TIENDA) ?> Admin</span>
    <span class="menu-title"><?= e($titulo) ?></span>
  </div>
  <div style="display:flex;gap:8px;align-items:center">
    <a href="/" target="_blank" rel="noopener" class="ver-tienda" title="Abrir tienda">🌐 Ver tienda</a>
    <a href="/admin/logout.php" class="salir">Salir</a>
  </div>
</header>

<div class="admin-layout">
  <aside class="sidebar">
    <h1><?= e(NOMBRE_TIENDA) ?></h1>
    <nav>
      <a href="/admin/dashboard.php" class="<?= $activo==='dashboard'?'active':'' ?>">📊 <span>Dashboard</span></a>
      <a href="/admin/productos.php" class="<?= $activo==='productos'?'active':'' ?>">👕 <span>Productos</span></a>
      <a href="/admin/stock.php"     class="<?= $activo==='stock'?'active':'' ?>">📦 <span>Stock</span></a>
      <a href="/admin/pedidos.php"   class="<?= $activo==='pedidos'?'active':'' ?>">🛒 <span>Pedidos</span></a>
      <a href="/" target="_blank">🌐 <span>Ver tienda</span></a>
    </nav>
    <a href="/admin/logout.php" class="logout">Cerrar sesión</a>
  </aside>
  <main class="main">
    <?php if (!empty($DEMO_MODE)): ?>
      <div class="demo-banner">
        <span>⚠️</span>
        <span><strong>Modo demo</strong> · MySQL no detectado. Los cambios <strong>no se guardan</strong>. Configura <code>includes/db.php</code> con tus credenciales reales.</span>
      </div>
    <?php endif; ?>
<?php
}

function render_admin_footer() {
  $a = $GLOBALS['admin_activo'] ?? '';
?>
  </main>
</div>

<nav class="admin-bottom-nav">
  <a href="/admin/dashboard.php" class="<?= $a==='dashboard'?'active':'' ?>"><span class="ico">📊</span><span>Inicio</span></a>
  <a href="/admin/productos.php" class="<?= $a==='productos'?'active':'' ?>"><span class="ico">👕</span><span>Productos</span></a>
  <a href="/admin/stock.php"     class="<?= $a==='stock'?'active':'' ?>"><span class="ico">📦</span><span>Stock</span></a>
  <a href="/admin/pedidos.php"   class="<?= $a==='pedidos'?'active':'' ?>"><span class="ico">🛒</span><span>Pedidos</span></a>
</nav>

<script src="/assets/js/admin.js"></script>
</body>
</html>
<?php
}
