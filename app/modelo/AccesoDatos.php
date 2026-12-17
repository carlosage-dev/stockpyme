<?php
require_once __DIR__ . "/../../config.php";
require_once __DIR__ . "/Producto.php";
require_once __DIR__ . "/Categoria.php";
require_once __DIR__ . "/Movimiento.php";
require_once __DIR__ . "/Usuario.php";
require_once __DIR__ . "/Cliente.php";
require_once __DIR__ . "/Presupuesto.php";
require_once __DIR__ . "/PedidoCliente.php";
require_once __DIR__ . "/Proveedor.php";
require_once __DIR__ . "/PedidoProveedor.php";
require_once __DIR__ . "/Factura.php";

/*
 * Acceso a datos con BD y Patrón Singleton
 */
class AccesoDatos {

    private static $modelo = null;
    private $dbh = null;

    public static function initModelo(){
        if (self::$modelo == null){
            self::$modelo = new AccesoDatos();
        }
        return self::$modelo;
    }

    private function __construct(){
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NOMBRE . ";charset=utf8mb4";
            $this->dbh = new PDO($dsn, DB_USUARIO, DB_PASSWORD);
            $this->dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e){
            echo "Error de conexión ".$e->getMessage();
            exit();
        }
    }

    // Evito que se pueda clonar el objeto.
    public function __clone(){
        trigger_error('La clonación no permitida', E_USER_ERROR);
    }

    // Devuelve todos los productos con el nombre de su categoría
    public function getProductos(): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select p.*, c.nombre as categoria
                                     from productos p
                                     left join categorias c on p.id_categoria = c.id_categoria
                                     order by p.codigo");
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Producto');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Devuelve todas las categorías ordenadas por nombre
    public function getCategorias(): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select * from categorias order by nombre");
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Categoria');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Busca productos por texto (en código o nombre) y/o categoría
    //   $categoria -> id de la categoría, "sin" (sin categoría) o "" (todas)
    public function buscarProductos(string $texto, string $categoria): array {
        $tablaresu = [];
        $sql = "select p.*, c.nombre as categoria
                from productos p
                left join categorias c on p.id_categoria = c.id_categoria
                where 1 = 1";
        $parametros = [];

        if ($texto != ""){
            $sql .= " and (p.codigo like :texto1 or p.nombre like :texto2)";
            $parametros[":texto1"] = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto2"] = "%" . $this->escaparLike($texto) . "%";
        }

        if ($categoria == "sin"){
            $sql .= " and p.id_categoria is null";
        } else if ($categoria != ""){
            $sql .= " and p.id_categoria = :id_categoria";
            $parametros[":id_categoria"] = $categoria;
        }

        $sql .= " order by p.codigo";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Producto');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Devuelve las categorías con cuántos productos tiene cada una
    // Si hay texto de búsqueda, cuenta solo los productos que coinciden
    public function getCategoriasConTotal(string $texto): array {
        $tablaresu = [];
        $sql = "select c.id_categoria, c.nombre, count(p.id_producto) as total
                from categorias c
                left join productos p on p.id_categoria = c.id_categoria";

        // La condición va en el ON (no en un WHERE) para que salgan también
        // las categorías con 0 productos que coinciden
        if ($texto != ""){
            $sql .= " and (p.codigo like :texto1 or p.nombre like :texto2)";
        }
        $sql .= " group by c.id_categoria, c.nombre order by c.nombre";

        $stmt = $this->dbh->prepare($sql);
        if ($texto != ""){
            $stmt->bindValue(":texto1", "%" . $this->escaparLike($texto) . "%");
            $stmt->bindValue(":texto2", "%" . $this->escaparLike($texto) . "%");
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Categoria');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Cuántos productos hay (todos o sin categoría) que coinciden con la búsqueda
    // Reutiliza buscarProductos: cuenta las filas que devuelve
    public function contarProductos(string $texto): int {
        return count($this->buscarProductos($texto, ""));
    }

    public function contarSinCategoria(string $texto): int {
        return count($this->buscarProductos($texto, "sin"));
    }

    // En LIKE, % y _ son comodines. Si el usuario los escribe, los "escapamos"
    // para que se busquen como texto normal: "50%" busca "50%" de verdad
    private function escaparLike(string $texto): string {
        return addcslashes($texto, '%_\\');
    }

    // Devuelve true si ya existe OTRO producto con ese código
    // $id_excluir sirve al editar: no compara el producto consigo mismo
    public function existeCodigo(string $codigo, int $id_excluir = 0): bool {
        $stmt = $this->dbh->prepare("select count(*) from productos
                                     where codigo = :codigo and id_producto <> :id_excluir");
        $stmt->bindValue(":codigo", $codigo);
        $stmt->bindValue(":id_excluir", $id_excluir);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    // Devuelve un producto por su id, o false si no existe
    public function getProducto(int $id_producto){
        $pro = false;
        $stmt = $this->dbh->prepare("select * from productos where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Producto');
        if ($stmt->execute()){
            $pro = $stmt->fetch();
        }
        return $pro;
    }

    // Inserta un producto nuevo. Devuelve true si se ha insertado
    public function insertarProducto(Producto $pro): bool {
        $stmt = $this->dbh->prepare("insert into productos
                                     (codigo, nombre, id_categoria, id_proveedor, precio_compra, precio_venta, stock, stock_minimo, foto)
                                     values
                                     (:codigo, :nombre, :id_categoria, :id_proveedor, :precio_compra, :precio_venta, :stock, :stock_minimo, :foto)");
        $stmt->bindValue(":codigo", $pro->codigo);
        $stmt->bindValue(":nombre", $pro->nombre);
        $stmt->bindValue(":id_categoria", $pro->id_categoria);
        $stmt->bindValue(":id_proveedor", $pro->id_proveedor);
        $stmt->bindValue(":precio_compra", $pro->precio_compra);
        $stmt->bindValue(":precio_venta", $pro->precio_venta);
        $stmt->bindValue(":stock", $pro->stock);
        $stmt->bindValue(":stock_minimo", $pro->stock_minimo);
        $stmt->bindValue(":foto", $pro->foto);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Modifica un producto. Devuelve true si la consulta se ha ejecutado bien
    public function modificarProducto(Producto $pro): bool {
        $stmt = $this->dbh->prepare("update productos set
                                        codigo = :codigo,
                                        nombre = :nombre,
                                        id_categoria = :id_categoria,
                                        id_proveedor = :id_proveedor,
                                        precio_compra = :precio_compra,
                                        precio_venta = :precio_venta,
                                        stock = :stock,
                                        stock_minimo = :stock_minimo,
                                        foto = :foto
                                     where id_producto = :id_producto");
        $stmt->bindValue(":codigo", $pro->codigo);
        $stmt->bindValue(":nombre", $pro->nombre);
        $stmt->bindValue(":id_categoria", $pro->id_categoria);
        $stmt->bindValue(":id_proveedor", $pro->id_proveedor);
        $stmt->bindValue(":precio_compra", $pro->precio_compra);
        $stmt->bindValue(":precio_venta", $pro->precio_venta);
        $stmt->bindValue(":stock", $pro->stock);
        $stmt->bindValue(":stock_minimo", $pro->stock_minimo);
        $stmt->bindValue(":foto", $pro->foto);
        $stmt->bindValue(":id_producto", $pro->id_producto);
        return $stmt->execute();
    }

    // Devuelve true si el producto tiene movimientos, líneas de presupuesto o líneas de pedido (de cliente o a proveedor)
    public function tieneHistorial(int $id_producto): bool {
        $stmt = $this->dbh->prepare("select count(*) from movimientos where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        $num_movimientos = $stmt->fetchColumn();

        $stmt = $this->dbh->prepare("select count(*) from lineas_presupuesto where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        $num_lineas = $stmt->fetchColumn();

        // Líneas de pedidos de cliente + líneas de pedidos a proveedor + líneas de factura
        $stmt = $this->dbh->prepare("select (select count(*) from lineas_pedido_cliente where id_producto = :id1)
                                          + (select count(*) from lineas_pedido_proveedor where id_producto = :id2)
                                          + (select count(*) from lineas_factura where id_producto = :id3)");
        $stmt->bindValue(":id1", $id_producto);
        $stmt->bindValue(":id2", $id_producto);
        $stmt->bindValue(":id3", $id_producto);
        $stmt->execute();
        $num_pedidos = $stmt->fetchColumn();

        return ($num_movimientos + $num_lineas + $num_pedidos) > 0;
    }

    // Borra un producto. Devuelve true si se ha borrado
    public function borrarProducto(int $id_producto): bool {
        $stmt = $this->dbh->prepare("delete from productos where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Busca movimientos con filtros (todos opcionales: "" = sin filtro)
    //   $texto     -> parte del código o del nombre del producto
    //   $categoria -> id de la categoría, "sin" (sin categoría) o ""
    //   $desde, $hasta -> fechas "AAAA-MM-DD" (los dos días incluidos)
    // Sin filtros devuelve los 20 últimos; con filtros, hasta 500
    // $paraExportar = true (Excel): todos los que cumplan los filtros, sin límite y del más antiguo al más nuevo
    public function buscarMovimientos(string $texto, string $categoria, string $desde, string $hasta, bool $paraExportar = false): array {
        $tablaresu = [];
        $sql = "select m.*, p.codigo, p.nombre, u.nombre as usuario
                from movimientos m
                join productos p on m.id_producto = p.id_producto
                left join usuarios u on m.id_usuario = u.id_usuario
                where 1 = 1";
        $parametros = [];

        if ($texto != ""){
            $sql .= " and (p.codigo like :texto1 or p.nombre like :texto2)";
            $parametros[":texto1"] = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto2"] = "%" . $this->escaparLike($texto) . "%";
        }

        if ($categoria == "sin"){
            $sql .= " and p.id_categoria is null";
        } else if ($categoria != ""){
            $sql .= " and p.id_categoria = :id_categoria";
            $parametros[":id_categoria"] = $categoria;
        }

        if ($desde != ""){
            $sql .= " and m.fecha >= :desde";
            $parametros[":desde"] = $desde . " 00:00:00";
        }

        if ($hasta != ""){
            $sql .= " and m.fecha <= :hasta";
            $parametros[":hasta"] = $hasta . " 23:59:59";
        }

        if ($paraExportar){
            $sql .= " order by m.fecha, m.id_movimiento";
        } else {
            $hayFiltros = ($texto != "" || $categoria != "" || $desde != "" || $hasta != "");
            $sql .= " order by m.fecha desc, m.id_movimiento desc limit " . ($hayFiltros ? 500 : 20);
        }

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Movimiento');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Registra una entrada o salida de stock usando una TRANSACCIÓN:
    // o se guardan las dos cosas (stock + movimiento) o no se guarda ninguna
    // Devuelve true si todo ha ido bien
    public function registrarMovimiento(int $id_producto, string $tipo, int $cantidad, string $observaciones, int $id_usuario): bool {
        try {
            $this->dbh->beginTransaction();

            // 1. Actualizar el stock del producto
            if ($tipo == "entrada"){
                $stmt = $this->dbh->prepare("update productos set stock = stock + :cantidad
                                             where id_producto = :id_producto");
                $stmt->bindValue(":cantidad", $cantidad);
                $stmt->bindValue(":id_producto", $id_producto);
            } else {
                // Solo resta si hay stock suficiente (el stock nunca queda negativo)
                $stmt = $this->dbh->prepare("update productos set stock = stock - :cantidad
                                             where id_producto = :id_producto and stock >= :stock_necesario");
                $stmt->bindValue(":cantidad", $cantidad);
                $stmt->bindValue(":id_producto", $id_producto);
                $stmt->bindValue(":stock_necesario", $cantidad);
            }
            $stmt->execute();

            if ($stmt->rowCount() != 1){
                // No existe el producto o no hay stock suficiente: deshacemos
                $this->dbh->rollBack();
                return false;
            }

            // 2. Guardar el movimiento en el historial
            $stmt = $this->dbh->prepare("insert into movimientos (id_producto, tipo, cantidad, observaciones, id_usuario)
                                         values (:id_producto, :tipo, :cantidad, :observaciones, :id_usuario)");
            $stmt->bindValue(":id_producto", $id_producto);
            $stmt->bindValue(":tipo", $tipo);
            $stmt->bindValue(":cantidad", $cantidad);
            $stmt->bindValue(":observaciones", $observaciones);
            $stmt->bindValue(":id_usuario", $id_usuario);
            $stmt->execute();

            // 3. Todo bien: confirmamos los dos cambios a la vez
            $this->dbh->commit();
            return true;

        } catch (PDOException $e){
            // Si algo falla a mitad, deshacemos todo lo que se hubiera hecho
            $this->dbh->rollBack();
            return false;
        }
    }

    // Devuelve el usuario con ese email, o false si no existe
    public function getUsuarioPorEmail(string $email){
        $usu = false;
        $stmt = $this->dbh->prepare("select * from usuarios where email = :email");
        $stmt->bindValue(":email", $email);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Usuario');
        if ($stmt->execute()){
            $usu = $stmt->fetch();
        }
        return $usu;
    }

    // Inserta un usuario nuevo. Devuelve true si se ha insertado
    public function insertarUsuario(Usuario $usu): bool {
        $stmt = $this->dbh->prepare("insert into usuarios (nombre, email, password_hash, rol)
                                     values (:nombre, :email, :password_hash, :rol)");
        $stmt->bindValue(":nombre", $usu->nombre);
        $stmt->bindValue(":email", $usu->email);
        $stmt->bindValue(":password_hash", $usu->password_hash);
        $stmt->bindValue(":rol", $usu->rol);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Devuelve el usuario con ese id, o false si no existe
    public function getUsuario(int $id_usuario){
        $usu = false;
        $stmt = $this->dbh->prepare("select * from usuarios where id_usuario = :id_usuario");
        $stmt->bindValue(":id_usuario", $id_usuario);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Usuario');
        if ($stmt->execute()){
            $usu = $stmt->fetch();
        }
        return $usu;
    }

    // Todos los usuarios: primero los administradores y luego por nombre
    public function getUsuarios(): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select * from usuarios order by rol = 'admin' desc, nombre");
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Usuario');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // true si ya hay OTRO usuario con ese email ($id_excluir = el que se está editando)
    public function existeEmail(string $email, int $id_excluir = 0): bool {
        $stmt = $this->dbh->prepare("select count(*) from usuarios
                                     where email = :email and id_usuario <> :id_excluir");
        $stmt->bindValue(":email", $email);
        $stmt->bindValue(":id_excluir", $id_excluir);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    // Cuántos administradores hay (siempre tiene que quedar al menos uno)
    public function contarAdmins(): int {
        $stmt = $this->dbh->prepare("select count(*) from usuarios where rol = 'admin'");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // Modifica nombre, email y rol. La contraseña solo cambia si $usu->password_hash no está vacío
    public function modificarUsuario(Usuario $usu): bool {
        $sql = "update usuarios set nombre = :nombre, email = :email, rol = :rol";
        if ($usu->password_hash != ""){
            $sql .= ", password_hash = :password_hash";
        }
        $stmt = $this->dbh->prepare($sql . " where id_usuario = :id_usuario");
        $stmt->bindValue(":nombre", $usu->nombre);
        $stmt->bindValue(":email", $usu->email);
        $stmt->bindValue(":rol", $usu->rol);
        if ($usu->password_hash != ""){
            $stmt->bindValue(":password_hash", $usu->password_hash);
        }
        $stmt->bindValue(":id_usuario", $usu->id_usuario);
        return $stmt->execute();
    }

    // Borra un usuario. Sus movimientos, documentos e importaciones se quedan
    // (las claves ajenas a usuarios son ON DELETE SET NULL: pierden el "quién lo hizo")
    public function borrarUsuario(int $id_usuario): bool {
        $stmt = $this->dbh->prepare("delete from usuarios where id_usuario = :id_usuario");
        $stmt->bindValue(":id_usuario", $id_usuario);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // ===================== IMPORTACIÓN DESDE EXCEL =====================

    // Importa los registros correctos en UNA SOLA TRANSACCIÓN:
    // o se importan todos, o no se importa ninguno.
    // Devuelve ["nuevos" => n, "actualizados" => m], o false si algo falla
    public function importarProductos(array $registros, int $id_usuario, string $nombreArchivo, int $filasError){
        try {
            $this->dbh->beginTransaction();

            $nuevos = 0;
            $actualizados = 0;

            foreach ($registros as $reg){
                $datos = $reg["limpio"];

                $id_categoria = null;
                if (isset($datos["categoria"])){
                    $id_categoria = $this->obtenerIdCategoria($datos["categoria"]);
                }

                if (!$reg["existe"]){
                    // PRODUCTO NUEVO: lo que no venga en el Excel va a 0
                    $stmt = $this->dbh->prepare("insert into productos
                                                 (codigo, nombre, id_categoria, precio_compra, precio_venta, stock, stock_minimo)
                                                 values
                                                 (:codigo, :nombre, :id_categoria, :precio_compra, :precio_venta, :stock, :stock_minimo)");
                    $stmt->bindValue(":codigo", $datos["codigo"]);
                    $stmt->bindValue(":nombre", $datos["nombre"]);
                    $stmt->bindValue(":id_categoria", $id_categoria);
                    $stmt->bindValue(":precio_compra", $datos["precio_compra"] ?? 0);
                    $stmt->bindValue(":precio_venta", $datos["precio_venta"]);
                    $stmt->bindValue(":stock", $datos["stock"] ?? 0);
                    $stmt->bindValue(":stock_minimo", $datos["stock_minimo"] ?? 0);
                    $stmt->execute();

                    // El stock inicial también queda registrado como movimiento
                    $stock = $datos["stock"] ?? 0;
                    if ($stock > 0){
                        $this->insertarMovimiento($this->dbh->lastInsertId(), "entrada", $stock,
                                                  "Stock inicial (importación Excel)", $id_usuario);
                    }
                    $nuevos++;

                } else {
                    // PRODUCTO QUE YA EXISTE: solo se cambia lo que viene en el Excel
                    $pro = $this->getProductoPorCodigo($datos["codigo"]);

                    $cambios = [];
                    foreach (["nombre", "precio_compra", "precio_venta", "stock_minimo"] as $campo){
                        if (isset($datos[$campo])){
                            $cambios[$campo] = $datos[$campo];
                        }
                    }
                    if ($id_categoria != null){
                        $cambios["id_categoria"] = $id_categoria;
                    }

                    if (count($cambios) > 0){
                        // Montamos el UPDATE solo con los campos que cambian:
                        // "update productos set nombre = :nombre, precio_venta = :precio_venta where ..."
                        $partes = [];
                        foreach ($cambios as $campo => $valor){
                            $partes[] = $campo . " = :" . $campo;
                        }
                        $stmt = $this->dbh->prepare("update productos set " . implode(", ", $partes)
                                                    . " where id_producto = :id_producto");
                        foreach ($cambios as $campo => $valor){
                            $stmt->bindValue(":" . $campo, $valor);
                        }
                        $stmt->bindValue(":id_producto", $pro->id_producto);
                        $stmt->execute();
                    }

                    // Si el Excel trae otro stock, se ajusta con un movimiento por la diferencia
                    if (isset($datos["stock"]) && $datos["stock"] != $pro->stock){
                        $diferencia = $datos["stock"] - $pro->stock;
                        $tipo = $diferencia > 0 ? "entrada" : "salida";

                        $stmt = $this->dbh->prepare("update productos set stock = :stock where id_producto = :id_producto");
                        $stmt->bindValue(":stock", $datos["stock"]);
                        $stmt->bindValue(":id_producto", $pro->id_producto);
                        $stmt->execute();

                        $this->insertarMovimiento($pro->id_producto, $tipo, abs($diferencia),
                                                  "Ajuste por importación Excel", $id_usuario);
                    }
                    $actualizados++;
                }
            }

            // Dejamos constancia de la importación
            $stmt = $this->dbh->prepare("insert into importaciones (nombre_archivo, filas_ok, filas_error, id_usuario)
                                         values (:nombre_archivo, :filas_ok, :filas_error, :id_usuario)");
            $stmt->bindValue(":nombre_archivo", $nombreArchivo);
            $stmt->bindValue(":filas_ok", count($registros));
            $stmt->bindValue(":filas_error", $filasError);
            $stmt->bindValue(":id_usuario", $id_usuario);
            $stmt->execute();

            $this->dbh->commit();
            return ["nuevos" => $nuevos, "actualizados" => $actualizados];

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // Devuelve el id de una categoría por su nombre. Si no existe, la crea.
    // Gracias a la collation utf8mb4_spanish_ci, "Iluminacion" encuentra "Iluminación"
    private function obtenerIdCategoria(string $nombre): int {
        $stmt = $this->dbh->prepare("select id_categoria from categorias where nombre = :nombre");
        $stmt->bindValue(":nombre", $nombre);
        $stmt->execute();
        $id = $stmt->fetchColumn();

        if ($id !== false){
            return (int) $id;
        }

        $stmt = $this->dbh->prepare("insert into categorias (nombre) values (:nombre)");
        $stmt->bindValue(":nombre", $nombre);
        $stmt->execute();
        return (int) $this->dbh->lastInsertId();
    }

    // Devuelve un producto (con el nombre de su categoría) por su código, o false si no existe
    public function getProductoPorCodigo(string $codigo){
        $pro = false;
        $stmt = $this->dbh->prepare("select p.*, c.nombre as categoria
                                     from productos p
                                     left join categorias c on p.id_categoria = c.id_categoria
                                     where p.codigo = :codigo");
        $stmt->bindValue(":codigo", $codigo);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Producto');
        if ($stmt->execute()){
            $pro = $stmt->fetch();
        }
        return $pro;
    }

    // Inserta una fila en movimientos (sin transacción propia: se usa DENTRO de otra)
    private function insertarMovimiento(int $id_producto, string $tipo, int $cantidad, string $observaciones, int $id_usuario){
        $stmt = $this->dbh->prepare("insert into movimientos (id_producto, tipo, cantidad, observaciones, id_usuario)
                                     values (:id_producto, :tipo, :cantidad, :observaciones, :id_usuario)");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->bindValue(":tipo", $tipo);
        $stmt->bindValue(":cantidad", $cantidad);
        $stmt->bindValue(":observaciones", $observaciones);
        $stmt->bindValue(":id_usuario", $id_usuario);
        $stmt->execute();
    }

    // ===================== CLIENTES =====================

    // Busca clientes por nombre, NIF, email o teléfono, y por tipo ("empresa", "particular" o "" = todos)
    // Cada cliente trae también cuántos presupuestos tiene (num_presupuestos)
    public function buscarClientes(string $texto, string $tipo): array {
        $tablaresu = [];
        $sql = "select c.*,
                       (select count(*) from presupuestos pr where pr.id_cliente = c.id_cliente) as num_presupuestos
                from clientes c
                where 1 = 1";
        $parametros = [];

        if ($texto != ""){
            $sql .= " and (c.nombre like :texto1 or c.nif like :texto2 or c.email like :texto3 or c.telefono like :texto4)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
            $parametros[":texto4"] = $patron;
        }

        if ($tipo != ""){
            $sql .= " and c.tipo = :tipo";
            $parametros[":tipo"] = $tipo;
        }

        $sql .= " order by c.nombre";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Cliente');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Cuántos clientes de cada tipo coinciden con la búsqueda (para las pestañas)
    // Devuelve: ["empresa" => 5, "particular" => 2]
    public function contarClientesPorTipo(string $texto): array {
        $totales = ["empresa" => 0, "particular" => 0];
        $sql = "select tipo, count(*) as total from clientes";
        $parametros = [];

        if ($texto != ""){
            $sql .= " where (nombre like :texto1 or nif like :texto2 or email like :texto3 or telefono like :texto4)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
            $parametros[":texto4"] = $patron;
        }

        $sql .= " group by tipo";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->execute();
        // FETCH_ASSOC: cada fila es un array ["tipo" => "empresa", "total" => 5]
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila){
            $totales[$fila['tipo']] = $fila['total'];
        }
        return $totales;
    }

    // Devuelve un cliente por su id, o false si no existe
    public function getCliente(int $id_cliente){
        $cli = false;
        $stmt = $this->dbh->prepare("select * from clientes where id_cliente = :id_cliente");
        $stmt->bindValue(":id_cliente", $id_cliente);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Cliente');
        if ($stmt->execute()){
            $cli = $stmt->fetch();
        }
        return $cli;
    }

    // Devuelve true si ya existe OTRO cliente con ese NIF (al editar no se compara consigo mismo)
    public function existeNif(string $nif, int $id_excluir = 0): bool {
        $stmt = $this->dbh->prepare("select count(*) from clientes
                                     where nif = :nif and id_cliente <> :id_excluir");
        $stmt->bindValue(":nif", $nif);
        $stmt->bindValue(":id_excluir", $id_excluir);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    // Inserta un cliente nuevo. Devuelve true si se ha insertado
    public function insertarCliente(Cliente $cli): bool {
        $stmt = $this->dbh->prepare("insert into clientes
                                     (nombre, tipo, nif, email, telefono, direccion)
                                     values
                                     (:nombre, :tipo, :nif, :email, :telefono, :direccion)");
        $stmt->bindValue(":nombre", $cli->nombre);
        $stmt->bindValue(":tipo", $cli->tipo);
        $stmt->bindValue(":nif", $cli->nif);
        $stmt->bindValue(":email", $cli->email);
        $stmt->bindValue(":telefono", $cli->telefono);
        $stmt->bindValue(":direccion", $cli->direccion);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Modifica un cliente. Devuelve true si la consulta se ha ejecutado bien
    public function modificarCliente(Cliente $cli): bool {
        $stmt = $this->dbh->prepare("update clientes set
                                        nombre = :nombre,
                                        tipo = :tipo,
                                        nif = :nif,
                                        email = :email,
                                        telefono = :telefono,
                                        direccion = :direccion
                                     where id_cliente = :id_cliente");
        $stmt->bindValue(":nombre", $cli->nombre);
        $stmt->bindValue(":tipo", $cli->tipo);
        $stmt->bindValue(":nif", $cli->nif);
        $stmt->bindValue(":email", $cli->email);
        $stmt->bindValue(":telefono", $cli->telefono);
        $stmt->bindValue(":direccion", $cli->direccion);
        $stmt->bindValue(":id_cliente", $cli->id_cliente);
        return $stmt->execute();
    }

    // Borra un cliente. Devuelve true si se ha borrado
    public function borrarCliente(int $id_cliente): bool {
        $stmt = $this->dbh->prepare("delete from clientes where id_cliente = :id_cliente");
        $stmt->bindValue(":id_cliente", $id_cliente);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Presupuestos de un cliente, del más reciente al más antiguo
    public function getPresupuestosCliente(int $id_cliente): array {
        $tablaresu = [];
        // LEFT JOIN: para saber si cada presupuesto tiene ya su pedido (como en buscarPresupuestos)
        $stmt = $this->dbh->prepare("select p.*, pc.id_pedido_cliente, pc.numero as numero_pedido
                                     from presupuestos p
                                     left join pedidos_cliente pc on pc.id_presupuesto = p.id_presupuesto
                                     where p.id_cliente = :id_cliente
                                     order by p.fecha desc, p.id_presupuesto desc");
        $stmt->bindValue(":id_cliente", $id_cliente);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Presupuesto');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // ===================== PRESUPUESTOS =====================

    // Busca presupuestos por número, cliente o NIF, y por estado ("" = todos)
    // El LEFT JOIN con pedidos_cliente dice si cada presupuesto ya se ha enviado a pedido
    public function buscarPresupuestos(string $texto, string $estado): array {
        $tablaresu = [];
        $sql = "select p.*, pc.id_pedido_cliente, pc.numero as numero_pedido
                from presupuestos p
                left join pedidos_cliente pc on pc.id_presupuesto = p.id_presupuesto
                where 1 = 1";
        $parametros = [];

        if ($texto != ""){
            $sql .= " and (p.numero like :texto1 or p.cliente_nombre like :texto2 or p.cliente_nif like :texto3)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
        }

        if ($estado != ""){
            $sql .= " and p.estado = :estado";
            $parametros[":estado"] = $estado;
        }

        $sql .= " order by p.anio desc, p.secuencia desc";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Presupuesto');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Cuántos presupuestos hay de cada estado (para las pestañas), con la búsqueda aplicada
    // Devuelve: ["borrador" => 2, "enviado" => 1, "aceptado" => 0, "rechazado" => 0]
    public function contarPresupuestosPorEstado(string $texto): array {
        $totales = ["borrador" => 0, "enviado" => 0, "aceptado" => 0, "rechazado" => 0];
        $sql = "select estado, count(*) as total from presupuestos";
        $parametros = [];

        if ($texto != ""){
            $sql .= " where (numero like :texto1 or cliente_nombre like :texto2 or cliente_nif like :texto3)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
        }

        $sql .= " group by estado";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila){
            $totales[$fila['estado']] = $fila['total'];
        }
        return $totales;
    }

    // Devuelve un presupuesto por su id (con su pedido, si lo tiene), o false si no existe
    public function getPresupuesto(int $id_presupuesto){
        $pre = false;
        $stmt = $this->dbh->prepare("select p.*, pc.id_pedido_cliente, pc.numero as numero_pedido
                                     from presupuestos p
                                     left join pedidos_cliente pc on pc.id_presupuesto = p.id_presupuesto
                                     where p.id_presupuesto = :id_presupuesto");
        $stmt->bindValue(":id_presupuesto", $id_presupuesto);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Presupuesto');
        if ($stmt->execute()){
            $pre = $stmt->fetch();
        }
        return $pre;
    }

    // Líneas de un presupuesto en su orden. Vienen como arrays (FETCH_ASSOC), igual que
    // las del borrador de la sesión, para que las mismas funciones y vistas sirvan para las dos
    public function getLineasPresupuesto(int $id_presupuesto): array {
        $stmt = $this->dbh->prepare("select * from lineas_presupuesto
                                     where id_presupuesto = :id_presupuesto
                                     order by orden");
        $stmt->bindValue(":id_presupuesto", $id_presupuesto);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Guarda un presupuesto NUEVO a partir del borrador, todo en una TRANSACCIÓN:
    //   1. (opcional) da de alta al cliente si se marcó "registrar cliente"
    //   2. calcula el siguiente número del año: PTTO-0001/2026, PTTO-0002/2026...
    //   3. inserta la cabecera y sus líneas
    // Devuelve el id del presupuesto nuevo, o false si algo ha fallado (y no se guarda nada)
    public function insertarPresupuesto(array $borrador, float $total, int $id_usuario, $clienteNuevo = null){
        try {
            $this->dbh->beginTransaction();

            // 1. Cliente nuevo: se inserta y nos quedamos con su id
            $id_cliente = $borrador['id_cliente'];
            if ($clienteNuevo != null){
                $this->insertarCliente($clienteNuevo);
                $id_cliente = $this->dbh->lastInsertId();
            }

            // 2. Siguiente número del año (PTTO-0002/2026)
            $anio = (int) substr($borrador['fecha'], 0, 4);
            [$secuencia, $numero] = $this->siguienteNumero("presupuestos", $anio);

            // 3. Cabecera
            $stmt = $this->dbh->prepare("insert into presupuestos
                (anio, secuencia, numero, fecha, validez_dias, estado, id_cliente,
                 cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono,
                 condiciones, total, id_usuario)
                values
                (:anio, :secuencia, :numero, :fecha, :validez_dias, 'borrador', :id_cliente,
                 :cliente_nombre, :cliente_nif, :cliente_direccion, :cliente_email, :cliente_telefono,
                 :condiciones, :total, :id_usuario)");
            $stmt->bindValue(":anio", $anio);
            $stmt->bindValue(":secuencia", $secuencia);
            $stmt->bindValue(":numero", $numero);
            $stmt->bindValue(":fecha", $borrador['fecha']);
            $stmt->bindValue(":validez_dias", $borrador['validez_dias']);
            $stmt->bindValue(":id_cliente", $id_cliente);
            $stmt->bindValue(":cliente_nombre", $borrador['cliente_nombre']);
            // Los campos vacíos se guardan como NULL
            $stmt->bindValue(":cliente_nif", $borrador['cliente_nif'] == "" ? null : $borrador['cliente_nif']);
            $stmt->bindValue(":cliente_direccion", $borrador['cliente_direccion'] == "" ? null : $borrador['cliente_direccion']);
            $stmt->bindValue(":cliente_email", $borrador['cliente_email'] == "" ? null : $borrador['cliente_email']);
            $stmt->bindValue(":cliente_telefono", $borrador['cliente_telefono'] == "" ? null : $borrador['cliente_telefono']);
            $stmt->bindValue(":condiciones", $borrador['condiciones'] == "" ? null : $borrador['condiciones']);
            $stmt->bindValue(":total", $total);
            $stmt->bindValue(":id_usuario", $id_usuario);
            $stmt->execute();
            $id_presupuesto = (int) $this->dbh->lastInsertId();

            $this->insertarLineas("lineas_presupuesto", "id_presupuesto", $id_presupuesto, $borrador['lineas']);

            $this->dbh->commit();
            return $id_presupuesto;

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // Guarda los cambios de un presupuesto EXISTENTE, en una TRANSACCIÓN:
    //   1. (opcional) da de alta al cliente
    //   2. actualiza la cabecera (el número y el estado NO cambian)
    //   3. borra sus líneas y las vuelve a insertar en el orden nuevo
    //      (más sencillo que averiguar cuáles se han cambiado, movido o quitado)
    // Solo se puede si está en borrador o enviado: el "and estado in (...)" lo asegura
    public function actualizarPresupuesto(int $id_presupuesto, array $borrador, float $total, $clienteNuevo = null): bool {
        try {
            $this->dbh->beginTransaction();

            $id_cliente = $borrador['id_cliente'];
            if ($clienteNuevo != null){
                $this->insertarCliente($clienteNuevo);
                $id_cliente = $this->dbh->lastInsertId();
            }

            $stmt = $this->dbh->prepare("update presupuestos set
                    fecha = :fecha,
                    validez_dias = :validez_dias,
                    id_cliente = :id_cliente,
                    cliente_nombre = :cliente_nombre,
                    cliente_nif = :cliente_nif,
                    cliente_direccion = :cliente_direccion,
                    cliente_email = :cliente_email,
                    cliente_telefono = :cliente_telefono,
                    condiciones = :condiciones,
                    total = :total
                where id_presupuesto = :id_presupuesto and estado in ('borrador', 'enviado')");
            $stmt->bindValue(":fecha", $borrador['fecha']);
            $stmt->bindValue(":validez_dias", $borrador['validez_dias']);
            $stmt->bindValue(":id_cliente", $id_cliente);
            $stmt->bindValue(":cliente_nombre", $borrador['cliente_nombre']);
            $stmt->bindValue(":cliente_nif", $borrador['cliente_nif'] == "" ? null : $borrador['cliente_nif']);
            $stmt->bindValue(":cliente_direccion", $borrador['cliente_direccion'] == "" ? null : $borrador['cliente_direccion']);
            $stmt->bindValue(":cliente_email", $borrador['cliente_email'] == "" ? null : $borrador['cliente_email']);
            $stmt->bindValue(":cliente_telefono", $borrador['cliente_telefono'] == "" ? null : $borrador['cliente_telefono']);
            $stmt->bindValue(":condiciones", $borrador['condiciones'] == "" ? null : $borrador['condiciones']);
            $stmt->bindValue(":total", $total);
            $stmt->bindValue(":id_presupuesto", $id_presupuesto);
            $stmt->execute();

            // Si no se ha actualizado ninguna fila es que ya no se puede editar (aceptado o rechazado)
            if ($stmt->rowCount() == 0 && !$this->presupuestoEditable($id_presupuesto)){
                $this->dbh->rollBack();
                return false;
            }

            $stmt = $this->dbh->prepare("delete from lineas_presupuesto where id_presupuesto = :id_presupuesto");
            $stmt->bindValue(":id_presupuesto", $id_presupuesto);
            $stmt->execute();

            $this->insertarLineas("lineas_presupuesto", "id_presupuesto", $id_presupuesto, $borrador['lineas']);

            $this->dbh->commit();
            return true;

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // true si el presupuesto existe y está en borrador o enviado
    private function presupuestoEditable(int $id_presupuesto): bool {
        $stmt = $this->dbh->prepare("select count(*) from presupuestos
                                     where id_presupuesto = :id_presupuesto and estado in ('borrador', 'enviado')");
        $stmt->bindValue(":id_presupuesto", $id_presupuesto);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    // Cambia el estado de un presupuesto. Devuelve true si se ha ejecutado bien
    public function cambiarEstadoPresupuesto(int $id_presupuesto, string $estado): bool {
        $stmt = $this->dbh->prepare("update presupuestos set estado = :estado where id_presupuesto = :id_presupuesto");
        $stmt->bindValue(":estado", $estado);
        $stmt->bindValue(":id_presupuesto", $id_presupuesto);
        return $stmt->execute();
    }

    // Borra un presupuesto (sus líneas se borran solas por el ON DELETE CASCADE)
    public function borrarPresupuesto(int $id_presupuesto): bool {
        $stmt = $this->dbh->prepare("delete from presupuestos where id_presupuesto = :id_presupuesto");
        $stmt->bindValue(":id_presupuesto", $id_presupuesto);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Calcula el siguiente número de un documento para un año. Devuelve [secuencia, numero]:
    //   siguienteNumero("presupuestos", 2026)     -> [3, "PTTO-0003/2026"]
    //   siguienteNumero("pedidos_cliente", 2026)  -> [1, "PED-0001/2026"]
    //   siguienteNumero("pedidos_proveedor", 2026) -> [2, "PC-0002/2026"]
    // FOR UPDATE bloquea la lectura hasta el commit: si dos personas guardan a la vez,
    // la segunda espera y obtiene el número siguiente. Se usa DENTRO de una transacción.
    private function siguienteNumero(string $tabla, int $anio): array {
        $prefijos = ["presupuestos" => "PTTO", "pedidos_cliente" => "PED", "pedidos_proveedor" => "PC", "facturas" => "FAC"];
        if (!isset($prefijos[$tabla])){
            throw new PDOException("Tabla de documentos no permitida");
        }
        $stmt = $this->dbh->prepare("select coalesce(max(secuencia), 0) + 1 from $tabla
                                     where anio = :anio for update");
        $stmt->bindValue(":anio", $anio);
        $stmt->execute();
        $secuencia = (int) $stmt->fetchColumn();
        // %04d = número con 4 cifras rellenando con ceros: 3 -> 0003
        return [$secuencia, sprintf("%s-%04d/%d", $prefijos[$tabla], $secuencia, $anio)];
    }

    // Inserta las líneas de un documento con su orden (1, 2, 3...)
    // Sin transacción propia: se usa DENTRO de otra.
    // El nombre de la tabla va pegado en el SQL (no se puede pasar como parámetro),
    // por eso solo se aceptan los nombres de esta lista
    private function insertarLineas(string $tabla, string $columnaId, int $id, array $lineas){
        $permitidas = ["lineas_presupuesto" => "id_presupuesto", "lineas_pedido_cliente" => "id_pedido_cliente",
                       "lineas_pedido_proveedor" => "id_pedido_proveedor"];
        if (!isset($permitidas[$tabla]) || $permitidas[$tabla] != $columnaId){
            throw new PDOException("Tabla de líneas no permitida");
        }

        $stmt = $this->dbh->prepare("insert into $tabla
            ($columnaId, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario, descuento, iva)
            values
            (:id, :orden, :tipo, :id_producto, :codigo, :descripcion, :cantidad, :precio_unitario, :descuento, :iva)");

        $orden = 1;
        foreach ($lineas as $linea){
            $esObservacion = ($linea['tipo'] == "observacion");
            $stmt->bindValue(":id", $id);
            $stmt->bindValue(":orden", $orden);
            $stmt->bindValue(":tipo", $linea['tipo']);
            $stmt->bindValue(":id_producto", $linea['id_producto']);
            $stmt->bindValue(":codigo", $linea['codigo']);
            $stmt->bindValue(":descripcion", $linea['descripcion']);
            $stmt->bindValue(":cantidad", $esObservacion ? null : $linea['cantidad']);
            $stmt->bindValue(":precio_unitario", $esObservacion ? null : $linea['precio_unitario']);
            $stmt->bindValue(":descuento", $esObservacion ? 0 : $linea['descuento']);
            $stmt->bindValue(":iva", $linea['iva']);
            $stmt->execute();
            $orden++;
        }
    }

    // ===================== PEDIDOS DE CLIENTE =====================

    // Convierte un presupuesto ACEPTADO en un pedido nuevo, todo en una TRANSACCIÓN.
    // Copia la cabecera y las líneas con INSERT ... SELECT (copiar filas de una tabla a otra en una sola orden).
    // Devuelve el id del pedido nuevo, o false si no se puede (no está aceptado o ya tiene pedido)
    public function enviarPresupuestoAPedido(int $id_presupuesto, int $id_usuario){
        try {
            $this->dbh->beginTransaction();

            // 1. Bloqueo el presupuesto (FOR UPDATE) y compruebo que se puede enviar
            $stmt = $this->dbh->prepare("select estado,
                                                (select count(*) from pedidos_cliente pc where pc.id_presupuesto = p.id_presupuesto) as pedidos
                                         from presupuestos p
                                         where p.id_presupuesto = :id_presupuesto for update");
            $stmt->bindValue(":id_presupuesto", $id_presupuesto);
            $stmt->execute();
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$fila || $fila['estado'] != "aceptado" || $fila['pedidos'] > 0){
                $this->dbh->rollBack();
                return false;
            }

            // 2. Número del pedido: el año es el de hoy, que es cuando se hace el pedido
            $anio = (int) date("Y");
            [$secuencia, $numero] = $this->siguienteNumero("pedidos_cliente", $anio);

            // 3. Cabecera: copia del presupuesto + los datos propios del pedido
            $stmt = $this->dbh->prepare("insert into pedidos_cliente
                    (anio, secuencia, numero, fecha, estado, id_presupuesto, id_cliente,
                     cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono,
                     condiciones, total, id_usuario)
                select :anio, :secuencia, :numero, curdate(), 'pendiente', id_presupuesto, id_cliente,
                       cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono,
                       condiciones, total, :id_usuario
                from presupuestos
                where id_presupuesto = :id_presupuesto");
            $stmt->bindValue(":anio", $anio);
            $stmt->bindValue(":secuencia", $secuencia);
            $stmt->bindValue(":numero", $numero);
            $stmt->bindValue(":id_usuario", $id_usuario);
            $stmt->bindValue(":id_presupuesto", $id_presupuesto);
            $stmt->execute();
            $id_pedido = (int) $this->dbh->lastInsertId();

            // 4. Líneas: las mismas, en el mismo orden
            $stmt = $this->dbh->prepare("insert into lineas_pedido_cliente
                    (id_pedido_cliente, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario, descuento, iva)
                select :id_pedido, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario, descuento, iva
                from lineas_presupuesto
                where id_presupuesto = :id_presupuesto");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->bindValue(":id_presupuesto", $id_presupuesto);
            $stmt->execute();

            $this->dbh->commit();
            return $id_pedido;

        } catch (PDOException $e){
            // Por ejemplo, si dos personas pulsan a la vez: el UNIQUE de id_presupuesto lo impide
            $this->dbh->rollBack();
            return false;
        }
    }

    // Guarda un pedido NUEVO hecho directamente (sin presupuesto), en una TRANSACCIÓN
    // Devuelve el id del pedido, o false si algo ha fallado
    public function insertarPedidoCliente(array $borrador, float $total, int $id_usuario, $clienteNuevo = null){
        try {
            $this->dbh->beginTransaction();

            $id_cliente = $borrador['id_cliente'];
            if ($clienteNuevo != null){
                $this->insertarCliente($clienteNuevo);
                $id_cliente = $this->dbh->lastInsertId();
            }

            $anio = (int) substr($borrador['fecha'], 0, 4);
            [$secuencia, $numero] = $this->siguienteNumero("pedidos_cliente", $anio);

            $stmt = $this->dbh->prepare("insert into pedidos_cliente
                (anio, secuencia, numero, fecha, estado, id_presupuesto, id_cliente,
                 cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono,
                 condiciones, total, id_usuario)
                values
                (:anio, :secuencia, :numero, :fecha, 'pendiente', null, :id_cliente,
                 :cliente_nombre, :cliente_nif, :cliente_direccion, :cliente_email, :cliente_telefono,
                 :condiciones, :total, :id_usuario)");
            $stmt->bindValue(":anio", $anio);
            $stmt->bindValue(":secuencia", $secuencia);
            $stmt->bindValue(":numero", $numero);
            $stmt->bindValue(":fecha", $borrador['fecha']);
            $stmt->bindValue(":id_cliente", $id_cliente);
            $stmt->bindValue(":cliente_nombre", $borrador['cliente_nombre']);
            $stmt->bindValue(":cliente_nif", $borrador['cliente_nif'] == "" ? null : $borrador['cliente_nif']);
            $stmt->bindValue(":cliente_direccion", $borrador['cliente_direccion'] == "" ? null : $borrador['cliente_direccion']);
            $stmt->bindValue(":cliente_email", $borrador['cliente_email'] == "" ? null : $borrador['cliente_email']);
            $stmt->bindValue(":cliente_telefono", $borrador['cliente_telefono'] == "" ? null : $borrador['cliente_telefono']);
            $stmt->bindValue(":condiciones", $borrador['condiciones'] == "" ? null : $borrador['condiciones']);
            $stmt->bindValue(":total", $total);
            $stmt->bindValue(":id_usuario", $id_usuario);
            $stmt->execute();
            $id_pedido = (int) $this->dbh->lastInsertId();

            $this->insertarLineas("lineas_pedido_cliente", "id_pedido_cliente", $id_pedido, $borrador['lineas']);

            $this->dbh->commit();
            return $id_pedido;

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // Guarda los cambios de un pedido EXISTENTE (solo si sigue pendiente), en una TRANSACCIÓN
    public function actualizarPedidoCliente(int $id_pedido, array $borrador, float $total, $clienteNuevo = null): bool {
        try {
            $this->dbh->beginTransaction();

            // Bloqueo el pedido y compruebo que sigue pendiente
            $stmt = $this->dbh->prepare("select estado from pedidos_cliente where id_pedido_cliente = :id_pedido for update");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();
            if ($stmt->fetchColumn() !== "pendiente"){
                $this->dbh->rollBack();
                return false;
            }

            $id_cliente = $borrador['id_cliente'];
            if ($clienteNuevo != null){
                $this->insertarCliente($clienteNuevo);
                $id_cliente = $this->dbh->lastInsertId();
            }

            $stmt = $this->dbh->prepare("update pedidos_cliente set
                    fecha = :fecha,
                    id_cliente = :id_cliente,
                    cliente_nombre = :cliente_nombre,
                    cliente_nif = :cliente_nif,
                    cliente_direccion = :cliente_direccion,
                    cliente_email = :cliente_email,
                    cliente_telefono = :cliente_telefono,
                    condiciones = :condiciones,
                    total = :total
                where id_pedido_cliente = :id_pedido");
            $stmt->bindValue(":fecha", $borrador['fecha']);
            $stmt->bindValue(":id_cliente", $id_cliente);
            $stmt->bindValue(":cliente_nombre", $borrador['cliente_nombre']);
            $stmt->bindValue(":cliente_nif", $borrador['cliente_nif'] == "" ? null : $borrador['cliente_nif']);
            $stmt->bindValue(":cliente_direccion", $borrador['cliente_direccion'] == "" ? null : $borrador['cliente_direccion']);
            $stmt->bindValue(":cliente_email", $borrador['cliente_email'] == "" ? null : $borrador['cliente_email']);
            $stmt->bindValue(":cliente_telefono", $borrador['cliente_telefono'] == "" ? null : $borrador['cliente_telefono']);
            $stmt->bindValue(":condiciones", $borrador['condiciones'] == "" ? null : $borrador['condiciones']);
            $stmt->bindValue(":total", $total);
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();

            $stmt = $this->dbh->prepare("delete from lineas_pedido_cliente where id_pedido_cliente = :id_pedido");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();

            $this->insertarLineas("lineas_pedido_cliente", "id_pedido_cliente", $id_pedido, $borrador['lineas']);

            $this->dbh->commit();
            return true;

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // Busca pedidos por número, cliente, NIF o número del presupuesto, y por estado ("" = todos)
    public function buscarPedidosCliente(string $texto, string $estado): array {
        $tablaresu = [];
        $sql = "select pc.*, p.numero as numero_presupuesto, f.id_factura, f.numero as numero_factura
                from pedidos_cliente pc
                left join presupuestos p on p.id_presupuesto = pc.id_presupuesto
                left join facturas f on f.id_pedido_cliente = pc.id_pedido_cliente
                where 1 = 1";
        $parametros = [];

        if ($texto != ""){
            $sql .= " and (pc.numero like :texto1 or pc.cliente_nombre like :texto2 or pc.cliente_nif like :texto3 or p.numero like :texto4)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
            $parametros[":texto4"] = $patron;
        }

        if ($estado != ""){
            $sql .= " and pc.estado = :estado";
            $parametros[":estado"] = $estado;
        }

        $sql .= " order by pc.anio desc, pc.secuencia desc";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'PedidoCliente');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Cuántos pedidos hay de cada estado (para las pestañas), con la búsqueda aplicada
    public function contarPedidosClientePorEstado(string $texto): array {
        $totales = ["pendiente" => 0, "parcial" => 0, "servido" => 0, "cancelado" => 0];
        $sql = "select pc.estado, count(*) as total
                from pedidos_cliente pc
                left join presupuestos p on p.id_presupuesto = pc.id_presupuesto";
        $parametros = [];

        if ($texto != ""){
            $sql .= " where (pc.numero like :texto1 or pc.cliente_nombre like :texto2 or pc.cliente_nif like :texto3 or p.numero like :texto4)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
            $parametros[":texto4"] = $patron;
        }

        $sql .= " group by pc.estado";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila){
            $totales[$fila['estado']] = $fila['total'];
        }
        return $totales;
    }

    // Devuelve un pedido por su id (con el número de su presupuesto, si viene de uno), o false
    public function getPedidoCliente(int $id_pedido){
        $ped = false;
        $stmt = $this->dbh->prepare("select pc.*, p.numero as numero_presupuesto,
                                            f.id_factura, f.numero as numero_factura
                                     from pedidos_cliente pc
                                     left join presupuestos p on p.id_presupuesto = pc.id_presupuesto
                                     left join facturas f on f.id_pedido_cliente = pc.id_pedido_cliente
                                     where pc.id_pedido_cliente = :id_pedido");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'PedidoCliente');
        if ($stmt->execute()){
            $ped = $stmt->fetch();
        }
        return $ped;
    }

    // Líneas de un pedido en su orden (arrays, igual que las de presupuesto)
    public function getLineasPedidoCliente(int $id_pedido): array {
        $stmt = $this->dbh->prepare("select * from lineas_pedido_cliente
                                     where id_pedido_cliente = :id_pedido
                                     order by orden");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Pedidos de un cliente, del más reciente al más antiguo
    public function getPedidosDeCliente(int $id_cliente): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select pc.*, p.numero as numero_presupuesto
                                     from pedidos_cliente pc
                                     left join presupuestos p on p.id_presupuesto = pc.id_presupuesto
                                     where pc.id_cliente = :id_cliente
                                     order by pc.fecha desc, pc.id_pedido_cliente desc");
        $stmt->bindValue(":id_cliente", $id_cliente);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'PedidoCliente');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Borra un pedido (solo si sigue pendiente). Sus líneas se borran solas (ON DELETE CASCADE)
    // Al desaparecer el pedido, su presupuesto vuelve a poder "Enviarse a pedido"
    public function borrarPedidoCliente(int $id_pedido): bool {
        $stmt = $this->dbh->prepare("delete from pedidos_cliente
                                     where id_pedido_cliente = :id_pedido and estado = 'pendiente'");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // ===================== PROVEEDORES =====================

    // Busca proveedores por nombre, CIF, persona de contacto, email o teléfono ("" = todos)
    // Cada proveedor trae cuántos pedidos le hemos hecho y cuántos productos nos suministra
    public function buscarProveedores(string $texto): array {
        $tablaresu = [];
        $sql = "select pv.*,
                       (select count(*) from pedidos_proveedor pp where pp.id_proveedor = pv.id_proveedor) as num_pedidos,
                       (select count(*) from productos p where p.id_proveedor = pv.id_proveedor) as num_productos
                from proveedores pv";
        $parametros = [];

        if ($texto != ""){
            $sql .= " where (pv.nombre like :texto1 or pv.cif like :texto2 or pv.contacto like :texto3
                             or pv.email like :texto4 or pv.telefono like :texto5)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
            $parametros[":texto4"] = $patron;
            $parametros[":texto5"] = $patron;
        }

        $sql .= " order by pv.nombre";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Proveedor');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Devuelve un proveedor por su id (con sus contadores), o false si no existe
    public function getProveedor(int $id_proveedor){
        $prov = false;
        $stmt = $this->dbh->prepare("select pv.*,
                                            (select count(*) from pedidos_proveedor pp where pp.id_proveedor = pv.id_proveedor) as num_pedidos,
                                            (select count(*) from productos p where p.id_proveedor = pv.id_proveedor) as num_productos
                                     from proveedores pv
                                     where pv.id_proveedor = :id_proveedor");
        $stmt->bindValue(":id_proveedor", $id_proveedor);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Proveedor');
        if ($stmt->execute()){
            $prov = $stmt->fetch();
        }
        return $prov;
    }

    // Devuelve true si ya existe OTRO proveedor con ese CIF (al editar no se compara consigo mismo)
    public function existeCif(string $cif, int $id_excluir = 0): bool {
        $stmt = $this->dbh->prepare("select count(*) from proveedores
                                     where cif = :cif and id_proveedor <> :id_excluir");
        $stmt->bindValue(":cif", $cif);
        $stmt->bindValue(":id_excluir", $id_excluir);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    // Inserta un proveedor nuevo. Devuelve true si se ha insertado
    public function insertarProveedor(Proveedor $prov): bool {
        $stmt = $this->dbh->prepare("insert into proveedores
                                     (nombre, cif, contacto, email, telefono, direccion)
                                     values
                                     (:nombre, :cif, :contacto, :email, :telefono, :direccion)");
        $stmt->bindValue(":nombre", $prov->nombre);
        $stmt->bindValue(":cif", $prov->cif);
        $stmt->bindValue(":contacto", $prov->contacto);
        $stmt->bindValue(":email", $prov->email);
        $stmt->bindValue(":telefono", $prov->telefono);
        $stmt->bindValue(":direccion", $prov->direccion);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Modifica un proveedor. Devuelve true si la consulta se ha ejecutado bien
    public function modificarProveedor(Proveedor $prov): bool {
        $stmt = $this->dbh->prepare("update proveedores set
                                        nombre = :nombre,
                                        cif = :cif,
                                        contacto = :contacto,
                                        email = :email,
                                        telefono = :telefono,
                                        direccion = :direccion
                                     where id_proveedor = :id_proveedor");
        $stmt->bindValue(":nombre", $prov->nombre);
        $stmt->bindValue(":cif", $prov->cif);
        $stmt->bindValue(":contacto", $prov->contacto);
        $stmt->bindValue(":email", $prov->email);
        $stmt->bindValue(":telefono", $prov->telefono);
        $stmt->bindValue(":direccion", $prov->direccion);
        $stmt->bindValue(":id_proveedor", $prov->id_proveedor);
        return $stmt->execute();
    }

    // Borra un proveedor. Sus productos se quedan sin proveedor habitual (ON DELETE SET NULL).
    // Si tiene pedidos, la BD no deja borrarlo (ON DELETE RESTRICT): salta una excepción y devuelvo false
    public function borrarProveedor(int $id_proveedor): bool {
        try {
            $stmt = $this->dbh->prepare("delete from proveedores where id_proveedor = :id_proveedor");
            $stmt->bindValue(":id_proveedor", $id_proveedor);
            $stmt->execute();
            return $stmt->rowCount() === 1;
        } catch (PDOException $e){
            return false;
        }
    }

    // Productos que nos suministra un proveedor (los que lo tienen como proveedor habitual)
    public function getProductosDeProveedor(int $id_proveedor): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select p.*, c.nombre as categoria
                                     from productos p
                                     left join categorias c on p.id_categoria = c.id_categoria
                                     where p.id_proveedor = :id_proveedor
                                     order by p.codigo");
        $stmt->bindValue(":id_proveedor", $id_proveedor);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Producto');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // ===================== REPONER STOCK (PEDIDO DESDE BAJO MÍNIMO) =====================

    // Proveedores que tienen productos por debajo del mínimo, con cuántos son cada uno
    // Devuelve arrays: [ ["id_proveedor" => 1, "nombre" => "...", "productos" => 3], ... ]
    public function getProveedoresBajoMinimo(): array {
        $stmt = $this->dbh->prepare("select pv.id_proveedor, pv.nombre, count(*) as productos
                                     from productos p
                                     join proveedores pv on pv.id_proveedor = p.id_proveedor
                                     where p.stock < p.stock_minimo
                                     group by pv.id_proveedor, pv.nombre
                                     order by pv.nombre");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cuántos productos bajo mínimo NO tienen proveedor habitual (no se pueden pedir solos)
    public function contarBajoMinimoSinProveedor(): int {
        $stmt = $this->dbh->prepare("select count(*) from productos
                                     where stock < stock_minimo and id_proveedor is null");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // Productos de un proveedor que están bajo mínimo, con lo que YA está pedido y aún no ha llegado
    // (líneas de sus pedidos en borrador, enviados o recibidos en parte). Así no se pide dos veces lo mismo.
    // Devuelve arrays con: id_producto, codigo, nombre, precio_compra, stock, stock_minimo, pendiente
    public function getBajoMinimoDeProveedor(int $id_proveedor): array {
        $stmt = $this->dbh->prepare("select p.id_producto, p.codigo, p.nombre, p.precio_compra, p.stock, p.stock_minimo,
                                            coalesce((select sum(l.cantidad - l.cantidad_recibida)
                                                      from lineas_pedido_proveedor l
                                                      join pedidos_proveedor pp on pp.id_pedido_proveedor = l.id_pedido_proveedor
                                                      where l.id_producto = p.id_producto
                                                        and pp.estado in ('borrador', 'enviado', 'parcial')), 0) as pendiente
                                     from productos p
                                     where p.id_proveedor = :id_proveedor and p.stock < p.stock_minimo
                                     order by p.codigo");
        $stmt->bindValue(":id_proveedor", $id_proveedor);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ===================== PEDIDOS A PROVEEDOR =====================

    // Parte común de las consultas de pedidos a proveedor: el pedido + los datos de su proveedor
    private function sqlPedidosProveedor(): string {
        return "select pp.*, pv.nombre as proveedor_nombre, pv.cif as proveedor_cif, pv.contacto as proveedor_contacto,
                       pv.email as proveedor_email, pv.telefono as proveedor_telefono, pv.direccion as proveedor_direccion
                from pedidos_proveedor pp
                join proveedores pv on pv.id_proveedor = pp.id_proveedor";
    }

    // Guarda un pedido a proveedor NUEVO (en estado borrador) con sus líneas, en una TRANSACCIÓN
    // Devuelve el id del pedido, o false si algo ha fallado
    public function insertarPedidoProveedor(array $borrador, float $total, int $id_usuario){
        try {
            $this->dbh->beginTransaction();

            $anio = (int) substr($borrador['fecha'], 0, 4);
            [$secuencia, $numero] = $this->siguienteNumero("pedidos_proveedor", $anio);

            $stmt = $this->dbh->prepare("insert into pedidos_proveedor
                (anio, secuencia, numero, fecha, estado, id_proveedor, condiciones, total, id_usuario)
                values
                (:anio, :secuencia, :numero, :fecha, 'borrador', :id_proveedor, :condiciones, :total, :id_usuario)");
            $stmt->bindValue(":anio", $anio);
            $stmt->bindValue(":secuencia", $secuencia);
            $stmt->bindValue(":numero", $numero);
            $stmt->bindValue(":fecha", $borrador['fecha']);
            $stmt->bindValue(":id_proveedor", $borrador['id_proveedor']);
            $stmt->bindValue(":condiciones", $borrador['condiciones'] == "" ? null : $borrador['condiciones']);
            $stmt->bindValue(":total", $total);
            $stmt->bindValue(":id_usuario", $id_usuario);
            $stmt->execute();
            $id_pedido = (int) $this->dbh->lastInsertId();

            $this->insertarLineas("lineas_pedido_proveedor", "id_pedido_proveedor", $id_pedido, $borrador['lineas']);

            $this->dbh->commit();
            return $id_pedido;

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // Guarda los cambios de un pedido a proveedor (solo si sigue en BORRADOR), en una TRANSACCIÓN
    public function actualizarPedidoProveedor(int $id_pedido, array $borrador, float $total): bool {
        try {
            $this->dbh->beginTransaction();

            // Bloqueo el pedido y compruebo que sigue siendo un borrador
            $stmt = $this->dbh->prepare("select estado from pedidos_proveedor where id_pedido_proveedor = :id_pedido for update");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();
            if ($stmt->fetchColumn() !== "borrador"){
                $this->dbh->rollBack();
                return false;
            }

            $stmt = $this->dbh->prepare("update pedidos_proveedor set
                    fecha = :fecha,
                    id_proveedor = :id_proveedor,
                    condiciones = :condiciones,
                    total = :total
                where id_pedido_proveedor = :id_pedido");
            $stmt->bindValue(":fecha", $borrador['fecha']);
            $stmt->bindValue(":id_proveedor", $borrador['id_proveedor']);
            $stmt->bindValue(":condiciones", $borrador['condiciones'] == "" ? null : $borrador['condiciones']);
            $stmt->bindValue(":total", $total);
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();

            // Las líneas se borran y se vuelven a insertar (igual que en presupuestos y pedidos de cliente)
            $stmt = $this->dbh->prepare("delete from lineas_pedido_proveedor where id_pedido_proveedor = :id_pedido");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();

            $this->insertarLineas("lineas_pedido_proveedor", "id_pedido_proveedor", $id_pedido, $borrador['lineas']);

            $this->dbh->commit();
            return true;

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // Busca pedidos a proveedor por número, nombre o CIF del proveedor, y por estado ("" = todos)
    public function buscarPedidosProveedor(string $texto, string $estado): array {
        $tablaresu = [];
        $sql = $this->sqlPedidosProveedor() . " where 1 = 1";
        $parametros = [];

        if ($texto != ""){
            $sql .= " and (pp.numero like :texto1 or pv.nombre like :texto2 or pv.cif like :texto3)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
        }

        if ($estado != ""){
            $sql .= " and pp.estado = :estado";
            $parametros[":estado"] = $estado;
        }

        $sql .= " order by pp.anio desc, pp.secuencia desc";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'PedidoProveedor');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Cuántos pedidos a proveedor hay de cada estado (para las pestañas), con la búsqueda aplicada
    public function contarPedidosProveedorPorEstado(string $texto): array {
        $totales = ["borrador" => 0, "enviado" => 0, "parcial" => 0, "recibido" => 0, "cerrado" => 0, "cancelado" => 0];
        $sql = "select pp.estado, count(*) as total
                from pedidos_proveedor pp
                join proveedores pv on pv.id_proveedor = pp.id_proveedor";
        $parametros = [];

        if ($texto != ""){
            $sql .= " where (pp.numero like :texto1 or pv.nombre like :texto2 or pv.cif like :texto3)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
        }

        $sql .= " group by pp.estado";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila){
            $totales[$fila['estado']] = $fila['total'];
        }
        return $totales;
    }

    // Devuelve un pedido a proveedor por su id (con los datos de su proveedor), o false
    public function getPedidoProveedor(int $id_pedido){
        $ped = false;
        $stmt = $this->dbh->prepare($this->sqlPedidosProveedor() . " where pp.id_pedido_proveedor = :id_pedido");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'PedidoProveedor');
        if ($stmt->execute()){
            $ped = $stmt->fetch();
        }
        return $ped;
    }

    // Líneas de un pedido a proveedor en su orden (arrays, como las de los otros documentos)
    public function getLineasPedidoProveedor(int $id_pedido): array {
        $stmt = $this->dbh->prepare("select * from lineas_pedido_proveedor
                                     where id_pedido_proveedor = :id_pedido
                                     order by orden");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Pedidos hechos a un proveedor, del más reciente al más antiguo
    public function getPedidosDeProveedor(int $id_proveedor): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare($this->sqlPedidosProveedor() . "
                                     where pp.id_proveedor = :id_proveedor
                                     order by pp.fecha desc, pp.id_pedido_proveedor desc");
        $stmt->bindValue(":id_proveedor", $id_proveedor);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'PedidoProveedor');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Marca un pedido como ENVIADO al proveedor (solo si era un borrador). Devuelve true si ha cambiado
    // El "and estado = 'borrador'" hace la comprobación en la misma orden: si otra persona ya lo ha
    // enviado, no se cambia ninguna fila y devuelve false
    public function marcarPedidoProveedorEnviado(int $id_pedido): bool {
        $stmt = $this->dbh->prepare("update pedidos_proveedor set estado = 'enviado'
                                     where id_pedido_proveedor = :id_pedido and estado = 'borrador'");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Borra un pedido a proveedor (solo si es un borrador). Sus líneas se borran solas (ON DELETE CASCADE)
    public function borrarPedidoProveedor(int $id_pedido): bool {
        $stmt = $this->dbh->prepare("delete from pedidos_proveedor
                                     where id_pedido_proveedor = :id_pedido and estado = 'borrador'");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // ===================== RECEPCIONES DE PEDIDOS A PROVEEDOR =====================

    // Registra lo que ha llegado de un pedido a proveedor, todo en una TRANSACCIÓN.
    //   $cantidades: [id_linea => unidades que llegan ahora] (solo las mayores que 0)
    // Por cada línea: suma lo recibido, sube el stock y apunta una ENTRADA en movimientos
    // enlazada con el pedido. Al final el pedido pasa a "parcial" o a "recibido".
    // Devuelve el estado nuevo ("parcial" o "recibido"), o false si algo no cuadra
    public function registrarRecepcion(int $id_pedido, array $cantidades, int $id_usuario, string $observaciones){
        try {
            $this->dbh->beginTransaction();

            // 1. Bloqueo el pedido (FOR UPDATE) y compruebo que está esperando mercancía
            $stmt = $this->dbh->prepare("select estado from pedidos_proveedor
                                         where id_pedido_proveedor = :id_pedido for update");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();
            if (!in_array($stmt->fetchColumn(), ["enviado", "parcial"])){
                $this->dbh->rollBack();
                return false;
            }

            // 2. Preparo las consultas una vez y las ejecuto para cada línea
            $stmtLinea = $this->dbh->prepare("select id_producto, cantidad, cantidad_recibida
                                              from lineas_pedido_proveedor
                                              where id_linea = :id_linea and id_pedido_proveedor = :id_pedido
                                                and tipo = 'producto'
                                              for update");
            $stmtRecibida = $this->dbh->prepare("update lineas_pedido_proveedor
                                                 set cantidad_recibida = cantidad_recibida + :cantidad
                                                 where id_linea = :id_linea");
            $stmtStock = $this->dbh->prepare("update productos set stock = stock + :cantidad
                                              where id_producto = :id_producto");
            $stmtMovimiento = $this->dbh->prepare("insert into movimientos
                                                   (id_producto, tipo, cantidad, observaciones, id_usuario, id_pedido_proveedor)
                                                   values
                                                   (:id_producto, 'entrada', :cantidad, :observaciones, :id_usuario, :id_pedido)");

            foreach ($cantidades as $id_linea => $cantidad){
                $stmtLinea->bindValue(":id_linea", $id_linea);
                $stmtLinea->bindValue(":id_pedido", $id_pedido);
                $stmtLinea->execute();
                $linea = $stmtLinea->fetch(PDO::FETCH_ASSOC);

                // La línea tiene que ser de este pedido y no puede llegar más de lo que falta
                if (!$linea || $cantidad < 1 || $cantidad > $linea['cantidad'] - $linea['cantidad_recibida']){
                    $this->dbh->rollBack();
                    return false;
                }

                $stmtRecibida->bindValue(":cantidad", $cantidad);
                $stmtRecibida->bindValue(":id_linea", $id_linea);
                $stmtRecibida->execute();

                $stmtStock->bindValue(":cantidad", $cantidad);
                $stmtStock->bindValue(":id_producto", $linea['id_producto']);
                $stmtStock->execute();

                $stmtMovimiento->bindValue(":id_producto", $linea['id_producto']);
                $stmtMovimiento->bindValue(":cantidad", $cantidad);
                $stmtMovimiento->bindValue(":observaciones", $observaciones);
                $stmtMovimiento->bindValue(":id_usuario", $id_usuario);
                $stmtMovimiento->bindValue(":id_pedido", $id_pedido);
                $stmtMovimiento->execute();
            }

            // 3. Estado nuevo: si ya no falta nada en ninguna línea, está recibido; si no, en parte
            $stmt = $this->dbh->prepare("select coalesce(sum(cantidad - cantidad_recibida), 0)
                                         from lineas_pedido_proveedor
                                         where id_pedido_proveedor = :id_pedido and tipo = 'producto'");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();
            $estado = ($stmt->fetchColumn() == 0) ? "recibido" : "parcial";

            $stmt = $this->dbh->prepare("update pedidos_proveedor set estado = :estado where id_pedido_proveedor = :id_pedido");
            $stmt->bindValue(":estado", $estado);
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();

            $this->dbh->commit();
            return $estado;

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // Cambia el estado de un pedido a proveedor SOLO si está en el estado que esperamos.
    // La comprobación va en el mismo UPDATE (and estado = :actual): si otra persona lo ha
    // cambiado antes, no se toca ninguna fila y devuelve false.
    //   Cerrar con faltas: "parcial" -> "cerrado"      Cancelar: "enviado" -> "cancelado"
    public function cambiarEstadoPedidoProveedor(int $id_pedido, string $estadoActual, string $estadoNuevo): bool {
        $stmt = $this->dbh->prepare("update pedidos_proveedor set estado = :nuevo
                                     where id_pedido_proveedor = :id_pedido and estado = :actual");
        $stmt->bindValue(":nuevo", $estadoNuevo);
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->bindValue(":actual", $estadoActual);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Entradas de stock que ha generado un pedido a proveedor (sus recepciones), de la más nueva a la más antigua
    public function getRecepcionesPedidoProveedor(int $id_pedido): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select m.*, p.codigo, p.nombre, u.nombre as usuario
                                     from movimientos m
                                     join productos p on m.id_producto = p.id_producto
                                     left join usuarios u on m.id_usuario = u.id_usuario
                                     where m.id_pedido_proveedor = :id_pedido
                                     order by m.fecha desc, m.id_movimiento desc");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Movimiento');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // =========================================================
    // SERVIR PEDIDOS DE CLIENTE (Fase 7c)
    // =========================================================

    // Líneas de un pedido de cliente con el stock actual de cada producto (para la pantalla "Servir pedido")
    public function getLineasParaServir(int $id_pedido): array {
        $stmt = $this->dbh->prepare("select l.*, p.stock
                                     from lineas_pedido_cliente l
                                     left join productos p on l.id_producto = p.id_producto
                                     where l.id_pedido_cliente = :id_pedido
                                     order by l.orden");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // SERVIR un pedido de cliente: todo en una transacción (o se guarda todo o nada)
    // $cantidades = [id_linea => unidades que salen ahora]
    // Por cada línea: resta el stock (solo si hay suficiente), suma cantidad_servida
    // y guarda una SALIDA en movimientos con el id del pedido.
    // Devuelve el estado nuevo ("parcial" o "servido") o false si algo no cuadra
    // Las líneas libres no salen del almacén: no cuentan para saber si está servido
    public function registrarServicio(int $id_pedido, array $cantidades, int $id_usuario, string $observaciones){
        try {
            $this->dbh->beginTransaction();

            // 1. Bloqueo el pedido (FOR UPDATE) y compruebo que se puede servir
            $stmt = $this->dbh->prepare("select estado from pedidos_cliente
                                         where id_pedido_cliente = :id_pedido for update");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();
            if (!in_array($stmt->fetchColumn(), ["pendiente", "parcial"])){
                $this->dbh->rollBack();
                return false;
            }

            // 2. Preparo las consultas una vez y las ejecuto para cada línea
            $stmtLinea = $this->dbh->prepare("select id_producto, cantidad, cantidad_servida
                                              from lineas_pedido_cliente
                                              where id_linea = :id_linea and id_pedido_cliente = :id_pedido
                                                and tipo = 'producto'
                                              for update");
            // "stock >= :necesario": si no hay suficiente no se toca nada (rowCount = 0) y se deshace todo
            $stmtStock = $this->dbh->prepare("update productos set stock = stock - :cantidad
                                              where id_producto = :id_producto and stock >= :necesario");
            $stmtServida = $this->dbh->prepare("update lineas_pedido_cliente
                                                set cantidad_servida = cantidad_servida + :cantidad
                                                where id_linea = :id_linea");
            $stmtMovimiento = $this->dbh->prepare("insert into movimientos
                                                   (id_producto, tipo, cantidad, observaciones, id_usuario, id_pedido_cliente)
                                                   values
                                                   (:id_producto, 'salida', :cantidad, :observaciones, :id_usuario, :id_pedido)");

            foreach ($cantidades as $id_linea => $cantidad){
                $stmtLinea->bindValue(":id_linea", $id_linea);
                $stmtLinea->bindValue(":id_pedido", $id_pedido);
                $stmtLinea->execute();
                $linea = $stmtLinea->fetch(PDO::FETCH_ASSOC);

                // La línea tiene que ser de este pedido y no puede salir más de lo que falta
                if (!$linea || $cantidad < 1 || $cantidad > $linea['cantidad'] - $linea['cantidad_servida']){
                    $this->dbh->rollBack();
                    return false;
                }

                $stmtStock->bindValue(":cantidad", $cantidad);
                $stmtStock->bindValue(":id_producto", $linea['id_producto']);
                $stmtStock->bindValue(":necesario", $cantidad);
                $stmtStock->execute();
                if ($stmtStock->rowCount() != 1){
                    // No hay stock suficiente (puede que alguien lo haya gastado mientras tanto)
                    $this->dbh->rollBack();
                    return false;
                }

                $stmtServida->bindValue(":cantidad", $cantidad);
                $stmtServida->bindValue(":id_linea", $id_linea);
                $stmtServida->execute();

                $stmtMovimiento->bindValue(":id_producto", $linea['id_producto']);
                $stmtMovimiento->bindValue(":cantidad", $cantidad);
                $stmtMovimiento->bindValue(":observaciones", $observaciones);
                $stmtMovimiento->bindValue(":id_usuario", $id_usuario);
                $stmtMovimiento->bindValue(":id_pedido", $id_pedido);
                $stmtMovimiento->execute();
            }

            // 3. Estado nuevo: si a ningún producto le falta nada, está servido; si no, servido en parte
            $stmt = $this->dbh->prepare("select coalesce(sum(cantidad - cantidad_servida), 0)
                                         from lineas_pedido_cliente
                                         where id_pedido_cliente = :id_pedido and tipo = 'producto'");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();
            $estado = ($stmt->fetchColumn() == 0) ? "servido" : "parcial";

            $stmt = $this->dbh->prepare("update pedidos_cliente set estado = :estado where id_pedido_cliente = :id_pedido");
            $stmt->bindValue(":estado", $estado);
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();

            $this->dbh->commit();
            return $estado;

        } catch (PDOException $e){
            $this->dbh->rollBack();
            return false;
        }
    }

    // CANCELAR un pedido de cliente: solo si está pendiente (no ha salido nada del almacén)
    public function cancelarPedidoCliente(int $id_pedido): bool {
        $stmt = $this->dbh->prepare("update pedidos_cliente set estado = 'cancelado'
                                     where id_pedido_cliente = :id_pedido and estado = 'pendiente'");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Salidas de stock que ha generado un pedido de cliente (sus entregas), de la más nueva a la más antigua
    public function getSalidasPedidoCliente(int $id_pedido): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select m.*, p.codigo, p.nombre, u.nombre as usuario
                                     from movimientos m
                                     join productos p on m.id_producto = p.id_producto
                                     left join usuarios u on m.id_usuario = u.id_usuario
                                     where m.id_pedido_cliente = :id_pedido
                                     order by m.fecha desc, m.id_movimiento desc");
        $stmt->bindValue(":id_pedido", $id_pedido);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Movimiento');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // =========================================================
    // INFORMES Y EXPORTAR A EXCEL (Fase 8)
    // =========================================================

    // Unidades que han entrado y salido cada mes desde una fecha ("2026-01-01")
    // Devuelve una fila por mes que tenga movimientos: ["mes" => "2026-03", "entradas" => 40, "salidas" => 25]
    // (los meses sin movimientos no salen: el controlador los rellena con 0)
    public function getMovimientosPorMes(string $desde): array {
        $stmt = $this->dbh->prepare("select date_format(fecha, '%Y-%m') as mes,
                                            sum(case when tipo = 'entrada' then cantidad else 0 end) as entradas,
                                            sum(case when tipo = 'salida' then cantidad else 0 end) as salidas
                                     from movimientos
                                     where fecha >= :desde
                                     group by mes
                                     order by mes");
        $stmt->bindValue(":desde", $desde . " 00:00:00");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Los productos con más unidades de salida desde una fecha (los $cuantos primeros)
    public function getProductosMasSalidas(string $desde, int $cuantos): array {
        $stmt = $this->dbh->prepare("select p.codigo, p.nombre, sum(m.cantidad) as unidades
                                     from movimientos m
                                     join productos p on m.id_producto = p.id_producto
                                     where m.tipo = 'salida' and m.fecha >= :desde
                                     group by p.id_producto, p.codigo, p.nombre
                                     order by unidades desc, p.codigo
                                     limit :cuantos");
        $stmt->bindValue(":desde", $desde . " 00:00:00");
        // LIMIT necesita un número de verdad, no un texto: por eso PDO::PARAM_INT
        $stmt->bindValue(":cuantos", $cuantos, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lo que vale el stock de cada categoría a precio de compra (stock x precio_compra), de más a menos
    //   $precio: "precio_compra" (lo que nos costó, para el administrador) o "precio_venta" (PVP, para los empleados)
    //   El nombre de la columna va pegado en el SQL, por eso solo se aceptan esos dos
    public function getValorStockPorCategoria(string $precio = "precio_compra"): array {
        if (!in_array($precio, ["precio_compra", "precio_venta"])){
            $precio = "precio_compra";
        }
        $stmt = $this->dbh->prepare("select coalesce(c.nombre, 'Sin categoría') as categoria,
                                            sum(p.stock * p.$precio) as valor,
                                            sum(p.stock) as unidades
                                     from productos p
                                     left join categorias c on p.id_categoria = c.id_categoria
                                     group by c.id_categoria, c.nombre
                                     order by valor desc");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Cuántos presupuestos hay en cada estado y cuánto suman: ["borrador" => ["num" => 3, "importe" => 450.0], ...]
    public function getPresupuestosPorEstado(): array {
        $resultado = [];
        foreach (["borrador", "enviado", "aceptado", "rechazado"] as $estado){
            $resultado[$estado] = ["num" => 0, "importe" => 0.0];   // los estados sin presupuestos salen con 0
        }
        $stmt = $this->dbh->prepare("select estado, count(*) as num, sum(total) as importe
                                     from presupuestos
                                     group by estado");
        $stmt->execute();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila){
            $resultado[$fila['estado']] = ["num" => (int) $fila['num'], "importe" => (float) $fila['importe']];
        }
        return $resultado;
    }

    // Cuántos productos están por debajo de su stock mínimo
    public function contarProductosBajoMinimo(): int {
        $stmt = $this->dbh->prepare("select count(*) from productos where stock < stock_minimo");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // Unidades que han entrado o salido (según $tipo) desde una fecha
    public function sumarMovimientosDesde(string $tipo, string $desde): int {
        $stmt = $this->dbh->prepare("select coalesce(sum(cantidad), 0) from movimientos
                                     where tipo = :tipo and fecha >= :desde");
        $stmt->bindValue(":tipo", $tipo);
        $stmt->bindValue(":desde", $desde . " 00:00:00");
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    // Todos los productos con el nombre de su categoría y de su proveedor (para exportar el inventario a Excel)
    public function getInventario(): array {
        $stmt = $this->dbh->prepare("select p.*, c.nombre as categoria, pr.nombre as proveedor
                                     from productos p
                                     left join categorias c on p.id_categoria = c.id_categoria
                                     left join proveedores pr on p.id_proveedor = pr.id_proveedor
                                     order by p.codigo");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // ===================== FACTURAS =====================

    // Condición SQL de cada pestaña del listado ("vencida" no se guarda: se calcula con la fecha de hoy)
    private function sqlEstadoFactura(string $estado): string {
        $condiciones = [
            "pendiente" => "f.estado = 'pendiente' and f.vencimiento >= curdate()",
            "vencida"   => "f.estado = 'pendiente' and f.vencimiento < curdate()",
            "cobrada"   => "f.estado = 'cobrada'",
        ];
        return $condiciones[$estado];
    }

    // Crea la factura de un pedido SERVIDO, en una TRANSACCIÓN
    //   $datos: cliente_nif, cliente_direccion (pueden venir completados a mano), vencimiento, forma_pago
    //   $totales: lo que devuelve calcularTotales() con las líneas del pedido
    // Devuelve el id de la factura, o false si no se puede (no está servido, ya tiene factura...)
    public function crearFacturaDesdePedido(int $id_pedido, array $datos, array $totales, int $id_usuario){
        try {
            $this->dbh->beginTransaction();

            // 1. Bloqueo el pedido (FOR UPDATE) y compruebo que está servido y sin factura
            $stmt = $this->dbh->prepare("select estado,
                                                (select count(*) from facturas f where f.id_pedido_cliente = pc.id_pedido_cliente) as facturas
                                         from pedidos_cliente pc
                                         where pc.id_pedido_cliente = :id_pedido for update");
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$fila || $fila['estado'] != "servido" || $fila['facturas'] > 0){
                $this->dbh->rollBack();
                return false;
            }

            // 2. Número: la fecha de la factura es hoy, así que el año también
            $anio = (int) date("Y");
            [$secuencia, $numero] = $this->siguienteNumero("facturas", $anio);

            // 3. Cabecera: copia del pedido + NIF/dirección (completados si faltaban) + vencimiento y totales
            $stmt = $this->dbh->prepare("insert into facturas
                    (anio, secuencia, numero, fecha, vencimiento, forma_pago, estado, id_pedido_cliente, id_cliente,
                     cliente_nombre, cliente_nif, cliente_direccion, cliente_email, cliente_telefono,
                     condiciones, base, cuota_iva, total, id_usuario)
                select :anio, :secuencia, :numero, curdate(), :vencimiento, :forma_pago, 'pendiente', id_pedido_cliente, id_cliente,
                       cliente_nombre, :nif, :direccion, cliente_email, cliente_telefono,
                       condiciones, :base, :cuota_iva, :total, :id_usuario
                from pedidos_cliente
                where id_pedido_cliente = :id_pedido");
            $stmt->bindValue(":anio", $anio);
            $stmt->bindValue(":secuencia", $secuencia);
            $stmt->bindValue(":numero", $numero);
            $stmt->bindValue(":vencimiento", $datos['vencimiento']);
            $stmt->bindValue(":forma_pago", $datos['forma_pago']);
            $stmt->bindValue(":nif", $datos['cliente_nif']);
            $stmt->bindValue(":direccion", $datos['cliente_direccion']);
            $stmt->bindValue(":base", $totales['base']);
            $stmt->bindValue(":cuota_iva", array_sum($totales['ivas']));
            $stmt->bindValue(":total", $totales['total']);
            $stmt->bindValue(":id_usuario", $id_usuario);
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();
            $id_factura = (int) $this->dbh->lastInsertId();

            // 4. Líneas: las del pedido, en el mismo orden
            $stmt = $this->dbh->prepare("insert into lineas_factura
                    (id_factura, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario, descuento, iva)
                select :id_factura, orden, tipo, id_producto, codigo, descripcion, cantidad, precio_unitario, descuento, iva
                from lineas_pedido_cliente
                where id_pedido_cliente = :id_pedido");
            $stmt->bindValue(":id_factura", $id_factura);
            $stmt->bindValue(":id_pedido", $id_pedido);
            $stmt->execute();

            $this->dbh->commit();
            return $id_factura;

        } catch (PDOException $e){
            // Por ejemplo, si dos personas pulsan a la vez: el UNIQUE de id_pedido_cliente lo impide
            $this->dbh->rollBack();
            return false;
        }
    }

    // Una factura con el número de su pedido, o false si no existe
    public function getFactura(int $id_factura){
        $fac = false;
        $stmt = $this->dbh->prepare("select f.*, pc.numero as numero_pedido
                                     from facturas f
                                     join pedidos_cliente pc on pc.id_pedido_cliente = f.id_pedido_cliente
                                     where f.id_factura = :id_factura");
        $stmt->bindValue(":id_factura", $id_factura);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Factura');
        if ($stmt->execute()){
            $fac = $stmt->fetch();
        }
        return $fac;
    }

    // Líneas de una factura en su orden (arrays, igual que las de los pedidos)
    public function getLineasFactura(int $id_factura): array {
        $stmt = $this->dbh->prepare("select * from lineas_factura
                                     where id_factura = :id_factura
                                     order by orden");
        $stmt->bindValue(":id_factura", $id_factura);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Busca facturas por número, cliente, NIF o número de pedido, y por estado
    //   $estado: "" (todas), "pendiente" (sin cobrar y en plazo), "vencida" o "cobrada"
    public function buscarFacturas(string $texto, string $estado): array {
        $tablaresu = [];
        $sql = "select f.*, pc.numero as numero_pedido
                from facturas f
                join pedidos_cliente pc on pc.id_pedido_cliente = f.id_pedido_cliente
                where 1 = 1";
        $parametros = [];

        if ($texto != ""){
            $sql .= " and (f.numero like :texto1 or f.cliente_nombre like :texto2 or f.cliente_nif like :texto3 or pc.numero like :texto4)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
            $parametros[":texto4"] = $patron;
        }

        if ($estado != ""){
            $sql .= " and " . $this->sqlEstadoFactura($estado);
        }

        $sql .= " order by f.anio desc, f.secuencia desc";

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Factura');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Para las pestañas: cuántas facturas hay en cada estado (con la búsqueda aplicada)
    public function contarFacturasPorEstado(string $texto): array {
        $sql = "select coalesce(sum(" . $this->sqlEstadoFactura("pendiente") . "), 0) as pendiente,
                       coalesce(sum(" . $this->sqlEstadoFactura("vencida") . "), 0) as vencida,
                       coalesce(sum(" . $this->sqlEstadoFactura("cobrada") . "), 0) as cobrada
                from facturas f
                join pedidos_cliente pc on pc.id_pedido_cliente = f.id_pedido_cliente";
        $parametros = [];

        if ($texto != ""){
            $sql .= " where (f.numero like :texto1 or f.cliente_nombre like :texto2 or f.cliente_nif like :texto3 or pc.numero like :texto4)";
            $patron = "%" . $this->escaparLike($texto) . "%";
            $parametros[":texto1"] = $patron;
            $parametros[":texto2"] = $patron;
            $parametros[":texto3"] = $patron;
            $parametros[":texto4"] = $patron;
        }

        $stmt = $this->dbh->prepare($sql);
        foreach ($parametros as $nombre => $valor){
            $stmt->bindValue($nombre, $valor);
        }
        $stmt->execute();
        return array_map("intval", $stmt->fetch(PDO::FETCH_ASSOC));
    }

    // Tarjetas de resumen: lo pendiente de cobro, lo vencido y lo facturado este mes
    public function resumenFacturas(): array {
        $stmt = $this->dbh->prepare("select
                    coalesce(sum(case when f.estado = 'pendiente' then f.total end), 0) as pendiente,
                    coalesce(sum(case when " . $this->sqlEstadoFactura("vencida") . " then f.total end), 0) as vencido,
                    coalesce(sum(" . $this->sqlEstadoFactura("vencida") . "), 0) as num_vencidas,
                    coalesce(sum(case when f.fecha >= date_format(curdate(), '%Y-%m-01') then f.total end), 0) as mes,
                    coalesce(sum(f.fecha >= date_format(curdate(), '%Y-%m-01')), 0) as num_mes
                from facturas f");
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Marca una factura como cobrada en esa fecha. Solo si estaba pendiente
    // (el "where estado" evita cobrarla dos veces si dos personas pulsan a la vez)
    public function cobrarFactura(int $id_factura, string $fecha_cobro): bool {
        $stmt = $this->dbh->prepare("update facturas set estado = 'cobrada', fecha_cobro = :fecha_cobro
                                     where id_factura = :id_factura and estado = 'pendiente'");
        $stmt->bindValue(":fecha_cobro", $fecha_cobro);
        $stmt->bindValue(":id_factura", $id_factura);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Deshace el cobro (por si se marcó por error): vuelve a pendiente
    public function anularCobroFactura(int $id_factura): bool {
        $stmt = $this->dbh->prepare("update facturas set estado = 'pendiente', fecha_cobro = null
                                     where id_factura = :id_factura and estado = 'cobrada'");
        $stmt->bindValue(":id_factura", $id_factura);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Facturas de un cliente, de la más reciente a la más antigua
    public function getFacturasDeCliente(int $id_cliente): array {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select f.*, pc.numero as numero_pedido
                                     from facturas f
                                     join pedidos_cliente pc on pc.id_pedido_cliente = f.id_pedido_cliente
                                     where f.id_cliente = :id_cliente
                                     order by f.anio desc, f.secuencia desc");
        $stmt->bindValue(":id_cliente", $id_cliente);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Factura');
        if ($stmt->execute()){
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

}
