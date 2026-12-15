<?php
require_once __DIR__ . "/../../config.php";
require_once __DIR__ . "/Producto.php";
require_once __DIR__ . "/Categoria.php";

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

        // Devuelve true si el producto tiene movimientos o líneas de presupuesto
    public function tieneHistorial(int $id_producto): bool {
        $stmt = $this->dbh->prepare("select count(*) from movimientos where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        $num_movimientos = $stmt->fetchColumn();

        $stmt = $this->dbh->prepare("select count(*) from lineas_presupuesto where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        $num_lineas = $stmt->fetchColumn();

        return ($num_movimientos + $num_lineas) > 0;
    }

    // Borra un producto. Devuelve true si se ha borrado
    public function borrarProducto(int $id_producto): bool {
        $stmt = $this->dbh->prepare("delete from productos where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

}