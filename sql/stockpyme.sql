-- =========================================
-- StockPyme - Script de creación de la BD
-- =========================================

DROP DATABASE IF EXISTS stockpyme;
CREATE DATABASE stockpyme CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE stockpyme;

-- ---------- USUARIOS ----------
CREATE TABLE usuarios (
    id_usuario     INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(100) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    rol            ENUM('admin','empleado') NOT NULL DEFAULT 'empleado',
    fecha_alta     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- CATEGORIAS ----------
CREATE TABLE categorias (
    id_categoria   INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------- PROVEEDORES ----------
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

-- ---------- PRODUCTOS ----------
CREATE TABLE productos (
    id_producto    INT AUTO_INCREMENT PRIMARY KEY,
    codigo         VARCHAR(30) NOT NULL UNIQUE,
    nombre         VARCHAR(150) NOT NULL,
    id_categoria   INT NULL,
    id_proveedor   INT NULL,                   -- proveedor habitual (opcional)
    precio_compra  DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio_venta   DECIMAL(10,2) NOT NULL DEFAULT 0,
    stock          INT NOT NULL DEFAULT 0,
    stock_minimo   INT NOT NULL DEFAULT 0,
    foto           VARCHAR(40) NULL,           -- nombre del archivo en la carpeta fotos/ (NULL = sin foto)
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
        ON DELETE SET NULL,
    CONSTRAINT fk_productos_proveedor
        FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- CLIENTES (empresas y particulares) ----------
CREATE TABLE clientes (
    id_cliente     INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(150) NOT NULL,
    tipo           ENUM('empresa','particular') NOT NULL DEFAULT 'empresa',
    nif            VARCHAR(15) NULL UNIQUE,    -- opcional: UNIQUE admite varios NULL
    email          VARCHAR(150) NULL,
    telefono       VARCHAR(20) NULL,
    direccion      VARCHAR(255) NULL,
    fecha_alta     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- PRESUPUESTOS (cabecera) ----------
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

-- ---------- LÍNEAS DE PRESUPUESTO ----------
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

-- ---------- PEDIDOS A PROVEEDOR (PC-0001/2026 = Pedido de Compra) ----------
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

-- ---------- LÍNEAS DE PEDIDO A PROVEEDOR ----------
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

-- ---------- PEDIDOS DE CLIENTE (PED-0001/2026) ----------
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

-- ---------- LÍNEAS DE PEDIDO DE CLIENTE ----------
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

-- ---------- FACTURAS (FAC-0001/2026) ----------
-- Se crean desde un pedido de cliente SERVIDO: un pedido = una factura (id_pedido_cliente UNIQUE).
-- Copia los datos del cliente y las líneas del pedido, y guarda la base, el IVA y el total,
-- porque una factura ya emitida no se cambia nunca (ni se borra: la numeración no puede tener huecos).
-- "Vencida" no es un estado guardado: es una factura pendiente cuyo vencimiento ya ha pasado.
CREATE TABLE facturas (
    id_factura        INT AUTO_INCREMENT PRIMARY KEY,
    anio              SMALLINT NOT NULL,
    secuencia         INT NOT NULL,
    numero            VARCHAR(20) NOT NULL UNIQUE,       -- FAC-0001/2026
    fecha             DATE NOT NULL,                     -- fecha de expedición
    vencimiento       DATE NOT NULL,                     -- hasta cuándo tiene el cliente para pagar
    forma_pago        ENUM('transferencia','tarjeta','efectivo','recibo') NOT NULL DEFAULT 'transferencia',
    estado            ENUM('pendiente','cobrada') NOT NULL DEFAULT 'pendiente',
    fecha_cobro       DATE NULL,
    id_pedido_cliente INT NOT NULL UNIQUE,
    -- Cliente: enlace si está registrado + COPIA de sus datos (en una factura el NIF y la dirección son obligatorios)
    id_cliente        INT NULL,
    cliente_nombre    VARCHAR(150) NOT NULL,
    cliente_nif       VARCHAR(15) NOT NULL,
    cliente_direccion VARCHAR(255) NOT NULL,
    cliente_email     VARCHAR(150) NULL,
    cliente_telefono  VARCHAR(20) NULL,
    condiciones       TEXT NULL,
    base              DECIMAL(10,2) NOT NULL,
    cuota_iva         DECIMAL(10,2) NOT NULL,
    total             DECIMAL(10,2) NOT NULL,
    id_usuario        INT NULL,
    fecha_creacion    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_facturas_numeracion UNIQUE (anio, secuencia),
    CONSTRAINT ck_facturas_vencimiento CHECK (vencimiento >= fecha),
    CONSTRAINT ck_facturas_cobro
        CHECK ((estado = 'pendiente' AND fecha_cobro IS NULL) OR (estado = 'cobrada' AND fecha_cobro IS NOT NULL)),
    CONSTRAINT fk_facturas_pedido
        FOREIGN KEY (id_pedido_cliente) REFERENCES pedidos_cliente(id_pedido_cliente)
        ON DELETE RESTRICT,
    CONSTRAINT fk_facturas_cliente
        FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
        ON DELETE SET NULL,
    CONSTRAINT fk_facturas_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- LÍNEAS DE FACTURA ----------
-- Copia de las líneas del pedido (mismas columnas que lineas_pedido_cliente, sin cantidad_servida)
CREATE TABLE lineas_factura (
    id_linea          INT AUTO_INCREMENT PRIMARY KEY,
    id_factura        INT NOT NULL,
    orden             INT NOT NULL,
    tipo              ENUM('producto','libre','observacion') NOT NULL,
    id_producto       INT NULL,
    codigo            VARCHAR(30) NULL,
    descripcion       VARCHAR(255) NOT NULL,
    cantidad          DECIMAL(10,2) NULL,
    precio_unitario   DECIMAL(10,2) NULL,
    descuento         DECIMAL(5,2) NOT NULL DEFAULT 0,
    iva               DECIMAL(4,2) NOT NULL DEFAULT 21.00,
    CONSTRAINT uq_lineas_factura_orden UNIQUE (id_factura, orden),
    CONSTRAINT fk_lineas_factura
        FOREIGN KEY (id_factura) REFERENCES facturas(id_factura)
        ON DELETE CASCADE,
    CONSTRAINT fk_lineas_factura_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- MOVIMIENTOS DE STOCK ----------
CREATE TABLE movimientos (
    id_movimiento  INT AUTO_INCREMENT PRIMARY KEY,
    id_producto    INT NOT NULL,
    tipo           ENUM('entrada','salida') NOT NULL,
    cantidad       INT NOT NULL CHECK (cantidad > 0),
    fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    id_usuario     INT NULL,
    observaciones  VARCHAR(255) NULL,
    id_pedido_proveedor INT NULL,              -- entrada al recibir un pedido de compra
    id_pedido_cliente   INT NULL,              -- salida al servir un pedido de cliente
    CONSTRAINT fk_movimientos_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL,
    CONSTRAINT fk_movimientos_pedido_proveedor
        FOREIGN KEY (id_pedido_proveedor) REFERENCES pedidos_proveedor(id_pedido_proveedor)
        ON DELETE SET NULL,
    CONSTRAINT fk_movimientos_pedido_cliente
        FOREIGN KEY (id_pedido_cliente) REFERENCES pedidos_cliente(id_pedido_cliente)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- REGISTRO DE IMPORTACIONES ----------
CREATE TABLE importaciones (
    id_importacion INT AUTO_INCREMENT PRIMARY KEY,
    nombre_archivo VARCHAR(255) NOT NULL,
    fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    filas_ok       INT NOT NULL DEFAULT 0,
    filas_error    INT NOT NULL DEFAULT 0,
    id_usuario     INT NULL,
    CONSTRAINT fk_importaciones_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL
) ENGINE=InnoDB;
