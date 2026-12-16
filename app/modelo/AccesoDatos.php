<?php
require_once __DIR__ . "/../../config.php";
require_once __DIR__ . "/Producto.php";
require_once __DIR__ . "/Categoria.php";
require_once __DIR__ . "/Movimiento.php";
require_once __DIR__ . "/Usuario.php";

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
                                     (codigo, nombre, id_categoria, precio_compra, precio_venta, stock, stock_minimo)
                                     values
                                     (:codigo, :nombre, :id_categoria, :precio_compra, :precio_venta, :stock, :stock_minimo)");
        $stmt->bindValue(":codigo", $pro->codigo);
        $stmt->bindValue(":nombre", $pro->nombre);
        $stmt->bindValue(":id_categoria", $pro->id_categoria);
        $stmt->bindValue(":precio_compra", $pro->precio_compra);
        $stmt->bindValue(":precio_venta", $pro->precio_venta);
        $stmt->bindValue(":stock", $pro->stock);
        $stmt->bindValue(":stock_minimo", $pro->stock_minimo);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Modifica un producto. Devuelve true si la consulta se ha ejecutado bien
    public function modificarProducto(Producto $pro): bool {
        $stmt = $this->dbh->prepare("update productos set
                                        codigo = :codigo,
                                        nombre = :nombre,
                                        id_categoria = :id_categoria,
                                        precio_compra = :precio_compra,
                                        precio_venta = :precio_venta,
                                        stock = :stock,
                                        stock_minimo = :stock_minimo
                                     where id_producto = :id_producto");
        $stmt->bindValue(":codigo", $pro->codigo);
        $stmt->bindValue(":nombre", $pro->nombre);
        $stmt->bindValue(":id_categoria", $pro->id_categoria);
        $stmt->bindValue(":precio_compra", $pro->precio_compra);
        $stmt->bindValue(":precio_venta", $pro->precio_venta);
        $stmt->bindValue(":stock", $pro->stock);
        $stmt->bindValue(":stock_minimo", $pro->stock_minimo);
        $stmt->bindValue(":id_producto", $pro->id_producto);
        return $stmt->execute();
    }

    // Devuelve true si el producto tiene movimientos, líneas de presupuesto o líneas de pedido
    public function tieneHistorial(int $id_producto): bool {
        $stmt = $this->dbh->prepare("select count(*) from movimientos where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        $num_movimientos = $stmt->fetchColumn();

        $stmt = $this->dbh->prepare("select count(*) from lineas_presupuesto where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        $num_lineas = $stmt->fetchColumn();

        $stmt = $this->dbh->prepare("select count(*) from lineas_pedido where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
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
    public function buscarMovimientos(string $texto, string $categoria, string $desde, string $hasta): array {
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

        $hayFiltros = ($texto != "" || $categoria != "" || $desde != "" || $hasta != "");
        $sql .= " order by m.fecha desc, m.id_movimiento desc limit " . ($hayFiltros ? 500 : 20);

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

}
