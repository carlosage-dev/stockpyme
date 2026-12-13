-- =========================================
-- StockPyme - Datos de prueba
-- =========================================
USE stockpyme;

INSERT INTO categorias (nombre) VALUES
('Cableado'),
('Iluminación'),
('Protecciones'),
('Mecanismos');

INSERT INTO productos (codigo, nombre, id_categoria, precio_compra, precio_venta, stock, stock_minimo) VALUES
('CAB-001', 'Cable unipolar 2,5mm rollo 100m', 1, 38.50, 55.00, 12, 5),
('CAB-002', 'Cable unipolar 1,5mm rollo 100m', 1, 24.90, 36.00, 3, 5),
('ILU-001', 'Bombilla LED E27 10W', 2, 1.20, 2.95, 140, 50),
('ILU-002', 'Panel LED 60x60 40W', 2, 14.00, 24.50, 8, 10),
('PRO-001', 'Interruptor magnetotérmico 2P 16A', 3, 6.80, 11.90, 25, 10),
('PRO-002', 'Diferencial 2P 40A 30mA', 3, 18.30, 29.90, 4, 6),
('MEC-001', 'Enchufe Schuko blanco', 4, 2.10, 4.20, 60, 20),
('MEC-002', 'Interruptor conmutador blanco', 4, 1.90, 3.80, 15, 20);

INSERT INTO clientes (nombre, nif, email, telefono, direccion) VALUES
('Instalaciones Pérez S.L.', 'B12345678', 'compras@instperez.es', '910000001', 'C/ Mayor 1, Madrid'),
('Electricidad Gómez', '12345678Z', 'gomez@correo.es', '600000002', 'Av. de la Paz 22, Getafe');

INSERT INTO movimientos (id_producto, tipo, cantidad, observaciones) VALUES
(1, 'entrada', 10, 'Pedido proveedor'),
(1, 'salida', 3, 'Venta mostrador'),
(6, 'salida', 2, 'Recuento: faltan 2');

INSERT INTO presupuestos (numero, id_cliente, fecha, estado, total) VALUES
('P-2026-0001', 1, '2026-12-13', 'borrador', 0);

INSERT INTO lineas_presupuesto (id_presupuesto, id_producto, cantidad, precio_unitario, iva) VALUES
(1, 1, 2, 55.00, 21.00),
(1, 5, 4, 11.90, 21.00);