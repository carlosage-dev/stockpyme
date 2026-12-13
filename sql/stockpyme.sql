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

-- ---------- PRODUCTOS ----------
CREATE TABLE productos (
    id_producto    INT AUTO_INCREMENT PRIMARY KEY,
    codigo         VARCHAR(30) NOT NULL UNIQUE,
    nombre         VARCHAR(150) NOT NULL,
    id_categoria   INT NULL,
    precio_compra  DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio_venta   DECIMAL(10,2) NOT NULL DEFAULT 0,
    stock          INT NOT NULL DEFAULT 0,
    stock_minimo   INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
        ON DELETE SET NULL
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
    CONSTRAINT fk_movimientos_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE RESTRICT,
    CONSTRAINT fk_movimientos_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- CLIENTES ----------
CREATE TABLE clientes (
    id_cliente     INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(150) NOT NULL,
    nif            VARCHAR(15) NOT NULL UNIQUE,
    email          VARCHAR(150) NULL,
    telefono       VARCHAR(20) NULL,
    direccion      VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------- PRESUPUESTOS (cabecera) ----------
CREATE TABLE presupuestos (
    id_presupuesto INT AUTO_INCREMENT PRIMARY KEY,
    numero         VARCHAR(20) NOT NULL UNIQUE,
    id_cliente     INT NOT NULL,
    fecha          DATE NOT NULL,
    estado         ENUM('borrador','enviado','aceptado','rechazado') NOT NULL DEFAULT 'borrador',
    total          DECIMAL(10,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_presupuestos_cliente
        FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------- LINEAS DE PRESUPUESTO ----------
CREATE TABLE lineas_presupuesto (
    id_linea        INT AUTO_INCREMENT PRIMARY KEY,
    id_presupuesto  INT NOT NULL,
    id_producto     INT NOT NULL,
    cantidad        INT NOT NULL CHECK (cantidad > 0),
    precio_unitario DECIMAL(10,2) NOT NULL,
    iva             DECIMAL(4,2) NOT NULL DEFAULT 21.00,
    CONSTRAINT fk_lineas_presupuesto
        FOREIGN KEY (id_presupuesto) REFERENCES presupuestos(id_presupuesto)
        ON DELETE CASCADE,
    CONSTRAINT fk_lineas_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE RESTRICT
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
