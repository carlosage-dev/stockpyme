<?php
require_once __DIR__ . "/../../config.php";
require_once __DIR__ . "/Producto.php";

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

}