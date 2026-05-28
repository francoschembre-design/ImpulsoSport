<?php
require __DIR__ . '/_layout.php';

$accion = $_GET['accion'] ?? 'lista';
$id     = (int)($_GET['id'] ?? 0);
$mensaje = '';

// ---------- POST: guardar / actualizar ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarCSRF($_POST['csrf'] ?? '')) die('CSRF inválido');
    if (!empty($DEMO_MODE)) {
        header('Location: /admin/productos.php?ok=' . urlencode('Modo demo: cambios no se guardan.'));
        exit;
    }

    $editar = !empty($_POST['id']);
    $nombre        = trim($_POST['nombre'] ?? '');
    $descripcion   = trim($_POST['descripcion'] ?? '');
    $precio        = (float)($_POST['precio'] ?? 0);
    $ofertaRaw     = $_POST['precio_oferta'] ?? '';
    $precio_oferta = ($ofertaRaw !== '' && (float)$ofertaRaw > 0) ? (float)$ofertaRaw : null;
    $categoria     = trim($_POST['categoria'] ?? 'general');
    $destacado     = !empty($_POST['destacado']) ? 1 : 0;
    $activo        = !empty($_POST['activo']) ? 1 : 0;
    $imagenActual  = $_POST['imagen_actual'] ?? '';
    $imagenPath    = $imagenActual;

    if ($nombre === '' || $precio <= 0) {
        header('Location: /admin/productos.php?ok=' . urlencode('Falta nombre o precio válido'));
        exit;
    }
    if ($precio_oferta !== null && $precio_oferta >= $precio) {
        header('Location: /admin/productos.php?ok=' . urlencode('El precio de oferta debe ser menor que el precio normal'));
        exit;
    }

    $slugBase = slugificar($nombre);
    $slug     = $slugBase;
    $i = 2;
    $checkSlug = $pdo->prepare("SELECT id FROM productos WHERE slug = ? AND id != ?");
    while (true) {
        $checkSlug->execute([$slug, $editar ? (int)$_POST['id'] : 0]);
        if (!$checkSlug->fetch()) break;
        $slug = $slugBase . '-' . $i++;
        if ($i > 100) break;
    }

    $nuevasImagenes = [];
    $extPermitidas  = ['jpg','jpeg','png','webp'];
    $mimePermitidos = ['image/jpeg','image/png','image/webp'];

    if (!empty($_FILES['imagen']['name'])) {
        $files = [];
        if (is_array($_FILES['imagen']['name'])) {
            for ($k = 0; $k < count($_FILES['imagen']['name']); $k++) {
                if ($_FILES['imagen']['error'][$k] !== UPLOAD_ERR_OK) continue;
                $files[] = [
                    'name' => $_FILES['imagen']['name'][$k],
                    'tmp_name' => $_FILES['imagen']['tmp_name'][$k],
                    'size' => $_FILES['imagen']['size'][$k],
                ];
            }
        } elseif ($_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $files[] = [
                'name' => $_FILES['imagen']['name'],
                'tmp_name' => $_FILES['imagen']['tmp_name'],
                'size' => $_FILES['imagen']['size'],
            ];
        }

        foreach ($files as $f) {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $extPermitidas))      continue;
            if ($f['size'] >= 5 * 1024 * 1024)         continue;
            $info = @getimagesize($f['tmp_name']);
            if (!$info || !in_array($info['mime'], $mimePermitidos)) continue;

            $nombreLimpio = preg_replace('/[^a-z0-9.]/i','_', basename($f['name']));
            $dest = '/uploads/productos/' . time() . '_' . mt_rand(100,999) . '_' . $nombreLimpio;
            $destAbs = __DIR__ . '/../' . ltrim($dest, '/');
            if (move_uploaded_file($f['tmp_name'], $destAbs)) {
                $nuevasImagenes[] = $dest;
            }
        }
        if ($imagenPath === '' && !empty($nuevasImagenes)) {
            $imagenPath = $nuevasImagenes[0];
        }
    }

    if ($editar) {
        $pid = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE productos SET nombre=?, slug=?, descripcion=?, precio=?, precio_oferta=?, categoria=?, imagen_principal=?, destacado=?, activo=? WHERE id=?");
        $stmt->execute([$nombre,$slug,$descripcion,$precio,$precio_oferta,$categoria,$imagenPath,$destacado,$activo,$pid]);
        $mensaje = 'Producto actualizado.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO productos (nombre,slug,descripcion,precio,precio_oferta,categoria,imagen_principal,destacado,activo) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$nombre,$slug,$descripcion,$precio,$precio_oferta,$categoria,$imagenPath,$destacado,$activo]);
        $pid = (int)$pdo->lastInsertId();
        $mensaje = 'Producto creado.';
    }

    if (!empty($nuevasImagenes)) {
        $maxOrden = (int)$pdo->query("SELECT COALESCE(MAX(orden),-1) FROM producto_imagenes WHERE producto_id = $pid")->fetchColumn();
        $ins = $pdo->prepare("INSERT INTO producto_imagenes (producto_id, imagen, orden) VALUES (?, ?, ?)");
        foreach ($nuevasImagenes as $i2 => $img) {
            $ins->execute([$pid, $img, $maxOrden + 1 + $i2]);
        }
    }

    $pdo->prepare("UPDATE productos SET imagen_principal = (
        SELECT imagen FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC, id ASC LIMIT 1
    ) WHERE id = ?")->execute([$pid, $pid]);

    header('Location: /admin/productos.php?ok=' . urlencode($mensaje));
    exit;
}

// ---------- BORRAR IMAGEN GALERÍA ----------
if (($_GET['accion'] ?? '') === 'borrar_imagen') {
    if (!verificarCSRF($_GET['csrf'] ?? '')) die('CSRF inválido');
    if (empty($DEMO_MODE)) {
        $imgId = (int)($_GET['img'] ?? 0);
        $stmt = $pdo->prepare("SELECT producto_id, imagen FROM producto_imagenes WHERE id = ?");
        $stmt->execute([$imgId]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare("DELETE FROM producto_imagenes WHERE id = ?")->execute([$imgId]);
            $pdo->prepare("UPDATE productos
                           SET imagen_principal = (SELECT imagen FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC, id ASC LIMIT 1)
                           WHERE id = ? AND imagen_principal = ?")
                ->execute([$row['producto_id'], $row['producto_id'], $row['imagen']]);
            if (strpos($row['imagen'], '/uploads/') === 0) {
                @unlink(__DIR__ . '/../' . ltrim($row['imagen'], '/'));
            }
        }
        header('Location: /admin/productos.php?accion=editar&id=' . ($row['producto_id'] ?? 0));
    } else {
        header('Location: /admin/productos.php?ok=' . urlencode('Modo demo: no se borra.'));
    }
    exit;
}

// ---------- OCULTAR / MOSTRAR ----------
if ($accion === 'desactivar' && $id) {
    if (!verificarCSRF($_GET['csrf'] ?? '')) die('CSRF inválido');
    if (empty($DEMO_MODE)) {
        $pdo->prepare("UPDATE productos SET activo = 1 - activo WHERE id = ?")->execute([$id]);
    }
    header('Location: /admin/productos.php');
    exit;
}

// ---------- BORRAR ----------
if ($accion === 'borrar' && $id) {
    if (!verificarCSRF($_GET['csrf'] ?? '')) die('CSRF inválido');
    if (empty($DEMO_MODE)) {
        $tienePedidos = $pdo->prepare("SELECT COUNT(*) FROM pedido_items WHERE producto_id = ?");
        $tienePedidos->execute([$id]);
        if ((int)$tienePedidos->fetchColumn() > 0) {
            header('Location: /admin/productos.php?ok=' . urlencode('No se puede borrar: el producto tiene pedidos en el historial. Usá "Ocultar".'));
            exit;
        }
        $pdo->prepare("DELETE FROM productos WHERE id = ?")->execute([$id]);
        header('Location: /admin/productos.php?ok=' . urlencode('Producto eliminado.'));
    } else {
        header('Location: /admin/productos.php?ok=' . urlencode('Modo demo: no se borra.'));
    }
    exit;
}

// ---------- FORMULARIO ----------
if ($accion === 'editar' || $accion === 'nuevo') {
    $producto = $accion === 'editar' ? obtenerProducto($pdo, $id) : null;
    render_admin_header($producto ? 'Editar producto' : 'Nuevo producto', 'productos');
    ?>
    <h2><?= $producto ? 'Editar' : 'Nuevo' ?> producto</h2>
    <form method="POST" enctype="multipart/form-data" class="form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <?php if ($producto): ?><input type="hidden" name="id" value="<?= (int)$producto['id'] ?>"><?php endif; ?>
      <input type="hidden" name="imagen_actual" value="<?= e($producto['imagen_principal'] ?? '') ?>">

      <div class="row">
        <div><label>Nombre *</label>
          <input type="text" name="nombre" required value="<?= e($producto['nombre'] ?? '') ?>"></div>
      </div>
      <div class="row">
        <div><label>Descripción</label>
          <textarea name="descripcion" rows="4"><?= e($producto['descripcion'] ?? '') ?></textarea></div>
      </div>
      <div class="row cols-2">
        <div><label>Precio *</label>
          <input type="number" name="precio" step="0.01" min="0" required value="<?= e($producto['precio'] ?? '') ?>"></div>
        <div><label>Precio oferta</label>
          <input type="number" name="precio_oferta" step="0.01" min="0" value="<?= e($producto['precio_oferta'] ?? '') ?>"></div>
      </div>
      <div class="row cols-2">
        <div><label>Categoría</label>
          <select name="categoria">
            <?php $cat = $producto['categoria'] ?? ''; ?>
            <option value="futbol"  <?= $cat==='futbol'?'selected':'' ?>>Fútbol</option>
            <option value="nba"     <?= $cat==='nba'?'selected':'' ?>>NBA</option>
            <option value="mlb"     <?= $cat==='mlb'?'selected':'' ?>>MLB</option>
            <option value="f1"      <?= $cat==='f1'?'selected':'' ?>>Fórmula 1</option>
            <option value="general" <?= $cat==='general'?'selected':'' ?>>General</option>
          </select>
        </div>
        <div style="display:flex;gap:18px;align-items:flex-end">
          <label style="display:flex;gap:6px;align-items:center;text-transform:none;color:var(--a-texto);font-size:13px">
            <input type="checkbox" name="destacado" style="width:auto;min-height:auto" <?= !empty($producto['destacado'])?'checked':'' ?>> Destacado (hero)
          </label>
          <label style="display:flex;gap:6px;align-items:center;text-transform:none;color:var(--a-texto);font-size:13px">
            <input type="checkbox" name="activo" style="width:auto;min-height:auto" <?= !isset($producto['activo']) || $producto['activo']?'checked':'' ?>> Activo
          </label>
        </div>
      </div>
      <div class="row">
        <div>
          <label>Subir fotos (podés seleccionar varias a la vez)</label>
          <input type="file" name="imagen[]" accept="image/*" multiple>
          <small style="display:block;margin-top:6px;color:var(--a-gris);font-size:11px">Formatos: jpg / png / webp · máx 5 MB cada una · se agregan a la galería</small>
        </div>
      </div>

      <?php if ($producto): $imgs = obtenerImagenes($pdo, (int)$producto['id']); if ($imgs): ?>
      <div class="row">
        <div>
          <label>Galería actual (<?= count($imgs) ?> foto<?= count($imgs)===1?'':'s' ?>)</label>
          <small style="display:block;margin-bottom:10px;color:var(--a-gris);font-size:11px">La primera foto es la principal. Tocá la X para eliminar.</small>
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(90px,1fr));gap:10px">
            <?php foreach ($imgs as $i2 => $img): ?>
              <div style="position:relative;border-radius:8px;overflow:hidden;border:2px solid <?= $i2===0 ? 'var(--a-oro)' : 'var(--a-borde)' ?>">
                <img src="<?= e($img['imagen']) ?>" style="width:100%;aspect-ratio:1/1;object-fit:cover;display:block">
                <?php if ($i2 === 0): ?>
                  <span style="position:absolute;top:4px;left:4px;background:var(--a-oro);color:#fff;font-size:9px;padding:2px 6px;border-radius:4px;font-weight:700;letter-spacing:.05em">PRINCIPAL</span>
                <?php endif; ?>
                <a href="/admin/productos.php?accion=borrar_imagen&img=<?= (int)$img['id'] ?>&back=<?= (int)$producto['id'] ?>&csrf=<?= e($csrf) ?>"
                   data-confirm="¿Eliminar esta foto?"
                   style="position:absolute;top:4px;right:4px;background:rgba(230,57,70,.9);color:#fff;width:24px;height:24px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px">×</a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; endif; ?>
      <div style="display:flex;gap:10px;margin-top:20px">
        <button class="btn-a" type="submit">Guardar</button>
        <a class="btn-a outline" href="/admin/productos.php">Cancelar</a>
      </div>
    </form>

    <?php if ($producto): ?>
      <p style="margin-top:24px;color:var(--a-gris);font-size:13px">
        Para editar variantes (tallas, colores y stock) ve a
        <a href="/admin/stock.php?producto=<?= (int)$producto['id'] ?>" style="color:var(--a-oro)">Stock →</a>
      </p>
    <?php endif; ?>
    <?php
    render_admin_footer();
    exit;
}

// ---------- LISTA ----------
if (!empty($DEMO_MODE)) {
    $productos = obtenerProductos($pdo, false);
} else {
    $productos = $pdo->query("SELECT p.*, (SELECT COALESCE(SUM(stock),0) FROM variantes WHERE producto_id=p.id) AS stock_total FROM productos p ORDER BY p.creado_en DESC")->fetchAll();
}
render_admin_header('Productos', 'productos');
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px">
  <h2 style="margin:0">Productos</h2>
  <a href="/admin/productos.php?accion=nuevo" class="btn-a">+ Nuevo</a>
</div>

<?php if (!empty($_GET['ok'])): ?>
  <div style="background:rgba(46,204,113,.15);border:1px solid #2ecc71;color:#2ecc71;padding:10px;border-radius:6px;margin-bottom:14px"><?= e($_GET['ok']) ?></div>
<?php endif; ?>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th></th><th>Nombre</th><th>Precio</th><th>Stock</th><th>Cat.</th><th>Estado</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($productos as $p): ?>
        <tr>
          <td data-label="Foto"><img src="<?= e($p['imagen_principal']) ?>" style="width:50px;height:60px;object-fit:cover;border-radius:6px"></td>
          <td data-label="Producto"><strong><?= e($p['nombre']) ?></strong><br><small style="color:var(--a-gris)"><?= e($p['slug'] ?? '') ?></small></td>
          <td data-label="Precio"><?= precio($p['precio']) ?>
            <?php if (!empty($p['precio_oferta'])): ?><br><small style="color:var(--a-oro)">Oferta: <?= precio($p['precio_oferta']) ?></small><?php endif; ?>
          </td>
          <td data-label="Stock">
            <?php $st = (int)($p['stock_total'] ?? 0); ?>
            <span class="stock-pill <?= $st==0?'rojo':($st<=10?'amber':'verde') ?>"><?= $st ?></span>
          </td>
          <td data-label="Categoría"><?= e($p['categoria'] ?? '') ?><?php if (!empty($p['destacado'])): ?> ⭐<?php endif; ?></td>
          <td data-label="Estado"><?= !empty($p['activo']) ? '<span style="color:#2ecc71">Activo</span>' : '<span style="color:var(--a-gris)">Oculto</span>' ?></td>
          <td style="white-space:nowrap;display:flex;gap:6px;flex-wrap:wrap">
            <a class="btn-a outline" href="/admin/productos.php?accion=editar&id=<?= (int)$p['id'] ?>" style="padding:8px 14px;font-size:12px">Editar</a>
            <a class="btn-a outline" href="/admin/stock.php?producto=<?= (int)$p['id'] ?>" style="padding:8px 14px;font-size:12px">Stock</a>
            <a class="btn-a outline" href="/admin/productos.php?accion=desactivar&id=<?= (int)$p['id'] ?>&csrf=<?= e($csrf) ?>"
               style="padding:8px 14px;font-size:12px;background:#f59e0b;color:#0a0a0a;border:none;box-shadow:none"
               data-confirm="<?= !empty($p['activo']) ? '¿Ocultar este producto?' : '¿Mostrar este producto?' ?>">
               👁️ <?= !empty($p['activo']) ? 'Ocultar' : 'Mostrar' ?>
            </a>
            <a class="btn-a danger" href="/admin/productos.php?accion=borrar&id=<?= (int)$p['id'] ?>&csrf=<?= e($csrf) ?>"
               style="padding:8px 14px;font-size:12px"
               data-confirm="¿Borrar DEFINITIVAMENTE este producto y todas sus variantes?">
               🗑️ Borrar
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_admin_footer(); ?>
