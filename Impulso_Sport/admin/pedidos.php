<?php
require __DIR__ . '/_layout.php';

// ---------- AJAX: cambiar estado ----------
if (($_GET['ajax'] ?? '') === 'estado') {
    header('Content-Type: application/json');
    if (!verificarCSRF($_POST['csrf'] ?? '')) { echo json_encode(['ok'=>false,'error'=>'csrf']); exit; }
    if (!empty($DEMO_MODE)) { echo json_encode(['ok'=>true,'demo'=>true]); exit; }

    $id = (int)$_POST['id'];
    $estado = $_POST['estado'] ?? '';
    $validos = ['pendiente','confirmado','enviado','entregado','cancelado'];
    if (!in_array($estado, $validos)) { echo json_encode(['ok'=>false,'error'=>'estado inválido']); exit; }

    // Estado actual del pedido
    $stmt = $pdo->prepare("SELECT stock_descontado FROM pedidos WHERE id = ?");
    $stmt->execute([$id]);
    $yaDescontado = (int)$stmt->fetchColumn() === 1;

    // CANCELAR → si el stock estaba descontado, devolverlo al inventario
    if ($estado === 'cancelado') {
        if ($yaDescontado) {
            try {
                $pdo->beginTransaction();
                $items = $pdo->prepare("SELECT variante_id, cantidad FROM pedido_items WHERE pedido_id = ? AND variante_id IS NOT NULL");
                $items->execute([$id]);
                $upd = $pdo->prepare("UPDATE variantes SET stock = stock + ? WHERE id = ?");
                foreach ($items->fetchAll() as $it) {
                    $upd->execute([(int)$it['cantidad'], (int)$it['variante_id']]);
                }
                $pdo->prepare("UPDATE pedidos SET estado = 'cancelado', stock_descontado = 0 WHERE id = ?")->execute([$id]);
                $pdo->commit();
            } catch (Exception $ex) {
                $pdo->rollBack();
                echo json_encode(['ok'=>false,'error'=>'Error al restaurar stock']); exit;
            }
            echo json_encode(['ok'=>true, 'stock_restaurado'=>true]);
            exit;
        }
        $pdo->prepare("UPDATE pedidos SET estado = 'cancelado' WHERE id = ?")->execute([$id]);
        echo json_encode(['ok'=>true]);
        exit;
    }

    // CONFIRMAR / ENVIAR / ENTREGAR → descontar stock si aún no se descontó
    if (in_array($estado, ['confirmado','enviado','entregado'], true) && !$yaDescontado) {
        try {
            $pdo->beginTransaction();
            $items = $pdo->prepare("SELECT variante_id, cantidad FROM pedido_items WHERE pedido_id = ? AND variante_id IS NOT NULL");
            $items->execute([$id]);
            $upd = $pdo->prepare("UPDATE variantes SET stock = GREATEST(0, stock - ?) WHERE id = ?");
            foreach ($items->fetchAll() as $it) {
                $upd->execute([(int)$it['cantidad'], (int)$it['variante_id']]);
            }
            $pdo->prepare("UPDATE pedidos SET estado = ?, stock_descontado = 1 WHERE id = ?")->execute([$estado, $id]);
            $pdo->commit();
        } catch (Exception $ex) {
            $pdo->rollBack();
            echo json_encode(['ok'=>false,'error'=>'Error al descontar stock']); exit;
        }
        echo json_encode(['ok'=>true, 'stock_descontado'=>true]);
        exit;
    }

    // Cambio de estado sin afectar inventario (ej: volver a pendiente)
    $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id = ?")->execute([$estado, $id]);
    echo json_encode(['ok'=>true]);
    exit;
}

// ---------- MARCAR COMO VENDIDO ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'marcar_vendido') {
    if (!verificarCSRF($_POST['csrf'] ?? '')) die('CSRF inválido');
    if (empty($DEMO_MODE)) {
        $pid = (int)$_POST['id'];
        $stmt = $pdo->prepare("SELECT estado, stock_descontado FROM pedidos WHERE id = ?");
        $stmt->execute([$pid]);
        $row = $stmt->fetch();
        if ($row && empty($row['stock_descontado']) && $row['estado'] !== 'cancelado') {
            try {
                $pdo->beginTransaction();
                $items = $pdo->prepare("SELECT variante_id, cantidad FROM pedido_items WHERE pedido_id = ? AND variante_id IS NOT NULL");
                $items->execute([$pid]);
                $upd = $pdo->prepare("UPDATE variantes SET stock = GREATEST(0, stock - ?) WHERE id = ?");
                foreach ($items->fetchAll() as $it) {
                    $upd->execute([(int)$it['cantidad'], (int)$it['variante_id']]);
                }
                $pdo->prepare("UPDATE pedidos SET estado = 'entregado', stock_descontado = 1 WHERE id = ?")->execute([$pid]);
                $pdo->commit();
            } catch (Exception $ex) {
                $pdo->rollBack();
            }
        }
    }
    header('Location: /admin/pedidos.php?ok=vendido' . (isset($_POST['ver']) ? '&ver=' . (int)$_POST['id'] : ''));
    exit;
}

$verId = (int)($_GET['ver'] ?? 0);

if ($verId) {
    if (!empty($DEMO_MODE)) {
        $pedido = null;
        $items = [];
    } else {
        $p = $pdo->prepare("SELECT * FROM pedidos WHERE id = ?");
        $p->execute([$verId]);
        $pedido = $p->fetch();
        if (!$pedido) { header('Location: /admin/pedidos.php'); exit; }
        $i = $pdo->prepare("SELECT pi.*, pr.nombre FROM pedido_items pi JOIN productos pr ON pr.id = pi.producto_id WHERE pi.pedido_id = ?");
        $i->execute([$verId]);
        $items = $i->fetchAll();
    }

    render_admin_header('Pedido #' . $verId, 'pedidos');
    if (!$pedido):
?>
    <p><a href="/admin/pedidos.php" style="color:var(--a-gris);font-size:13px">← Todos los pedidos</a></p>
    <div class="dash-card">No se encontró el pedido (probablemente porque estás en modo demo).</div>
<?php
    else:
?>
    <p><a href="/admin/pedidos.php" style="color:var(--a-gris);font-size:13px">← Todos los pedidos</a></p>
    <h2>Pedido #<?= (int)$pedido['id'] ?></h2>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:24px">
      <div class="dash-card">
        <h3>Cliente</h3>
        <p style="margin-top:8px"><strong><?= e($pedido['nombre_cliente']) ?></strong></p>
        <p style="color:var(--a-gris);font-size:13px"><?= e($pedido['telefono']) ?></p>
        <p style="color:var(--a-gris);font-size:13px;margin-top:6px"><?= nl2br(e($pedido['direccion'])) ?></p>
        <?php if (!empty($pedido['notas'])): ?>
          <p style="color:var(--a-gris);font-size:13px;margin-top:6px"><em>Notas:</em> <?= nl2br(e($pedido['notas'])) ?></p>
        <?php endif; ?>
        <?php
          $tlfWa = whatsappPhone($pedido['telefono']);
          $msgWa = 'Hola ' . $pedido['nombre_cliente'] . ', te escribo de ' . NOMBRE_TIENDA . ' sobre tu pedido #' . $pedido['id'];
        ?>
        <p style="margin-top:12px">
          <?php if ($tlfWa): ?>
            <a target="_blank" class="btn-a" style="background:#25d366;color:#fff;padding:8px 14px;font-size:12px;box-shadow:0 0 14px rgba(37,211,102,.4)"
               href="https://wa.me/<?= e($tlfWa) ?>?text=<?= urlencode($msgWa) ?>">
              💬 Escribir al cliente
            </a>
          <?php else: ?>
            <span style="color:var(--a-gris);font-size:12px">Sin teléfono válido</span>
          <?php endif; ?>
        </p>
      </div>
      <div class="dash-card">
        <h3>Pedido</h3>
        <p style="margin-top:8px"><strong>Total:</strong> <?= precio($pedido['total']) ?></p>
        <p style="color:var(--a-gris);font-size:13px"><?= e($pedido['creado_en']) ?></p>
        <p style="margin-top:10px"><span class="estado-pill estado-<?= e($pedido['estado']) ?>"><?= e($pedido['estado']) ?></span></p>
        <p style="margin-top:14px">
          <label style="display:block;font-size:11px;color:var(--a-gris);margin-bottom:6px">CAMBIAR ESTADO</label>
          <select class="cambio-estado" data-pedido-id="<?= (int)$pedido['id'] ?>" style="padding:8px;background:var(--a-panel-2);color:#fff;border:1px solid var(--a-borde);border-radius:6px">
            <?php foreach (['pendiente','confirmado','enviado','entregado','cancelado'] as $est): ?>
              <option value="<?= $est ?>" <?= $pedido['estado']===$est?'selected':'' ?>><?= $est ?></option>
            <?php endforeach; ?>
          </select>
        </p>
        <p style="margin-top:14px">
          <?php if (empty($pedido['stock_descontado']) && $pedido['estado'] !== 'cancelado'): ?>
            <form method="POST" onsubmit="return confirm('¿Marcar como vendido? Se descontará del stock.')">
              <input type="hidden" name="accion" value="marcar_vendido">
              <input type="hidden" name="id" value="<?= (int)$pedido['id'] ?>">
              <input type="hidden" name="ver" value="1">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <button type="submit" class="btn-a" style="background:#2ecc71;color:#fff;padding:10px 18px;font-size:13px;box-shadow:0 0 14px rgba(46,204,113,.35)">✓ Marcar como vendido</button>
            </form>
            <small style="display:block;margin-top:6px;color:var(--a-gris)">Descuenta del stock de cada talla/color</small>
          <?php else: ?>
            <span style="color:#2ecc71;font-weight:600">✓ Vendido — stock descontado</span>
          <?php endif; ?>
        </p>
      </div>
    </div>

    <h3 style="font-size:16px;margin-bottom:12px">Productos</h3>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Producto</th><th>Talla</th><th>Personalización</th><th>Cant.</th><th>Precio</th><th>Subtotal</th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td data-label="Producto"><strong><?= e($it['nombre']) ?></strong></td>
              <td data-label="Talla"><?= e($it['talla']) ?></td>
              <td data-label="Personalización"><?= !empty($it['personalizacion']) ? e($it['personalizacion']) : '<span style="color:var(--a-gris)">Lisa</span>' ?></td>
              <td data-label="Cantidad"><?= (int)$it['cantidad'] ?></td>
              <td data-label="Precio"><?= precio($it['precio_unitario']) ?></td>
              <td data-label="Subtotal"><strong style="color:var(--a-oro)"><?= precio($it['precio_unitario']*$it['cantidad']) ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    endif;
    render_admin_footer();
    exit;
}

// ---------- LISTA ----------
$filtro = $_GET['estado'] ?? '';
if (!empty($DEMO_MODE)) {
    $pedidos = [];
} else {
    if ($filtro && in_array($filtro, ['pendiente','confirmado','enviado','entregado','cancelado'])) {
        $where = "WHERE estado = ?"; $args = [$filtro];
    } else {
        $where = "WHERE estado != 'cancelado'"; $args = [];
    }
    $stmt = $pdo->prepare("SELECT * FROM pedidos $where ORDER BY creado_en DESC");
    $stmt->execute($args);
    $pedidos = $stmt->fetchAll();
}

render_admin_header('Pedidos', 'pedidos');
?>
<h2>Pedidos</h2>

<?php if (($_GET['ok'] ?? '') === 'vendido'): ?>
  <div style="background:rgba(46,204,113,.15);border:1px solid #2ecc71;color:#2ecc71;padding:10px;border-radius:6px;margin-bottom:14px">✅ Pedido marcado como vendido. Stock actualizado.</div>
<?php endif; ?>

<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px">
  <a class="btn-a outline" style="padding:6px 12px;font-size:12px" href="/admin/pedidos.php">Todos</a>
  <?php foreach (['pendiente','confirmado','enviado','entregado','cancelado'] as $est): ?>
    <a class="btn-a <?= $filtro===$est?'':'outline' ?>" style="padding:6px 12px;font-size:12px" href="/admin/pedidos.php?estado=<?= $est ?>"><?= $est ?></a>
  <?php endforeach; ?>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>#</th><th>Cliente</th><th>Teléfono</th><th>Total</th><th>Estado</th><th>Fecha</th><th></th></tr></thead>
    <tbody>
      <?php if (!$pedidos): ?>
        <tr><td colspan="7" style="text-align:center;color:var(--a-gris);padding:30px"><?= !empty($DEMO_MODE) ? 'Sin pedidos en modo demo. Configura MySQL para recibir pedidos reales.' : 'Sin pedidos' ?></td></tr>
      <?php endif; ?>
      <?php foreach ($pedidos as $p): ?>
        <tr>
          <td data-label="#"><strong>#<?= (int)$p['id'] ?></strong></td>
          <td data-label="Cliente"><strong><?= e($p['nombre_cliente']) ?></strong></td>
          <td data-label="Teléfono"><?= e($p['telefono']) ?></td>
          <td data-label="Total"><strong style="color:var(--a-oro)"><?= precio($p['total']) ?></strong></td>
          <td data-label="Estado">
            <span style="display:flex;flex-direction:column;gap:6px;align-items:flex-end">
              <select class="cambio-estado" data-pedido-id="<?= (int)$p['id'] ?>" style="padding:6px 10px;background:var(--a-panel-2);color:#fff;border:1px solid var(--a-borde);border-radius:6px;font-size:12px">
                <?php foreach (['pendiente','confirmado','enviado','entregado','cancelado'] as $est): ?>
                  <option value="<?= $est ?>" <?= $p['estado']===$est?'selected':'' ?>><?= $est ?></option>
                <?php endforeach; ?>
              </select>
              <span class="estado-pill estado-<?= e($p['estado']) ?>"><?= e($p['estado']) ?></span>
            </span>
          </td>
          <td data-label="Fecha" style="font-size:12px;color:var(--a-gris)"><?= e($p['creado_en']) ?></td>
          <td style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
            <?php if (empty($p['stock_descontado']) && $p['estado'] !== 'cancelado'): ?>
              <form method="POST" style="flex:1;min-width:120px" onsubmit="return confirm('¿Marcar como vendido? Se descontará del stock.')">
                <input type="hidden" name="accion" value="marcar_vendido">
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <button type="submit" class="btn-a" style="background:#2ecc71;color:#fff;padding:10px 14px;font-size:12px;width:100%;box-shadow:0 0 14px rgba(46,204,113,.35)">✓ Vender</button>
              </form>
            <?php else: ?>
              <span style="font-size:12px;color:#2ecc71;font-weight:600;flex:1">✓ Vendido</span>
            <?php endif; ?>
            <a class="btn-a outline" style="padding:10px 14px;font-size:12px" href="/admin/pedidos.php?ver=<?= (int)$p['id'] ?>">Ver detalle</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_admin_footer(); ?>
