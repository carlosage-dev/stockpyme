-- =========================================================
-- StockPyme - SQL parte 3: presupuestos, proveedores y pedidos
-- Se ejecuta UNA VEZ sobre la BD que ya tienes (no borra tus productos ni movimientos)
-- =========================================================
USE stockpyme;

-- ---------- 1. CLIENTES: particulares y empresas ----------
-- El NIF pasa a ser opcional (un particular puede no darlo).
-- Sigue siendo UNIQUE: MySQL permite varios NULL en una columna UNIQUE.
ALTER TABLE clientes
    MODIFY nif VARCHAR(15) NULL,
    ADD tipo ENUM('empresa','particular') NOT NULL DEFAULT 'empresa' AFTER nombre,
    ADD fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- ---------- 2. PROVEEDORES (nueva) ----------
CREATE TABLE proveedores (
    id_proveedor   INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(150) NOT NULL,
    cif            VARCHAR(15) NOT NULL UNIQUE,
    contacto       VARCHAR(100) NULL,          -- persona con la que hablamos
    email          VARCHAR(150) NULL,
    telefono       VARCHAR(20) NULL,
    direccion      VARCHAR(255) NULL,
    fecha_alta     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- 3. PRODUCTOS: proveedor habitual ----------
-- Opcional. Si se borra el proveedor, el producto se queda sin proveedor (SET NULL)
ALTER TABLE productos
    ADD id_proveedor INT NULL AFTER id_categoria,
    ADD CONSTRAINT fk_productos_proveedor
        FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor)
        ON DELETE SET NULL;

-- ---------- 4. PRESUPUESTOS: se rehacen con el diseño nuevo ----------
-- Solo tenían el presupuesto de prueba, así que las borramos y las creamos de nuevo
-- (primero las líneas, porque dependen de la cabecera)
DROP TABLE IF EXISTS lineas_presupuesto;
DROP TABLE IF EXISTS presupuestos;

CREATE TABLE presupuestos (
    id_presupuesto    INT AUTO_INCREMENT PRIMARY KEY,
    anio              SMALLINT NOT NULL,             -- la numeración empieza en 1 cada año
    secuencia         INT NOT NULL,                  -- 1, 2, 3... dentro de ese año
    numero            VARCHAR(20) NOT NULL UNIQUE,   -- lo que se ve: PTTO-0001/2026
    fecha             DATE NOT NULL,
    validez_dias      INT NOT NULL DEFAULT 30,
    estado            ENUM('borrador','enviado','aceptado','rechazado') NOT NULL DEFAULT 'borrador',
    -- Cliente: enlace si está registrado + COPIA de sus datos (la "foto" del documento)
    id_cliente        INT NULL,
    cliente_nombre    VARCHAR(150) NOT NULL,
    cliente_nif       VARCHAR(15) NULL,
    cliente_direccion VARCHAR(255) NULL,
    cliente_email     VARCHAR(150) NULL,
    cliente_telefono  VARCHAR(20) NULL,
    condiciones       TEXT NULL,                     -- forma de pago, plazo de entrega...
    total             DECIMAL(10,2) NOT NULL DEFAULT 0,  -- con IVA, para los listados
    id_usuario        INT NULL,                      -- quién lo hizo
    fecha_creacion    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_presupuestos_numeracion UNIQUE (anio, secuencia),
    CONSTRAINT fk_presupuestos_cliente
        FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
        ON DELETE SET NULL,
    CONSTRAINT fk_presupuestos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lineas_presupuesto (
    id_linea        INT AUTO_INCREMENT PRIMARY KEY,
    id_presupuesto  INT NOT NULL,
    orden           INT NOT NULL,                    -- posición en el documento: 1, 2, 3...
    tipo            ENUM('producto','libre','observacion') NOT NULL,
    id_producto     INT NULL,                        -- solo en las de tipo 'producto'
    -- COPIA de los datos en el momento del presupuesto
    codigo          VARCHAR(30) NULL,
    descripcion     VARCHAR(255) NOT NULL,           -- producto, concepto libre o texto de la observación
    cantidad        DECIMAL(10,2) NULL,              -- decimal para poder poner 2,5 h de mano de obra
    precio_unitario DECIMAL(10,2) NULL,
    descuento       DECIMAL(5,2) NOT NULL DEFAULT 0, -- en %
    iva             DECIMAL(4,2) NOT NULL DEFAULT 21.00,
    CONSTRAINT uq_lineas_presupuesto_orden UNIQUE (id_presupuesto, orden),
    -- Las líneas que no son observación necesitan cantidad y precio.
    -- Ojo: un CHECK que da NULL NO falla, por eso se pone IS NOT NULL de forma explícita
    CONSTRAINT ck_lineas_presupuesto_importe
        CHECK (tipo = 'observacion' OR (cantidad IS NOT NULL AND precio_unitario IS NOT NULL
                                        AND cantidad > 0 AND precio_unitario >= 0)),
    CONSTRAINT ck_lineas_presupuesto_descuento
        CHECK (descuento BETWEEN 0 AND 100),
    CONSTRAINT fk_lineas_presupuesto
        FOREIGN KEY (id_presupuesto) REFERENCES presupuestos(id_presupuesto)
        ON DELETE CASCADE,
    CONSTRAINT fk_lineas_presupuesto_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- 5. PEDIDOS A PROVEEDORES (nuevas) ----------
CREATE TABLE pedidos (
    id_pedido      INT AUTO_INCREMENT PRIMARY KEY,
    anio           SMALLINT NOT NULL,
    secuencia      INT NOT NULL,
    numero         VARCHAR(20) NOT NULL UNIQUE,      -- PED-0001/2026
    fecha          DATE NOT NULL,
    estado         ENUM('borrador','enviado','parcial','recibido','cerrado','cancelado') NOT NULL DEFAULT 'borrador',
    id_proveedor   INT NOT NULL,                     -- siempre a un proveedor registrado
    condiciones    TEXT NULL,
    total          DECIMAL(10,2) NOT NULL DEFAULT 0,
    id_usuario     INT NULL,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_pedidos_numeracion UNIQUE (anio, secuencia),
    CONSTRAINT fk_pedidos_proveedor
        FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor)
        ON DELETE RESTRICT,
    CONSTRAINT fk_pedidos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE lineas_pedido (
    id_linea          INT AUTO_INCREMENT PRIMARY KEY,
    id_pedido         INT NOT NULL,
    orden             INT NOT NULL,
    tipo              ENUM('producto','observacion') NOT NULL,
    id_producto       INT NULL,
    codigo            VARCHAR(30) NULL,
    descripcion       VARCHAR(255) NOT NULL,
    cantidad          INT NULL,                      -- lo que pedimos (entero: va al stock)
    cantidad_recibida INT NOT NULL DEFAULT 0,        -- lo que ha llegado hasta ahora
    precio_unitario   DECIMAL(10,2) NULL,            -- precio de COMPRA
    descuento         DECIMAL(5,2) NOT NULL DEFAULT 0,
    iva               DECIMAL(4,2) NOT NULL DEFAULT 21.00,
    CONSTRAINT uq_lineas_pedido_orden UNIQUE (id_pedido, orden),
    -- Las líneas que no son observación necesitan cantidad y precio.
    -- Ojo: un CHECK que da NULL NO falla, por eso se pone IS NOT NULL de forma explícita
    CONSTRAINT ck_lineas_pedido_importe
        CHECK (tipo = 'observacion' OR (cantidad IS NOT NULL AND precio_unitario IS NOT NULL
                                        AND cantidad > 0 AND precio_unitario >= 0)),
    CONSTRAINT ck_lineas_pedido_recibida
        CHECK (cantidad_recibida >= 0 AND (cantidad IS NULL OR cantidad_recibida <= cantidad)),
    CONSTRAINT ck_lineas_pedido_descuento
        CHECK (descuento BETWEEN 0 AND 100),
    CONSTRAINT fk_lineas_pedido
        FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido)
        ON DELETE CASCADE,
    CONSTRAINT fk_lineas_pedido_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- 6. MOVIMIENTOS: saber de qué pedido viene cada entrada ----------
ALTER TABLE movimientos
    ADD id_pedido INT NULL,
    ADD CONSTRAINT fk_movimientos_pedido
        FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido)
        ON DELETE SET NULL;

-- =========================================================
-- DATOS DE EJEMPLO
-- =========================================================
INSERT INTO clientes (nombre, tipo, nif, email, telefono, direccion) VALUES
('Laura Martín', 'particular', NULL, 'laura.martin@correo.es', '600000003', 'C/ Alcalá 150, 3ºB, Madrid');

INSERT INTO proveedores (nombre, cif, contacto, email, telefono, direccion) VALUES
('Distribuciones Eléctricas Centro S.L.', 'B87654321', 'Marta Ruiz', 'pedidos@decentro.es', '910000010', 'Pol. Ind. Las Arenas, nave 4, Pinto'),
('Iluminación Global S.A.', 'A11223344', 'Javier Soto', 'comercial@ilumglobal.es', '910000020', 'C/ de la Luz 8, Alcobendas');

-- Proveedor habitual de cada producto (por el principio del código)
UPDATE productos SET id_proveedor = 1 WHERE codigo LIKE 'CAB-%' OR codigo LIKE 'PRO-%' OR codigo LIKE 'MEC-%';
UPDATE productos SET id_proveedor = 2 WHERE codigo LIKE 'ILU-%';

-- Un presupuesto de ejemplo: fíjate en el ORDEN y el TIPO de cada línea
-- (las tablas son nuevas, así que este presupuesto tendrá id_presupuesto = 1)
INSERT INTO presupuestos (anio, secuencia, numero, fecha, estado, id_cliente,
                          cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono,
                          condiciones, id_usuario)
VALUES (2026, 1, 'PTTO-0001/2026', '2026-12-16', 'borrador',
        (SELECT id_cliente FROM clientes WHERE nif = 'B12345678'),
        'Instalaciones Pérez S.L.', 'B12345678', 'C/ Mayor 1, Madrid', 'compras@instperez.es', '910000001',
        'Forma de pago: transferencia a 30 días. Plazo de entrega: 3 días laborables.',
        (SELECT MIN(id_usuario) FROM usuarios));

-- Las líneas de producto copian código, nombre y precio de venta de la tabla productos
INSERT INTO lineas_presupuesto (id_presupuesto, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario, descuento)
SELECT 1, 1, 'producto', id_producto, codigo, nombre, 2, precio_venta, 0 FROM productos WHERE codigo = 'CAB-001';

INSERT INTO lineas_presupuesto (id_presupuesto, orden, tipo, descripcion) VALUES
(1, 2, 'observacion', 'Cuadro eléctrico de la planta baja:');

INSERT INTO lineas_presupuesto (id_presupuesto, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario, descuento)
SELECT 1, 3, 'producto', id_producto, codigo, nombre, 4, precio_venta, 10 FROM productos WHERE codigo = 'PRO-001';

INSERT INTO lineas_presupuesto (id_presupuesto, orden, tipo, descripcion, cantidad, precio_unitario) VALUES
(1, 4, 'libre', 'Mano de obra: instalación y conexionado (horas)', 3, 35.00);

-- Un pedido de ejemplo al primer proveedor, enviado y sin recibir todavía
INSERT INTO pedidos (anio, secuencia, numero, fecha, estado, id_proveedor, condiciones, id_usuario)
VALUES (2026, 1, 'PED-0001/2026', '2026-12-16', 'enviado', 1,
        'Entregar en almacén de 8:00 a 14:00.', (SELECT MIN(id_usuario) FROM usuarios));

INSERT INTO lineas_pedido (id_pedido, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario)
SELECT 1, 1, 'producto', id_producto, codigo, nombre, 10, precio_compra FROM productos WHERE codigo = 'CAB-002';

INSERT INTO lineas_pedido (id_pedido, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario)
SELECT 1, 2, 'producto', id_producto, codigo, nombre, 6, precio_compra FROM productos WHERE codigo = 'PRO-002';

INSERT INTO lineas_pedido (id_pedido, orden, tipo, descripcion) VALUES
(1, 3, 'observacion', 'Si no hay stock del diferencial, avisar antes de enviar.');

-- Totales calculados a partir de las líneas (la app hará este mismo cálculo en PHP):
--   importe de cada línea = cantidad x precio - descuento (redondeado a 2 decimales)
--   total = suma de importes + IVA de cada tipo de IVA
UPDATE presupuestos SET total = (
    SELECT SUM(base + ROUND(base * iva / 100, 2))
    FROM (SELECT iva, SUM(ROUND(cantidad * precio_unitario * (1 - descuento / 100), 2)) AS base
          FROM lineas_presupuesto
          WHERE id_presupuesto = 1 AND tipo <> 'observacion'
          GROUP BY iva) AS por_iva
) WHERE id_presupuesto = 1;

UPDATE pedidos SET total = (
    SELECT SUM(base + ROUND(base * iva / 100, 2))
    FROM (SELECT iva, SUM(ROUND(cantidad * precio_unitario * (1 - descuento / 100), 2)) AS base
          FROM lineas_pedido
          WHERE id_pedido = 1 AND tipo <> 'observacion'
          GROUP BY iva) AS por_iva
) WHERE id_pedido = 1;
