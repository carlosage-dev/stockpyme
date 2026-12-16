-- =========================================================
-- StockPyme - SQL parte 4: pedidos de cliente (PED-) y pedidos a proveedor (PC-)
-- Se ejecuta UNA VEZ, después de actualizar_fase6.sql
-- No toca productos, clientes, presupuestos ni movimientos que ya tengas
-- =========================================================
USE stockpyme;

-- ---------- 1. FUERA LAS TABLAS "pedidos" DE LA PARTE 3 ----------
-- Solo tenían el pedido de ejemplo. Podríamos usar RENAME TABLE, pero las claves
-- foráneas y los CHECK conservarían sus nombres antiguos (fk_pedidos_...), y luego
-- chocarían con los de pedidos_cliente. Es más limpio borrarlas y crearlas de nuevo.

-- Primero la columna de movimientos que apuntaba a pedidos (hay que quitar antes su FK)
ALTER TABLE movimientos
    DROP FOREIGN KEY fk_movimientos_pedido,
    DROP COLUMN id_pedido;

DROP TABLE IF EXISTS lineas_pedido;
DROP TABLE IF EXISTS pedidos;

-- ---------- 2. PEDIDOS A PROVEEDOR (PC-0001/2026 = Pedido de Compra) ----------
CREATE TABLE pedidos_proveedor (
    id_pedido_proveedor INT AUTO_INCREMENT PRIMARY KEY,
    anio                SMALLINT NOT NULL,
    secuencia           INT NOT NULL,
    numero              VARCHAR(20) NOT NULL UNIQUE,     -- PC-0001/2026
    fecha               DATE NOT NULL,
    estado              ENUM('borrador','enviado','parcial','recibido','cerrado','cancelado') NOT NULL DEFAULT 'borrador',
    id_proveedor        INT NOT NULL,                    -- siempre a un proveedor registrado
    condiciones         TEXT NULL,
    total               DECIMAL(10,2) NOT NULL DEFAULT 0,
    id_usuario          INT NULL,
    fecha_creacion      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_pedidos_proveedor_numeracion UNIQUE (anio, secuencia),
    CONSTRAINT fk_pedidos_proveedor_proveedor
        FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor)
        ON DELETE RESTRICT,
    CONSTRAINT fk_pedidos_proveedor_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lineas_pedido_proveedor (
    id_linea            INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido_proveedor INT NOT NULL,
    orden               INT NOT NULL,
    tipo                ENUM('producto','observacion') NOT NULL,
    id_producto         INT NULL,
    codigo              VARCHAR(30) NULL,
    descripcion         VARCHAR(255) NOT NULL,
    cantidad            INT NULL,                        -- lo que pedimos (entero: va al stock)
    cantidad_recibida   INT NOT NULL DEFAULT 0,          -- lo que ha llegado hasta ahora
    precio_unitario     DECIMAL(10,2) NULL,              -- precio de COMPRA
    descuento           DECIMAL(5,2) NOT NULL DEFAULT 0,
    iva                 DECIMAL(4,2) NOT NULL DEFAULT 21.00,
    CONSTRAINT uq_lineas_pedido_proveedor_orden UNIQUE (id_pedido_proveedor, orden),
    CONSTRAINT ck_lineas_pedido_proveedor_importe
        CHECK (tipo = 'observacion' OR (cantidad IS NOT NULL AND precio_unitario IS NOT NULL
                                        AND cantidad > 0 AND precio_unitario >= 0)),
    CONSTRAINT ck_lineas_pedido_proveedor_recibida
        CHECK (cantidad_recibida >= 0 AND (cantidad IS NULL OR cantidad_recibida <= cantidad)),
    CONSTRAINT ck_lineas_pedido_proveedor_descuento
        CHECK (descuento BETWEEN 0 AND 100),
    CONSTRAINT fk_lineas_pedido_proveedor
        FOREIGN KEY (id_pedido_proveedor) REFERENCES pedidos_proveedor(id_pedido_proveedor)
        ON DELETE CASCADE,
    CONSTRAINT fk_lineas_pedido_proveedor_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- 3. PEDIDOS DE CLIENTE (PED-0001/2026) ----------
-- Mismo formato que un presupuesto, más:
--   id_presupuesto: de qué presupuesto viene (NULL = pedido directo).
--   Es UNIQUE: un presupuesto solo puede tener UN pedido.
--   Si el pedido se borra, el presupuesto vuelve a poder "Enviarse a pedido".
CREATE TABLE pedidos_cliente (
    id_pedido_cliente INT AUTO_INCREMENT PRIMARY KEY,
    anio              SMALLINT NOT NULL,
    secuencia         INT NOT NULL,
    numero            VARCHAR(20) NOT NULL UNIQUE,       -- PED-0001/2026
    fecha             DATE NOT NULL,
    estado            ENUM('pendiente','parcial','servido','cancelado') NOT NULL DEFAULT 'pendiente',
    id_presupuesto    INT NULL UNIQUE,
    -- Cliente: enlace si está registrado + COPIA de sus datos
    id_cliente        INT NULL,
    cliente_nombre    VARCHAR(150) NOT NULL,
    cliente_nif       VARCHAR(15) NULL,
    cliente_direccion VARCHAR(255) NULL,
    cliente_email     VARCHAR(150) NULL,
    cliente_telefono  VARCHAR(20) NULL,
    condiciones       TEXT NULL,
    total             DECIMAL(10,2) NOT NULL DEFAULT 0,
    id_usuario        INT NULL,
    fecha_creacion    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_pedidos_cliente_numeracion UNIQUE (anio, secuencia),
    CONSTRAINT fk_pedidos_cliente_presupuesto
        FOREIGN KEY (id_presupuesto) REFERENCES presupuestos(id_presupuesto)
        ON DELETE RESTRICT,
    CONSTRAINT fk_pedidos_cliente_cliente
        FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
        ON DELETE SET NULL,
    CONSTRAINT fk_pedidos_cliente_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lineas_pedido_cliente (
    id_linea          INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido_cliente INT NOT NULL,
    orden             INT NOT NULL,
    tipo              ENUM('producto','libre','observacion') NOT NULL,
    id_producto       INT NULL,
    codigo            VARCHAR(30) NULL,
    descripcion       VARCHAR(255) NOT NULL,
    cantidad          DECIMAL(10,2) NULL,
    cantidad_servida  DECIMAL(10,2) NOT NULL DEFAULT 0,  -- preparado para "Servir pedido" (Fase 7)
    precio_unitario   DECIMAL(10,2) NULL,                -- precio de VENTA
    descuento         DECIMAL(5,2) NOT NULL DEFAULT 0,
    iva               DECIMAL(4,2) NOT NULL DEFAULT 21.00,
    CONSTRAINT uq_lineas_pedido_cliente_orden UNIQUE (id_pedido_cliente, orden),
    CONSTRAINT ck_lineas_pedido_cliente_importe
        CHECK (tipo = 'observacion' OR (cantidad IS NOT NULL AND precio_unitario IS NOT NULL
                                        AND cantidad > 0 AND precio_unitario >= 0)),
    CONSTRAINT ck_lineas_pedido_cliente_servida
        CHECK (cantidad_servida >= 0 AND (cantidad IS NULL OR cantidad_servida <= cantidad)),
    CONSTRAINT ck_lineas_pedido_cliente_descuento
        CHECK (descuento BETWEEN 0 AND 100),
    CONSTRAINT fk_lineas_pedido_cliente
        FOREIGN KEY (id_pedido_cliente) REFERENCES pedidos_cliente(id_pedido_cliente)
        ON DELETE CASCADE,
    CONSTRAINT fk_lineas_pedido_cliente_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- 4. MOVIMIENTOS: de qué pedido viene cada entrada o salida ----------
ALTER TABLE movimientos
    ADD id_pedido_proveedor INT NULL,     -- entrada al recibir un pedido de compra
    ADD id_pedido_cliente INT NULL,       -- salida al servir un pedido de cliente
    ADD CONSTRAINT fk_movimientos_pedido_proveedor
        FOREIGN KEY (id_pedido_proveedor) REFERENCES pedidos_proveedor(id_pedido_proveedor)
        ON DELETE SET NULL,
    ADD CONSTRAINT fk_movimientos_pedido_cliente
        FOREIGN KEY (id_pedido_cliente) REFERENCES pedidos_cliente(id_pedido_cliente)
        ON DELETE SET NULL;

-- =========================================================
-- DATOS DE EJEMPLO
-- =========================================================
-- El pedido a proveedor de la parte 3, ahora con número PC-
INSERT INTO pedidos_proveedor (anio, secuencia, numero, fecha, estado, id_proveedor, condiciones, id_usuario)
VALUES (2026, 1, 'PC-0001/2026', '2026-12-16', 'enviado',
        (SELECT MIN(id_proveedor) FROM proveedores),
        'Entregar en almacén de 8:00 a 14:00.', (SELECT MIN(id_usuario) FROM usuarios));

INSERT INTO lineas_pedido_proveedor (id_pedido_proveedor, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario)
SELECT 1, 1, 'producto', id_producto, codigo, nombre, 10, precio_compra FROM productos WHERE codigo = 'CAB-002';

INSERT INTO lineas_pedido_proveedor (id_pedido_proveedor, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario)
SELECT 1, 2, 'producto', id_producto, codigo, nombre, 6, precio_compra FROM productos WHERE codigo = 'PRO-002';

INSERT INTO lineas_pedido_proveedor (id_pedido_proveedor, orden, tipo, descripcion) VALUES
(1, 3, 'observacion', 'Si no hay stock del diferencial, avisar antes de enviar.');

-- Un pedido de cliente DIRECTO (sin presupuesto previo): id_presupuesto queda NULL
INSERT INTO pedidos_cliente (anio, secuencia, numero, fecha, estado, id_presupuesto, id_cliente,
                             cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono,
                             condiciones, id_usuario)
VALUES (2026, 1, 'PED-0001/2026', '2026-12-16', 'pendiente', NULL,
        (SELECT id_cliente FROM clientes WHERE nif = '12345678Z'),
        'Electricidad Gómez', '12345678Z', 'Av. de la Paz 22, Getafe', 'gomez@correo.es', '600000002',
        'Recoge en tienda.', (SELECT MIN(id_usuario) FROM usuarios));

INSERT INTO lineas_pedido_cliente (id_pedido_cliente, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario)
SELECT 1, 1, 'producto', id_producto, codigo, nombre, 20, precio_venta FROM productos WHERE codigo = 'MEC-001';

INSERT INTO lineas_pedido_cliente (id_pedido_cliente, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario)
SELECT 1, 2, 'producto', id_producto, codigo, nombre, 20, precio_venta FROM productos WHERE codigo = 'MEC-002';

INSERT INTO lineas_pedido_cliente (id_pedido_cliente, orden, tipo, descripcion) VALUES
(1, 3, 'observacion', 'Mismo acabado blanco que el pedido anterior.');

-- Totales calculados a partir de las líneas (mismo cálculo que en la parte 3)
UPDATE pedidos_proveedor SET total = (
    SELECT SUM(base + ROUND(base * iva / 100, 2))
    FROM (SELECT iva, SUM(ROUND(cantidad * precio_unitario * (1 - descuento / 100), 2)) AS base
          FROM lineas_pedido_proveedor
          WHERE id_pedido_proveedor = 1 AND tipo <> 'observacion'
          GROUP BY iva) AS por_iva
) WHERE id_pedido_proveedor = 1;

UPDATE pedidos_cliente SET total = (
    SELECT SUM(base + ROUND(base * iva / 100, 2))
    FROM (SELECT iva, SUM(ROUND(cantidad * precio_unitario * (1 - descuento / 100), 2)) AS base
          FROM lineas_pedido_cliente
          WHERE id_pedido_cliente = 1 AND tipo <> 'observacion'
          GROUP BY iva) AS por_iva
) WHERE id_pedido_cliente = 1;
