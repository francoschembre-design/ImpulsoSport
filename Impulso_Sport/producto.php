<?php
require_once __DIR__ . '/includes/funciones.php';

$id = (int)($_GET['id'] ?? 0);
$producto = $id ? obtenerProducto($pdo, $id) : null;

if (!$producto || empty($producto['activo'])) {
    http_response_code(404);
    $tituloPagina = 'Producto no encontrado · ' . NOMBRE_TIENDA;
    require __DIR__ . '/includes/header.php';
    echo '<section class="seccion"><div class="contenedor" style="text-align:center;padding:60px 0">';
    echo '<h2 class="titulo-display" style="font-size:46px">Producto no encontrado</h2>';
    echo '<p style="color:var(--gris-tx);margin:14px 0 24px">El producto que buscás no existe o fue retirado.</p>';
    echo '<a href="/" class="btn btn-rojo">Volver a la tienda</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$variantes = obtenerVariantes($pdo, $id);
$tallas = [];
foreach ($variantes as $v) {
    if (empty($v['talla'])) continue;
    $tallas[] = ['id' => (int)$v['id'], 'talla' => $v['talla'], 'stock' => (int)$v['stock']];
}
$stockTotal = array_sum(array_column($tallas, 'stock'));
$agotado = $stockTotal === 0;
$oferta = $producto['precio_oferta'] !== null;
$precioFinal = $oferta ? (float)$producto['precio_oferta'] : (float)$producto['precio'];

$tituloPagina = $producto['nombre'] . ' · ' . NOMBRE_TIENDA;
$catActiva = in_array($producto['categoria'] ?? '', ['futbol','nba','mlb','f1']) ? $producto['categoria'] : '';
require __DIR__ . '/includes/header.php';
?>

<section class="seccion">
  <div class="contenedor">
    <p style="margin-bottom:18px;font-size:13px;color:var(--gris-tx)">
      <a href="/" style="color:var(--rojo);font-weight:600">Inicio</a> /
      <a href="/?cat=<?= e($producto['categoria']) ?>#catalogo" style="color:var(--rojo);font-weight:600"><?= e(nombreCategoria($producto['categoria'])) ?></a> /
      <?= e($producto['nombre']) ?>
    </p>

    <div class="checkout-grid" style="grid-template-columns:1fr 1fr;align-items:start">
      <div class="panel" style="padding:0;overflow:hidden">
        <img src="<?= e($producto['imagen_principal']) ?>" alt="<?= e($producto['nombre']) ?>"
             style="width:100%;aspect-ratio:1/1;object-fit:cover">
      </div>

      <div>
        <span class="card-cat"><?= e(nombreCategoria($producto['categoria'])) ?></span>
        <h2 class="titulo-display" style="font-size:36px;margin:6px 0 12px"><?= e($producto['nombre']) ?></h2>
        <div class="modal-precio">
          <span class="actual"><?= precio($precioFinal) ?></span>
          <?php if ($oferta): ?><span class="tachado"><?= precio($producto['precio']) ?></span><?php endif; ?>
        </div>
        <p class="desc" style="color:var(--gris-tx);margin-bottom:22px"><?= nl2br(e($producto['descripcion'])) ?></p>

        <?php if ($agotado): ?>
          <div class="panel" style="border-color:var(--rojo);text-align:center">
            <strong style="color:var(--rojo);font-size:18px">Producto agotado</strong>
            <p style="color:var(--gris-tx);margin-top:6px">Escríbenos por WhatsApp para consultar disponibilidad.</p>
          </div>
        <?php else: ?>
          <span class="campo-label">Talla</span>
          <div class="tallas" id="pTallas">
            <?php foreach ($tallas as $t): ?>
              <button type="button" class="talla-pill <?= $t['stock']<=0?'agotada':'' ?>"
                      data-talla="<?= e($t['talla']) ?>" data-vid="<?= $t['id'] ?>"
                      <?= $t['stock']<=0?'disabled':'' ?>><?= e($t['talla']) ?></button>
            <?php endforeach; ?>
          </div>
          <div class="aviso-talla" id="pAvisoTalla">⚠️ Selecciona una talla</div>

          <label class="perso-toggle">
            <input type="checkbox" id="pPersoCheck">
            <span>Personalizar con nombre y dorsal</span>
          </label>
          <div class="perso-campos" id="pPersoCampos">
            <input type="text" class="input-txt" id="pPersoNombre" placeholder="Nombre (ej. MBAPPÉ)" maxlength="20">
            <input type="text" class="input-txt" id="pPersoDorsal" placeholder="N° (ej. 9)" maxlength="3" inputmode="numeric">
          </div>

          <span class="campo-label">Cantidad</span>
          <div class="qty-row">
            <div class="qty">
              <button type="button" id="pQtyMenos">−</button>
              <input type="text" id="pQty" value="1" readonly>
              <button type="button" id="pQtyMas">+</button>
            </div>
          </div>

          <button class="btn btn-rojo btn-block" id="pAgregar">Agregar al carrito</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<script>
window.PRODUCTO_ACTUAL = {
  id: <?= (int)$producto['id'] ?>,
  nombre: <?= json_encode($producto['nombre'], JSON_UNESCAPED_UNICODE) ?>,
  imagen: <?= json_encode($producto['imagen_principal']) ?>,
  precio: <?= json_encode($precioFinal) ?>
};
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
