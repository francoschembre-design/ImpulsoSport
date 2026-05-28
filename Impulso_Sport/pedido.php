<?php
// Endpoint: registra el pedido en la base de datos.
// El mensaje de WhatsApp lo arma el frontend; aquí solo persistimos para el panel admin.
require_once __DIR__ . '/includes/funciones.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'método no permitido']);
    exit;
}

$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data) || empty($data['items']) || !is_array($data['items'])) {
    echo json_encode(['ok' => false, 'error' => 'datos inválidos']);
    exit;
}

$nombre    = trim((string)($data['nombre'] ?? ''));
$telefono  = trim((string)($data['telefono'] ?? ''));
$direccion = trim((string)($data['direccion'] ?? ''));
$entrega   = trim((string)($data['entrega'] ?? ''));
$notas     = trim((string)($data['notas'] ?? ''));

if ($nombre === '' || $telefono === '') {
    echo json_encode(['ok' => false, 'error' => 'faltan datos del cliente']);
    exit;
}

// Notas: incluir método de entrega para que quede registrado
$notasFull = trim('Entrega: ' . $entrega . ($notas !== '' ? ' | ' . $notas : ''));

// En modo demo no hay BD: confirmamos sin guardar (el WhatsApp igual se envía).
if (!empty($DEMO_MODE)) {
    echo json_encode(['ok' => true, 'demo' => true]);
    exit;
}

try {
    $pdo->beginTransaction();

    $total = 0.0;
    // Recalcular total desde la BD (no confiar en el precio que manda el cliente)
    $items = [];
    $stmtVar = $pdo->prepare("SELECT v.id, v.talla, v.color, p.id AS producto_id, p.nombre, p.precio, p.precio_oferta
                              FROM variantes v JOIN productos p ON p.id = v.producto_id
                              WHERE v.id = ? AND p.activo = 1");

    foreach ($data['items'] as $it) {
        $vid = (int)($it['variante_id'] ?? 0);
        $cant = max(1, (int)($it['cantidad'] ?? 1));
        $perso = trim((string)($it['personalizacion'] ?? ''));
        if ($vid <= 0) continue;

        $stmtVar->execute([$vid]);
        $v = $stmtVar->fetch();
        if (!$v) continue;

        $precioUnit = $v['precio_oferta'] !== null ? (float)$v['precio_oferta'] : (float)$v['precio'];
        $total += $precioUnit * $cant;
        $items[] = [
            'producto_id' => (int)$v['producto_id'],
            'variante_id' => $vid,
            'nombre'      => $v['nombre'],
            'talla'       => $v['talla'],
            'color'       => $v['color'],
            'perso'       => $perso !== '' ? mb_substr($perso, 0, 120) : null,
            'cantidad'    => $cant,
            'precio'      => $precioUnit,
        ];
    }

    if (!$items) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'error' => 'no hay items válidos']);
        exit;
    }

    $ins = $pdo->prepare("INSERT INTO pedidos (nombre_cliente, telefono, direccion, total, estado, notas, stock_descontado)
                          VALUES (?,?,?,?, 'pendiente', ?, 0)");
    $ins->execute([$nombre, $telefono, $direccion, $total, $notasFull]);
    $pedidoId = (int)$pdo->lastInsertId();

    $insItem = $pdo->prepare("INSERT INTO pedido_items
        (pedido_id, producto_id, variante_id, nombre_producto, talla, color, personalizacion, cantidad, precio_unitario)
        VALUES (?,?,?,?,?,?,?,?,?)");
    foreach ($items as $it) {
        $insItem->execute([
            $pedidoId, $it['producto_id'], $it['variante_id'], $it['nombre'],
            $it['talla'], $it['color'], $it['perso'], $it['cantidad'], $it['precio'],
        ]);
    }

    $pdo->commit();
    echo json_encode(['ok' => true, 'pedido_id' => $pedidoId]);
} catch (Exception $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['ok' => false, 'error' => 'error al guardar']);
}
