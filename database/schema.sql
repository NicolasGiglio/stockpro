-- =============================================================
--  StockPro - Sistema de gestión de inventario
--  Esquema de base de datos (MySQL / MariaDB)
-- =============================================================

DROP DATABASE IF EXISTS stockpro;
CREATE DATABASE stockpro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE stockpro;

-- -------------------------------------------------------------
--  Usuarios
-- -------------------------------------------------------------
CREATE TABLE usuarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol           ENUM('admin', 'operador') NOT NULL DEFAULT 'operador',
    creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -------------------------------------------------------------
--  Categorías
-- -------------------------------------------------------------
CREATE TABLE categorias (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(80) NOT NULL UNIQUE,
    descripcion VARCHAR(255) NULL
) ENGINE=InnoDB;

-- -------------------------------------------------------------
--  Productos
-- -------------------------------------------------------------
CREATE TABLE productos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku          VARCHAR(30)  NOT NULL UNIQUE,
    nombre       VARCHAR(150) NOT NULL,
    categoria_id INT UNSIGNED NULL,
    precio       DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (precio >= 0),
    stock        INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
    stock_minimo INT NOT NULL DEFAULT 5 CHECK (stock_minimo >= 0),
    activo       TINYINT(1) NOT NULL DEFAULT 1,
    creado_en    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias(id) ON DELETE SET NULL,
    INDEX idx_productos_nombre (nombre)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
--  Movimientos de stock (entradas / salidas)
-- -------------------------------------------------------------
CREATE TABLE movimientos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id INT UNSIGNED NOT NULL,
    usuario_id  INT UNSIGNED NOT NULL,
    tipo        ENUM('entrada', 'salida') NOT NULL,
    cantidad    INT NOT NULL CHECK (cantidad > 0),
    motivo      VARCHAR(255) NULL,
    creado_en   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES productos(id) ON DELETE CASCADE,
    CONSTRAINT fk_mov_usuario  FOREIGN KEY (usuario_id)  REFERENCES usuarios(id),
    INDEX idx_mov_fecha (creado_en)
) ENGINE=InnoDB;

-- -------------------------------------------------------------
--  Vista: valor de inventario por categoría
-- -------------------------------------------------------------
CREATE VIEW v_valor_por_categoria AS
SELECT COALESCE(c.nombre, 'Sin categoría') AS categoria,
       COUNT(p.id)                         AS productos,
       SUM(p.stock)                        AS unidades,
       SUM(p.stock * p.precio)             AS valor
FROM productos p
LEFT JOIN categorias c ON c.id = p.categoria_id
WHERE p.activo = 1
GROUP BY c.id, c.nombre;

-- =============================================================
--  Datos de demostración
-- =============================================================

-- Usuario demo: admin@stockpro.test / admin123
INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES
('Administrador', 'admin@stockpro.test', '$2y$10$LDoQ2d28alDIzMHxbuqBgedSBWtU4LCwdKvofD0mvJkhazBm4agoq', 'admin');

INSERT INTO categorias (nombre, descripcion) VALUES
('Electrónica',  'Dispositivos y accesorios electrónicos'),
('Oficina',      'Insumos y mobiliario de oficina'),
('Herramientas', 'Herramientas manuales y eléctricas'),
('Limpieza',     'Productos de limpieza e higiene');

INSERT INTO productos (sku, nombre, categoria_id, precio, stock, stock_minimo) VALUES
('ELE-001', 'Mouse inalámbrico',            1,  15999.00, 42, 10),
('ELE-002', 'Teclado mecánico',             1,  54999.00,  6, 8),
('ELE-003', 'Monitor 24" Full HD',          1, 189999.00, 12, 5),
('ELE-004', 'Auriculares con micrófono',    1,  23999.00,  3, 6),
('OFI-001', 'Resma A4 500 hojas',           2,   7499.00, 120, 30),
('OFI-002', 'Silla ergonómica',             2, 249999.00,  4, 3),
('OFI-003', 'Lapiceras azules x10',         2,   2999.00, 15, 20),
('HER-001', 'Taladro percutor 700W',        3,  89999.00,  9, 4),
('HER-002', 'Juego de destornilladores',    3,  18999.00, 25, 10),
('LIM-001', 'Detergente 5L',                4,   8999.00, 60, 15),
('LIM-002', 'Alcohol en gel 1L',            4,   4599.00,  2, 12);

INSERT INTO movimientos (producto_id, usuario_id, tipo, cantidad, motivo, creado_en) VALUES
(1, 1, 'entrada', 50, 'Compra a proveedor',  NOW() - INTERVAL 6 DAY),
(1, 1, 'salida',   8, 'Venta mostrador',     NOW() - INTERVAL 5 DAY),
(5, 1, 'entrada', 150,'Reposición mensual',  NOW() - INTERVAL 4 DAY),
(5, 1, 'salida',  30, 'Pedido cliente #1042',NOW() - INTERVAL 3 DAY),
(11,1, 'salida',  10, 'Pedido cliente #1045',NOW() - INTERVAL 2 DAY),
(2, 1, 'salida',   4, 'Venta online',        NOW() - INTERVAL 1 DAY),
(8, 1, 'entrada',  5, 'Compra a proveedor',  NOW());
