<?php
require_once __DIR__ . "/../../config.php";
require_once __DIR__ . "/Producto.php";
require_once __DIR__ . "/Categoria.php";
require_once __DIR__ . "/Movimiento.php";
require_once __DIR__ . "/Usuario.php";

/*
 * Acceso a datos con BD y Patrón Singleton
 */
class AccesoDatos
{

    private static $modelo = null;
    private $dbh = null;

    public static function initModelo()
    {
        if (self::$modelo == null) {
            self::$modelo = new AccesoDatos();
        }
        return self::$modelo;
    }

    private function __construct()
    {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NOMBRE . ";charset=utf8mb4";
            $this->dbh = new PDO($dsn, DB_USUARIO, DB_PASSWORD);
            $this->dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            echo "Error de conexión " . $e->getMessage();
            exit();
        }
    }

    // Evito que se pueda clonar el objeto.
    public function __clone()
    {
        trigger_error('La clonación no permitida', E_USER_ERROR);
    }

    // Devuelve todos los productos con el nombre de su categoría
    public function getProductos(): array
    {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select p.*, c.nombre as categoria
                                     from productos p
                                     left join categorias c on p.id_categoria = c.id_categoria
                                     order by p.codigo");
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Producto');
        if ($stmt->execute()) {
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Devuelve todas las categorías ordenadas por nombre
    public function getCategorias(): array
    {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select * from categorias order by nombre");
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Categoria');
        if ($stmt->execute()) {
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Devuelve true si ya existe OTRO producto con ese código
    // $id_excluir sirve al editar: no compara el producto consigo mismo
    public function existeCodigo(string $codigo, int $id_excluir = 0): bool
    {
        $stmt = $this->dbh->prepare("select count(*) from productos
                                     where codigo = :codigo and id_producto <> :id_excluir");
        $stmt->bindValue(":codigo", $codigo);
        $stmt->bindValue(":id_excluir", $id_excluir);
        $stmt->execute();
        return $stmt->fetchColumn() > 0;
    }

    // Devuelve un producto por su id, o false si no existe
    public function getProducto(int $id_producto)
    {
        $pro = false;
        $stmt = $this->dbh->prepare("select * from productos where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Producto');
        if ($stmt->execute()) {
            $pro = $stmt->fetch();
        }
        return $pro;
    }

    // Inserta un producto nuevo. Devuelve true si se ha insertado
    public function insertarProducto(Producto $pro): bool
    {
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
    public function modificarProducto(Producto $pro): bool
    {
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
    public function tieneHistorial(int $id_producto): bool
    {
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
    public function borrarProducto(int $id_producto): bool
    {
        $stmt = $this->dbh->prepare("delete from productos where id_producto = :id_producto");
        $stmt->bindValue(":id_producto", $id_producto);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }

    // Devuelve los últimos movimientos con el código y nombre del producto
    public function getMovimientos(): array
    {
        $tablaresu = [];
        $stmt = $this->dbh->prepare("select m.*, p.codigo, p.nombre, u.nombre as usuario
                                     from movimientos m
                                     join productos p on m.id_producto = p.id_producto
                                     left join usuarios u on m.id_usuario = u.id_usuario
                                     order by m.fecha desc, m.id_movimiento desc
                                     limit 20");
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Movimiento');
        if ($stmt->execute()) {
            $tablaresu = $stmt->fetchAll();
        }
        return $tablaresu;
    }

    // Registra una entrada o salida de stock usando una TRANSACCIÓN:
    // o se guardan las dos cosas (stock + movimiento) o no se guarda ninguna
    // Devuelve true si todo ha ido bien
    public function registrarMovimiento(int $id_producto, string $tipo, int $cantidad, string $observaciones, int $id_usuario): bool
    {
        try {
            $this->dbh->beginTransaction();

            // 1. Actualizar el stock del producto
            if ($tipo == "entrada") {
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

            if ($stmt->rowCount() != 1) {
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
        } catch (PDOException $e) {
            // Si algo falla a mitad, deshacemos todo lo que se hubiera hecho
            $this->dbh->rollBack();
            return false;
        }
    }

    // Devuelve el usuario con ese email, o false si no existe
    public function getUsuarioPorEmail(string $email)
    {
        $usu = false;
        $stmt = $this->dbh->prepare("select * from usuarios where email = :email");
        $stmt->bindValue(":email", $email);
        $stmt->setFetchMode(PDO::FETCH_CLASS, 'Usuario');
        if ($stmt->execute()) {
            $usu = $stmt->fetch();
        }
        return $usu;
    }

    // Inserta un usuario nuevo. Devuelve true si se ha insertado
    public function insertarUsuario(Usuario $usu): bool
    {
        $stmt = $this->dbh->prepare("insert into usuarios (nombre, email, password_hash, rol)
                                     values (:nombre, :email, :password_hash, :rol)");
        $stmt->bindValue(":nombre", $usu->nombre);
        $stmt->bindValue(":email", $usu->email);
        $stmt->bindValue(":password_hash", $usu->password_hash);
        $stmt->bindValue(":rol", $usu->rol);
        $stmt->execute();
        return $stmt->rowCount() === 1;
    }
}
