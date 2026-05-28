<?php
require_once __DIR__ . '/includes/funciones.php';

$catFiltro = $_GET['cat'] ?? '';
$productos = obtenerProductos($pdo, true);

// Datos para el modal de opciones (JS)
$productosJs = [];
foreach ($productos as $p) {
    $tallas = [];
    foreach (($p['variantes'] ?? []) as $v) {
        if (empty($v['talla'])) continue;
        $tallas[] = ['id' => (int)$v['id'], 'talla' => $v['talla'], 'stock' => (int)$v['stock']];
    }
    $productosJs[(int)$p['id']] = [
        'id'        => (int)$p['id'],
        'nombre'    => $p['nombre'],
        'categoria' => nombreCategoria($p['categoria'] ?? ''),
        'descripcion' => $p['descripcion'] ?? '',
        'precio'    => (float)$p['precio'],
        'oferta'    => $p['precio_oferta'] !== null ? (float)$p['precio_oferta'] : null,
        'imagen'    => $p['imagen_principal'],
        'tallas'    => $tallas,
        'agotado'   => !empty($p['agotado']),
    ];
}

$tituloPagina = NOMBRE_TIENDA . ' · ' . TAGLINE;
$catActiva = in_array($catFiltro, ['futbol','nba','mlb','f1']) ? $catFiltro : '';
require __DIR__ . '/includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-inner">
    <span class="kicker">⚡ Temporada 2025 / 2026</span>
    <h1>Lleva tu pasión<br>al <span class="rojo">siguiente nivel</span></h1>
    <p>Camisetas de fútbol de clubes y selecciones, jerseys NBA, MLB y ropa deportiva. Personalizá con tu nombre y dorsal.</p>
    <div class="hero-btns">
      <a href="#catalogo" class="btn btn-rojo">Ver colección</a>
      <a href="/?cat=futbol#catalogo" class="btn btn-ghost">Camisetas de fútbol</a>
    </div>
  </div>
</section>

<!-- BENEFICIOS -->
<section class="beneficios">
  <div class="beneficios-inner">
    <div class="beneficio"><span class="ico">🚚</span><div><b>Envíos a toda Venezuela</b><span>Encomienda nacional</span></div></div>
    <div class="beneficio"><span class="ico">✍️</span><div><b>Personalización</b><span>Tu nombre y dorsal</span></div></div>
    <div class="beneficio"><span class="ico">🏆</span><div><b>Calidad premium</b><span>Réplicas AAA</span></div></div>
    <div class="beneficio"><span class="ico">💬</span><div><b>Pedido por WhatsApp</b><span>Atención directa</span></div></div>
  </div>
</section>

<!-- CATÁLOGO -->
<section class="seccion" id="catalogo">
  <div class="contenedor">
    <div class="seccion-head">
      <h2>Nuestra <span class="rojo">colección</span></h2>
      <span class="sub" id="contadorProductos"></span>
    </div>

    <div class="filtros" id="filtros">
      <button class="filtro-chip <?= $catActiva===''?'active':'' ?>" data-cat="">Todos</button>
      <button class="filtro-chip <?= $catActiva==='futbol'?'active':'' ?>" data-cat="futbol">Fútbol</button>
      <button class="filtro-chip <?= $catActiva==='nba'?'active':'' ?>" data-cat="nba">NBA</button>
      <button class="filtro-chip <?= $catActiva==='mlb'?'active':'' ?>" data-cat="mlb">MLB</button>
      <button class="filtro-chip <?= $catActiva==='f1'?'active':'' ?>" data-cat="f1">Fórmula 1</button>
    </div>

    <div class="grid-productos" id="gridProductos">
      <?php foreach ($productos as $p):
        $oferta = $p['precio_oferta'] !== null;
        $agotado = !empty($p['agotado']);
      ?>
        <article class="card producto-item"
                 data-id="<?= (int)$p['id'] ?>"
                 data-cat="<?= e($p['categoria'] ?? '') ?>"
                 data-nombre="<?= e(mb_strtolower($p['nombre'])) ?>">
          <a href="/producto.php?id=<?= (int)$p['id'] ?>" class="card-img">
            <?php if ($oferta && !$agotado): ?><span class="card-badge oferta">Oferta</span>
            <?php elseif (!empty($p['destacado'])): ?><span class="card-badge">Destacado</span><?php endif; ?>
            <img src="<?= e($p['imagen_principal']) ?>" alt="<?= e($p['nombre']) ?>" loading="lazy">
            <?php if ($agotado): ?><span class="card-agotado">AGOTADO</span><?php endif; ?>
          </a>
          <div class="card-body">
            <span class="card-cat"><?= e(nombreCategoria($p['categoria'] ?? '')) ?></span>
            <a href="/producto.php?id=<?= (int)$p['id'] ?>" class="card-nombre"><?= e($p['nombre']) ?></a>
            <div class="card-precio">
              <?php if ($oferta): ?>
                <span class="actual"><?= precio($p['precio_oferta']) ?></span>
                <span class="tachado"><?= precio($p['precio']) ?></span>
              <?php else: ?>
                <span class="actual"><?= precio($p['precio']) ?></span>
              <?php endif; ?>
            </div>
            <?php if ($agotado): ?>
              <button class="btn btn-claro" disabled>Agotado</button>
            <?php else: ?>
              <button class="btn btn-rojo abrir-opciones" data-id="<?= (int)$p['id'] ?>">Seleccionar opciones</button>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
      <p class="sin-resultados" id="sinResultados" style="display:none">No encontramos productos con esos filtros. 🔍</p>
    </div>
  </div>
</section>

<script>window.IMPULSO_PRODUCTOS = <?= json_encode($productosJs, JSON_UNESCAPED_UNICODE) ?>;</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
