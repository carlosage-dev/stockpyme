-- =========================================================
-- StockPyme - SQL Fase 10: fotos de producto y facturas
-- Se ejecuta UNA VEZ sobre la BD que ya tienes (no borra nada).
-- Si instalas desde cero con sql/stockpyme.sql NO hace falta: ya lo lleva.
-- =========================================================
USE stockpyme;

-- ---------- 1. PRODUCTOS: foto ----------
-- Solo se guarda el NOMBRE del archivo (la imagen va en la carpeta fotos/)
ALTER TABLE productos
    ADD foto VARCHAR(40) NULL AFTER stock_minimo;

-- ---------- 2. FACTURAS (FAC-0001/2026) ----------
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

-- ---------- 3. LÍNEAS DE FACTURA ----------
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
