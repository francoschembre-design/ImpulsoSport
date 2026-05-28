<?php
require_once __DIR__ . '/db.php';

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function precio($valor) {
    return MONEDA . number_format((float)$valor, 2, '.', ',');
}

function truncar($txt, $max = 80) {
    $txt = (string)$txt;
    return mb_strlen($txt) > $max ? mb_substr($txt, 0, $max) . '…' : $txt;
}

function slugify($texto) {
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $texto = preg_replace('/[áàäâã]/u', 'a', $texto);
    $texto = preg_replace('/[éèëê]/u',  'e', $texto);
    $texto = preg_replace('/[íìïî]/u',  'i', $texto);
    $texto = preg_replace('/[óòöôõ]/u', 'o', $texto);
    $texto = preg_replace('/[úùüû]/u',  'u', $texto);
    $texto = preg_replace('/ñ/u', 'n', $texto);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
    return trim($texto, '-');
}
function slugificar($t) { return slugify($t); }

function _demoLoad(): array {
    static $cache = null;
    if ($cache === null) {
        $f = __DIR__ . '/datos_demo.php';
        $cache = file_exists($f) ? (require $f) : [];
    }
    return $cache;
}

function stockTotal(?PDO $pdo, int $productoId): int {
    global $DEMO_MODE;
    if ($DEMO_MODE) {
        foreach (_demoLoad() as $p) {
            if ((int)$p['id'] === $productoId) {
                return array_sum(array_column($p['variantes'], 'stock'));
            }
        }
        return 0;
    }
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(stock),0) AS total FROM variantes WHERE producto_id = ?');
    $stmt->execute([$productoId]);
    return (int)$stmt->fetchColumn();
}

function obtenerProducto(?PDO $pdo, int $id): ?array {
    global $DEMO_MODE;
    if ($DEMO_MODE) {
        foreach (_demoLoad() as $p) {
            if ((int)$p['id'] === $id) return $p;
        }
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM productos WHERE id = ?');
    $stmt->execute([$id]);
    $r = $stmt->fetch();
    return $r ?: null;
}

function obtenerImagenes(?PDO $pdo, int $productoId): array {
    global $DEMO_MODE;
    if ($DEMO_MODE) {
        $p = obtenerProducto($pdo, $productoId);
        if (!$p) return [];
        $imgs = [];
        if (!empty($p['imagen_principal']))  $imgs[] = ['id' => $productoId*10,   'imagen' => $p['imagen_principal'],  'orden' => 0];
        if (!empty($p['imagen_secundaria'])) $imgs[] = ['id' => $productoId*10+1, 'imagen' => $p['imagen_secundaria'], 'orden' => 1];
        return $imgs;
    }
    $stmt = $pdo->prepare('SELECT id, imagen, orden FROM producto_imagenes WHERE producto_id = ? ORDER BY orden ASC, id ASC');
    $stmt->execute([$productoId]);
    return $stmt->fetchAll();
}

function obtenerVariantes(?PDO $pdo, int $productoId): array {
    global $DEMO_MODE;
    if ($DEMO_MODE) {
        $p = obtenerProducto($pdo, $productoId);
        return $p['variantes'] ?? [];
    }
    $stmt = $pdo->prepare('SELECT * FROM variantes WHERE producto_id = ? ORDER BY FIELD(talla,"S","M","L","XL"), color');
    $stmt->execute([$productoId]);
    return $stmt->fetchAll();
}

function obtenerProductos(?PDO $pdo, bool $soloActivos = true): array {
    global $DEMO_MODE;
    if ($DEMO_MODE) {
        $productos = _demoLoad();
        if ($soloActivos) {
            $productos = array_values(array_filter($productos, fn($p) => !empty($p['activo'])));
        }
    } else {
        $where = $soloActivos ? 'WHERE activo = 1' : '';
        $productos = $pdo->query("SELECT * FROM productos $where ORDER BY destacado DESC, id ASC")->fetchAll();
        foreach ($productos as &$p) {
            $stmt = $pdo->prepare('SELECT * FROM variantes WHERE producto_id = ? ORDER BY FIELD(talla,"S","M","L","XL"), id ASC');
            $stmt->execute([$p['id']]);
            $p['variantes'] = $stmt->fetchAll();
        }
        unset($p);
    }
    foreach ($productos as &$p) {
        $p['stock_total'] = array_sum(array_column($p['variantes'] ?? [], 'stock'));
        $p['agotado']     = $p['stock_total'] == 0;
        $p['tallas']      = array_values(array_unique(array_column($p['variantes'] ?? [], 'talla')));
        $colores = [];
        foreach (($p['variantes'] ?? []) as $v) {
            if (!empty($v['color']) && !isset($colores[$v['color']])) {
                $colores[$v['color']] = $v['color_hex'] ?? '#888';
            }
        }
        $p['colores'] = $colores;
    }
    return $productos;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function generarCSRF(): string { return csrfToken(); }

function csrfCheck(string $token): bool {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}
function verificarCSRF($token): bool { return csrfCheck($token ?? ''); }

/**
 * Convierte un teléfono venezolano local a formato wa.me
 *   0412-7878779 → 584127878779
 */
function whatsappPhone($raw): string {
    $d = preg_replace('/\D+/', '', (string)$raw);
    if ($d === '') return '';
    if (strpos($d, '58') === 0 && strlen($d) >= 12) return $d;
    if (strpos($d, '0') === 0 && strlen($d) >= 11) return '58' . substr($d, 1);
    if (strlen($d) >= 10 && strlen($d) <= 11)      return '58' . $d;
    return '';
}

function generarMensajeWhatsApp(array $items, float $total, array $cliente): string {
    $msg  = "*Nuevo pedido - " . NOMBRE_TIENDA . "*\n\n";
    $msg .= "*Cliente:* " . $cliente['nombre']    . "\n";
    $msg .= "*Telefono:* " . $cliente['telefono'] . "\n";
    $msg .= "*Direccion:* " . $cliente['direccion'] . "\n";
    if (!empty($cliente['notas'])) {
        $msg .= "*Notas:* " . $cliente['notas'] . "\n";
    }
    $msg .= "\n*Productos:*\n";
    foreach ($items as $it) {
        $msg .= "- " . $it['nombre'];
        if (!empty($it['talla'])) $msg .= " | Talla: " . $it['talla'];
        if (!empty($it['color'])) $msg .= " | Color: " . $it['color'];
        $msg .= " x " . $it['cantidad'];
        $msg .= " = " . MONEDA . number_format($it['cantidad'] * $it['precio'], 2) . "\n";
    }
    $msg .= "\n*Total: " . MONEDA . number_format($total, 2) . "*";
    return 'https://wa.me/' . WHATSAPP_NUMERO . '?text=' . urlencode($msg);
}

/**
 * Etiqueta legible de cada categoría deportiva.
 */
function nombreCategoria(string $cat): string {
    $mapa = [
        'futbol' => 'Fútbol',
        'nba'    => 'NBA',
        'mlb'    => 'MLB',
        'f1'     => 'Fórmula 1',
        'general'=> 'General',
    ];
    return $mapa[$cat] ?? ucfirst($cat);
}
