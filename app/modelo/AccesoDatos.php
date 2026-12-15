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

    // Devuelve true si ya existe un producto con ese código
    public function existeCodigo(string $codigo): bool {
        $stmt = $this->dbh->prepare("select count(*) from productos where codigo = :codigo");
        $stmt->bindValue(":codigo", $codigo);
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

}