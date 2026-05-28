<?php
// Datos de muestra · se usan SOLO cuando MySQL no está disponible (modo demo).
// Permiten previsualizar la tienda y el panel sin base de datos.
// Las imágenes se mapean desde la carpeta /Fotos del proyecto.

function _tallasDemo(int $base, array $stocks): array {
    $tallas = ['S', 'M', 'L', 'XL'];
    $out = [];
    foreach ($tallas as $i => $t) {
        $out[] = [
            'id'        => $base + $i,
            'talla'     => $t,
            'color'     => '',
            'color_hex' => '',
            'stock'     => $stocks[$i] ?? 0,
        ];
    }
    return $out;
}

return [
    [
        'id' => 1,
        'slug' => 'camiseta-real-madrid-local-2025-2026',
        'nombre' => 'Camiseta Real Madrid - Local (2025/2026)',
        'descripcion' => 'Camiseta oficial réplica del Real Madrid temporada 2025/2026, modelo local. Tela transpirable de alto rendimiento. Personalizá con tu nombre y dorsal favorito.',
        'precio' => 30.00,
        'precio_oferta' => null,
        'categoria' => 'futbol',
        'imagen_principal' => '/Fotos/real_madrid.jpg',
        'imagen_secundaria' => '',
        'activo' => 1,
        'destacado' => 1,
        'variantes' => _tallasDemo(101, [8, 12, 10, 6]),
    ],
    [
        'id' => 2,
        'slug' => 'camiseta-barcelona-visitante-2025-2026',
        'nombre' => 'Camiseta Barcelona - Visitante (2025/2026)',
        'descripcion' => 'Camiseta réplica del FC Barcelona temporada 2025/2026, modelo visitante. Corte atlético y máxima comodidad dentro y fuera de la cancha.',
        'precio' => 30.00,
        'precio_oferta' => 27.00,
        'categoria' => 'futbol',
        'imagen_principal' => '/Fotos/barcelona.jpg',
        'imagen_secundaria' => '',
        'activo' => 1,
        'destacado' => 1,
        'variantes' => _tallasDemo(201, [10, 9, 14, 5]),
    ],
    [
        'id' => 3,
        'slug' => 'jersey-los-angeles-lakers-nba',
        'nombre' => 'Jersey Los Angeles Lakers (NBA)',
        'descripcion' => 'Jersey oficial estilo NBA de Los Angeles Lakers. Diseño icónico en púrpura y oro. Ideal para fanáticos del baloncesto.',
        'precio' => 35.00,
        'precio_oferta' => null,
        'categoria' => 'nba',
        'imagen_principal' => '/Fotos/lakers.jpg',
        'imagen_secundaria' => '',
        'activo' => 1,
        'destacado' => 1,
        'variantes' => _tallasDemo(301, [6, 8, 7, 4]),
    ],
    [
        'id' => 4,
        'slug' => 'camiseta-usa-beisbol-mlb',
        'nombre' => 'Camiseta USA Béisbol (MLB)',
        'descripcion' => 'Camiseta de béisbol estilo MLB de la selección USA. Material resistente con costuras reforzadas. Lleva el espíritu del béisbol contigo.',
        'precio' => 32.00,
        'precio_oferta' => null,
        'categoria' => 'mlb',
        'imagen_principal' => '/Fotos/usa.jpg',
        'imagen_secundaria' => '',
        'activo' => 1,
        'destacado' => 0,
        'variantes' => _tallasDemo(401, [5, 7, 6, 3]),
    ],
    [
        'id' => 5,
        'slug' => 'camiseta-formula-1-racing',
        'nombre' => 'Camiseta Fórmula 1 Racing',
        'descripcion' => 'Camiseta deportiva inspirada en la Fórmula 1. Estilo racing con tejido ligero y de secado rápido. Velocidad y estilo en una sola prenda.',
        'precio' => 40.00,
        'precio_oferta' => 34.00,
        'categoria' => 'f1',
        'imagen_principal' => '/Fotos/f1.jpg',
        'imagen_secundaria' => '',
        'activo' => 1,
        'destacado' => 0,
        'variantes' => _tallasDemo(501, [4, 6, 5, 2]),
    ],
];
