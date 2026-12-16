-- =========================================
-- StockPyme - Datos de prueba
-- (para una instalación nueva: ejecutar después de stockpyme.sql)
-- =========================================
USE stockpyme;

INSERT INTO categorias (nombre) VALUES
('Cableado'),
('Iluminación'),
('Protecciones'),
('Mecanismos');

INSERT INTO proveedores (nombre, cif, contacto, email, telefono, direccion) VALUES
('Distribuciones Eléctricas Centro S.L.', 'B87654321', 'Marta Ruiz', 'pedidos@decentro.es', '910000010', 'Pol. Ind. Las Arenas, nave 4, Pinto'),
('Iluminación Global S.A.', 'A11223344', 'Javier Soto', 'comercial@ilumglobal.es', '910000020', 'C/ de la Luz 8, Alcobendas');

INSERT INTO productos (codigo, nombre, id_categoria, id_proveedor, precio_compra, precio_venta, stock, stock_minimo) VALUES
('CAB-001', 'Cable unipolar 2,5mm rollo 100m', 1, 1, 38.50, 55.00, 12, 5),
('CAB-002', 'Cable unipolar 1,5mm rollo 100m', 1, 1, 24.90, 36.00, 3, 5),
('ILU-001', 'Bombilla LED E27 10W', 2, 2, 1.20, 2.95, 140, 50),
('ILU-002', 'Panel LED 60x60 40W', 2, 2, 14.00, 24.50, 8, 10),
('PRO-001', 'Interruptor magnetotérmico 2P 16A', 3, 1, 6.80, 11.90, 25, 10),
('PRO-002', 'Diferencial 2P 40A 30mA', 3, 1, 18.30, 29.90, 4, 6),
('MEC-001', 'Enchufe Schuko blanco', 4, 1, 2.10, 4.20, 60, 20),
('MEC-002', 'Interruptor conmutador blanco', 4, 1, 1.90, 3.80, 15, 20);

INSERT INTO clientes (nombre, tipo, nif, email, telefono, direccion) VALUES
('Instalaciones Pérez S.L.', 'empresa', 'B12345678', 'compras@instperez.es', '910000001', 'C/ Mayor 1, Madrid'),
('Electricidad Gómez', 'empresa', '12345678Z', 'gomez@correo.es', '600000002', 'Av. de la Paz 22, Getafe'),
('Laura Martín', 'particular', NULL, 'laura.martin@correo.es', '600000003', 'C/ Alcalá 150, 3ºB, Madrid');

INSERT INTO movimientos (id_producto, tipo, cantidad, observaciones) VALUES
(1, 'entrada', 10, 'Pedido proveedor'),
(1, 'salida', 3, 'Venta mostrador'),
(6, 'salida', 2, 'Recuento: faltan 2');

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

-- Un pedido a proveedor (PC- = Pedido de Compra), enviado y sin recibir todavía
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
