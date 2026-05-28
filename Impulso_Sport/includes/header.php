<?php
require_once __DIR__ . '/funciones.php';
$tituloPagina = $tituloPagina ?? NOMBRE_TIENDA;
$catActiva    = $catActiva ?? '';
$cats = [
  'futbol' => 'Fútbol',
  'nba'    => 'NBA',
  'mlb'    => 'MLB',
  'f1'     => 'Fórmula 1',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0f1115">
<title><?= e($tituloPagina) ?></title>
<meta name="description" content="<?= e(NOMBRE_TIENDA . ' · ' . TAGLINE) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/tienda.css">
</head>
<body>

<header class="navbar">
  <div class="nav-inner">
    <a href="/" class="logo"><span class="bolt">⚡</span>IMPULSO<b>DEPORTES</b></a>

    <button class="nav-toggle" id="navToggle" aria-label="Menú">☰</button>

    <nav class="nav-cats" id="navCats">
      <a href="/" class="<?= $catActiva===''?'active':'' ?>">Todos</a>
      <?php foreach ($cats as $slug => $label): ?>
        <a href="/?cat=<?= e($slug) ?>#catalogo" class="<?= $catActiva===$slug?'active':'' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>

    <div class="nav-search">
      <span class="ico">🔍</span>
      <input type="search" id="buscador" placeholder="Buscar camisetas, equipos...">
    </div>

    <button class="cart-btn" id="cartBtn" aria-label="Carrito">
      🛒<span class="cart-count" id="cartCount" data-n="0"></span>
    </button>
  </div>
</header>
