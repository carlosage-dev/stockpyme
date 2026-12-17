# StockPyme

**Gestión de almacén, ventas y compras para pequeñas empresas**, hecha con PHP 8.2 y MySQL, sin framework.

StockPyme sustituye al típico Excel del almacén. Importa ese Excel aunque esté desordenado y lleva el stock al día con cada entrada y salida. Avisa de lo que baja del mínimo y se lo pide al proveedor. También hace presupuestos y pedidos en PDF y muestra informes con gráficos.

Proyecto de portfolio de 2º de DAW. Nace de mi experiencia como técnico comercial de material eléctrico y en reposición de almacén, por eso los datos de ejemplo son de una tienda de material eléctrico.

![Informes de StockPyme](docs/capturas/09-informes.png)

---

## Qué hace

| Módulo | Funciones |
|---|---|
| **Inventario** | Productos con categoría, proveedor habitual, precios, stock y stock mínimo. Buscador, pestañas por categoría y aviso de productos bajo mínimo. |
| **Movimientos** | Entradas y salidas que actualizan el stock al momento (el stock nunca queda en negativo). Historial con filtros por producto, categoría y fechas. |
| **Importar Excel** | Sube un `.xlsx`, `.xls` o `.csv`, detecta la fila de títulos y adivina qué columna es cada dato. Limpia los datos (espacios, precios como `"38,50 €"`, mayúsculas…) y enseña una revisión antes de guardar. Crea los productos nuevos y actualiza los existentes. |
| **Clientes** | Empresas y particulares con validación de DNI / NIE / CIF. Ficha con sus presupuestos y pedidos. |
| **Presupuestos** | Numeración `PTTO-0001/2026` por año. Líneas de producto, líneas libres (mano de obra, portes) y notas intercaladas, descuento por línea, IVA y validez. Estados: borrador → enviado → aceptado / rechazado. **PDF** con logo y datos de la empresa. |
| **Pedidos de clientes** | Se crean desde un presupuesto aceptado o directamente (`PED-0001/2026`). **Servir** saca la mercancía del stock (nunca más de lo que hay), con entregas parciales. **Cancelar** solo si no ha salido nada. |
| **Proveedores y compras** | Pedidos a proveedor (`PC-0001/2026`), que se pueden crear con un clic desde los productos bajo mínimo. **Registrar recepción** con entregas parciales y nº de albarán. **Cerrar con faltas** o **cancelar**. |
| **Informes** | Tarjetas de resumen y 4 gráficos (Chart.js): entradas y salidas por mes, productos que más salen, valor del stock por categoría y presupuestos por estado. |
| **Exportar a Excel** | Inventario (con fórmulas de valor y total) y movimientos entre dos fechas. |

## Capturas

| | |
|---|---|
| ![Login](docs/capturas/01-login.png) **Inicio de sesión** | ![Productos](docs/capturas/02-productos.png) **Inventario** con aviso de bajo mínimo y botón para pedirlo al proveedor |
| ![Movimientos](docs/capturas/03-movimientos.png) **Movimientos**: registrar entradas y salidas | ![Presupuestos](docs/capturas/04-presupuestos.png) **Presupuestos** por estado |
| ![Editor](docs/capturas/05-editor-presupuesto.png) **Editor** de presupuestos y pedidos | ![PDF](docs/capturas/06-pdf-presupuesto.png) **PDF** del presupuesto |
| ![Servir](docs/capturas/07-servir-pedido.png) **Servir un pedido** sin pasarse del stock | ![Recepción](docs/capturas/08-recepcion-proveedor.png) **Recepción** de un pedido a proveedor |

---

## Tecnologías

- **PHP 8.2** sin framework, organizado como MVC: controladores en `app/`, modelo en `app/modelo/` (clase `AccesoDatos` con PDO y patrón Singleton) y vistas en `app/vistas/`.
- **MySQL / MariaDB** (InnoDB, `utf8mb4`): claves ajenas, índices únicos y transacciones.
- **Composer**:
  - [PhpSpreadsheet](https://github.com/PHPOffice/PhpSpreadsheet) para importar y exportar Excel.
  - [Dompdf](https://github.com/dompdf/dompdf) para los PDF.
- **Chart.js 4** para los gráficos. Va guardado en `js/`, así que funciona sin internet.
- **HTML + CSS propios**: variables CSS, Grid y Flexbox, diseño adaptable a móvil, iconos [Lucide](https://lucide.dev) dentro del HTML y fuentes Plus Jakarta Sans y JetBrains Mono.

## Seguridad y buenas prácticas

- Todas las consultas con **sentencias preparadas** de PDO (`prepare` + `bindValue`): nada de concatenar datos del usuario en el SQL.
- Contraseñas guardadas con `password_hash` y comprobadas con `password_verify`. Al iniciar sesión se ejecuta `session_regenerate_id`.
- **Token CSRF** en todos los formularios POST (`random_bytes` + `hash_equals`). Todo lo que cambia datos va por POST, con patrón PRG (redirigir después de guardar).
- Todo lo que se pinta pasa por `htmlspecialchars`, y los datos que van a JavaScript pasan por `json_encode` con `JSON_HEX_TAG`.
- **Transacciones** con `SELECT … FOR UPDATE` donde dos personas podrían chocar:
  - movimientos de stock
  - numeración de documentos
  - pasar un presupuesto a pedido
  - recepciones y entregas

  Los cambios de estado usan `UPDATE … WHERE estado = 'x'` para que no se pisen.
- `config.php` (con la contraseña de la BD) **no se sube** al repositorio. Los Excel subidos se guardan con un nombre aleatorio en `subidas/`, que está protegida con `.htaccess`.

---

## Modelo de datos

![Modelo lógico relacional de StockPyme](docs/modelo-relacional.png)

Esquema relacional. La clave primaria está <ins>subrayada</ins>, las claves ajenas van con `→` y UQ marca los campos únicos.

- **usuarios** (<ins>id_usuario</ins>, nombre, email UQ, password_hash, rol, fecha_alta)
- **categorias** (<ins>id_categoria</ins>, nombre UQ)
- **proveedores** (<ins>id_proveedor</ins>, nombre, cif UQ, contacto, email, telefono, direccion, fecha_alta)
- **productos** (<ins>id_producto</ins>, codigo UQ, nombre, id_categoria → categorias, id_proveedor → proveedores, precio_compra, precio_venta, stock, stock_minimo)
- **clientes** (<ins>id_cliente</ins>, nombre, tipo, nif UQ, email, telefono, direccion, fecha_alta)
- **presupuestos** (<ins>id_presupuesto</ins>, anio, secuencia, numero UQ, fecha, validez_dias, estado, id_cliente → clientes, cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono, condiciones, total, id_usuario → usuarios, fecha_creacion) · UQ (anio, secuencia)
- **lineas_presupuesto** (<ins>id_linea</ins>, id_presupuesto → presupuestos, orden, tipo, id_producto → productos, codigo, descripcion, cantidad, precio_unitario, descuento, iva) · UQ (id_presupuesto, orden)
- **pedidos_cliente** (<ins>id_pedido_cliente</ins>, anio, secuencia, numero UQ, fecha, estado, id_presupuesto → presupuestos UQ, id_cliente → clientes, cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono, condiciones, total, id_usuario → usuarios, fecha_creacion) · UQ (anio, secuencia)
- **lineas_pedido_cliente** (<ins>id_linea</ins>, id_pedido_cliente → pedidos_cliente, orden, tipo, id_producto → productos, codigo, descripcion, cantidad, cantidad_servida, precio_unitario, descuento, iva) · UQ (id_pedido_cliente, orden)
- **pedidos_proveedor** (<ins>id_pedido_proveedor</ins>, anio, secuencia, numero UQ, fecha, estado, id_proveedor → proveedores, condiciones, total, id_usuario → usuarios, fecha_creacion) · UQ (anio, secuencia)
- **lineas_pedido_proveedor** (<ins>id_linea</ins>, id_pedido_proveedor → pedidos_proveedor, orden, tipo, id_producto → productos, codigo, descripcion, cantidad, cantidad_recibida, precio_unitario, descuento, iva) · UQ (id_pedido_proveedor, orden)
- **movimientos** (<ins>id_movimiento</ins>, id_producto → productos, tipo, cantidad, fecha, id_usuario → usuarios, observaciones, id_pedido_proveedor → pedidos_proveedor, id_pedido_cliente → pedidos_cliente)
- **importaciones** (<ins>id_importacion</ins>, nombre_archivo, fecha, filas_ok, filas_error, id_usuario → usuarios)

**Algunas decisiones del diseño:**

- Presupuestos y pedidos **copian los datos del cliente** (`cliente_*`). Si mañana el cliente cambia de dirección, el documento antiguo sigue diciendo lo que se le mandó. También permite hacer un presupuesto a alguien que no está dado de alta.
- Las **líneas** se borran con su documento (`ON DELETE CASCADE`). En cambio, un producto que aparece en pedidos o movimientos **no se puede borrar** (`RESTRICT`), para no perder el historial.
- `pedidos_cliente.id_presupuesto` es **único**: un presupuesto solo puede pasar a pedido una vez (relación 1:1).
- Cada **movimiento** guarda de qué pedido viene (`id_pedido_cliente` / `id_pedido_proveedor`). Así cada pedido tiene su historial de entregas o recepciones.

---

## Instalación (Windows con XAMPP)

**Necesitas:** XAMPP con **PHP 8.2 o superior**, [Composer](https://getcomposer.org) y Git.

1. **Activa las extensiones de PHP.** En el Panel de control de XAMPP, pulsa *Config* en Apache → `PHP (php.ini)`. Busca (Ctrl+F) estas líneas y quítales el `;` del principio:
   ```ini
   extension=gd
   extension=zip
   ```
   Guarda y reinicia Apache.
2. **Descarga el proyecto** en `htdocs` e instala las librerías:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/carlosage-dev/stockpyme.git
   cd stockpyme
   composer install
   ```
3. **Configuración:** copia `config.ejemplo.php` como `config.php` y pon los datos de tu MySQL (en XAMPP, por defecto, usuario `root` sin contraseña).
4. **Base de datos:** en phpMyAdmin → *Importar*, importa en este orden:
   1. `sql/stockpyme.sql`: crea la base de datos y las 13 tablas.
   2. `sql/datos_prueba.sql`: productos, clientes, proveedores y documentos de ejemplo.
   3. *(Opcional)* `sql/datos_informes.sql`: un año de movimientos de ejemplo para que los gráficos tengan datos. No cambia el stock. Para quitarlos: `DELETE FROM movimientos WHERE observaciones LIKE '[Ejemplo]%';`
5. **Crea tu usuario** desde la terminal y responde a las preguntas:
   ```bash
   php scripts/crearAdmin.php
   ```
6. Abre **http://localhost/stockpyme/** (con Apache de XAMPP encendido) e inicia sesión.
   - Sin Apache también funciona: ejecuta `php -S localhost:8000` en la carpeta del proyecto y abre http://localhost:8000.

### En Linux o con PHP 8.1

PhpSpreadsheet 5 necesita PHP 8.2. Si tu PHP es 8.1, instala la rama 3 (es compatible y no tiene fallos de seguridad conocidos) **sin subir el cambio**:

```bash
composer require "phpoffice/phpspreadsheet:^3.10.11" -W
# para volver a la versión del repositorio:  git checkout composer.json composer.lock && composer install
```

Si PHP no conecta con el MySQL de XAMPP (error de *socket*), pon `define("DB_HOST", "127.0.0.1");` en `config.php`.

---

## Estructura del proyecto

```
stockpyme/
├── app/                 controladores (una página = un archivo .php)
│   ├── modelo/          AccesoDatos (PDO), entidades, Importador y LimpiadorDatos
│   ├── vistas/          HTML de cada pantalla, cabecera/pie y piezas comunes
│   ├── documentos.php   lógica común de presupuestos y pedidos (borrador, totales, validación)
│   ├── excel.php        ayudas para exportar a Excel
│   └── empresa.php      datos de la empresa que salen en los PDF
├── css/estilos.css      todo el diseño (variables, componentes, responsive)
├── js/                  Chart.js y los gráficos de Informes
├── img/                 logo
├── sql/                 estructura de la BD y datos de ejemplo
├── scripts/             crearAdmin.php y pruebas desde la terminal
├── ejemplos/            Excel de ejemplo para probar el importador
├── docs/                modelo relacional y capturas
└── subidas/             Excel subidos (no se suben a Git)
```

## Autor

**Carlos Alberto García Espinoza**, estudiante de 2º de DAW (Madrid) · [github.com/carlosage-dev](https://github.com/carlosage-dev)
