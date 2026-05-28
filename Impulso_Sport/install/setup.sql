-- ESQUEMA · IMPULSO DEPORTES · Tienda + Panel admin
-- Importar UNA SOLA VEZ (phpMyAdmin → Importar, o: mysql -u USER -p impulso_deportes < setup.sql)

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS pedido_items;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS producto_imagenes;
DROP TABLE IF EXISTS variantes;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS admins;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(200) UNIQUE NOT NULL,
  nombre VARCHAR(200) NOT NULL,
  descripcion TEXT,
  precio DECIMAL(10,2) NOT NULL,
  precio_oferta DECIMAL(10,2) DEFAULT NULL,
  categoria VARCHAR(100),
  imagen_principal VARCHAR(300),
  imagen_secundaria VARCHAR(300),
  activo TINYINT(1) DEFAULT 1,
  destacado TINYINT(1) DEFAULT 0,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Variantes: talla × color × stock. El stock vive AQUÍ, no en productos.
CREATE TABLE variantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  talla VARCHAR(20),
  color VARCHAR(50),
  color_hex VARCHAR(10),
  stock INT DEFAULT 0,
  sku VARCHAR(100),
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre_cliente VARCHAR(200),
  telefono VARCHAR(50),
  direccion TEXT,
  total DECIMAL(10,2),
  estado ENUM('pendiente','confirmado','enviado','entregado','cancelado') DEFAULT 'pendiente',
  notas TEXT,
  stock_descontado TINYINT(1) DEFAULT 0,   -- evita doble descuento de inventario
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pedido_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT NOT NULL,
  producto_id INT NOT NULL,
  variante_id INT,                          -- clave para descontar el stock exacto
  nombre_producto VARCHAR(200),
  talla VARCHAR(20),
  color VARCHAR(50),
  personalizacion VARCHAR(120),             -- nombre + dorsal de la camiseta (opcional)
  cantidad INT NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Galería de imágenes (la primera = imagen_principal, sincronizada por el admin)
CREATE TABLE producto_imagenes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  producto_id INT NOT NULL,
  imagen VARCHAR(300) NOT NULL,
  orden INT DEFAULT 0,
  FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(100) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin por defecto · usuario: admin · contraseña: admin
-- IMPORTANTE: cambiar tras instalar. Generar nuevo hash con:
--   php -r "echo password_hash('NuevaClave', PASSWORD_DEFAULT);"
INSERT INTO admins (usuario, password_hash)
VALUES ('admin', '$2y$10$2JncDnLiNaR/qweNW0PX3uxBhtJp7aS9A.WKIv3AS/PSVz8bCE43i');

-- ================= PRODUCTOS INICIALES =================
INSERT INTO productos (id, slug, nombre, descripcion, precio, precio_oferta, categoria, imagen_principal, activo, destacado) VALUES
(1, 'camiseta-real-madrid-local-2025-2026', 'Camiseta Real Madrid - Local (2025/2026)', 'Camiseta oficial réplica del Real Madrid temporada 2025/2026, modelo local. Tela transpirable de alto rendimiento. Personalizá con tu nombre y dorsal favorito.', 30.00, NULL, 'futbol', '/Fotos/real_madrid.jpg', 1, 1),
(2, 'camiseta-barcelona-visitante-2025-2026', 'Camiseta Barcelona - Visitante (2025/2026)', 'Camiseta réplica del FC Barcelona temporada 2025/2026, modelo visitante. Corte atlético y máxima comodidad dentro y fuera de la cancha.', 30.00, 27.00, 'futbol', '/Fotos/barcelona.jpg', 1, 1),
(3, 'jersey-los-angeles-lakers-nba', 'Jersey Los Angeles Lakers (NBA)', 'Jersey oficial estilo NBA de Los Angeles Lakers. Diseño icónico en púrpura y oro. Ideal para fanáticos del baloncesto.', 35.00, NULL, 'nba', '/Fotos/lakers.jpg', 1, 1),
(4, 'camiseta-usa-beisbol-mlb', 'Camiseta USA Béisbol (MLB)', 'Camiseta de béisbol estilo MLB de la selección USA. Material resistente con costuras reforzadas. Lleva el espíritu del béisbol contigo.', 32.00, NULL, 'mlb', '/Fotos/usa.jpg', 1, 0),
(5, 'camiseta-formula-1-racing', 'Camiseta Fórmula 1 Racing', 'Camiseta deportiva inspirada en la Fórmula 1. Estilo racing con tejido ligero y de secado rápido. Velocidad y estilo en una sola prenda.', 40.00, 34.00, 'f1', '/Fotos/f1.jpg', 1, 0);

INSERT INTO producto_imagenes (producto_id, imagen, orden) VALUES
(1, '/Fotos/real_madrid.jpg', 0),
(2, '/Fotos/barcelona.jpg', 0),
(3, '/Fotos/lakers.jpg', 0),
(4, '/Fotos/usa.jpg', 0),
(5, '/Fotos/f1.jpg', 0);

-- Variantes por talla (S, M, L, XL). Las camisetas no manejan color: queda vacío.
INSERT INTO variantes (producto_id, talla, color, color_hex, stock, sku) VALUES
(1, 'S', '', '', 8, 'RM-LOC-S'), (1, 'M', '', '', 12, 'RM-LOC-M'), (1, 'L', '', '', 10, 'RM-LOC-L'), (1, 'XL', '', '', 6, 'RM-LOC-XL'),
(2, 'S', '', '', 10, 'BAR-VIS-S'), (2, 'M', '', '', 9, 'BAR-VIS-M'), (2, 'L', '', '', 14, 'BAR-VIS-L'), (2, 'XL', '', '', 5, 'BAR-VIS-XL'),
(3, 'S', '', '', 6, 'LAK-S'), (3, 'M', '', '', 8, 'LAK-M'), (3, 'L', '', '', 7, 'LAK-L'), (3, 'XL', '', '', 4, 'LAK-XL'),
(4, 'S', '', '', 5, 'USA-S'), (4, 'M', '', '', 7, 'USA-M'), (4, 'L', '', '', 6, 'USA-L'), (4, 'XL', '', '', 3, 'USA-XL'),
(5, 'S', '', '', 4, 'F1-S'), (5, 'M', '', '', 6, 'F1-M'), (5, 'L', '', '', 5, 'F1-L'), (5, 'XL', '', '', 2, 'F1-XL');
