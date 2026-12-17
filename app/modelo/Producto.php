<?php
class Producto {

    private $id_producto;

    private $codigo;

    private $nombre;

    private $id_categoria;

    private $id_proveedor;      // proveedor habitual (puede ser null)

    private $precio_compra;

    private $precio_venta;

    private $stock;

    private $stock_minimo;

    // No es una columna de productos: viene del JOIN con categorias
    private $categoria;

    // No es una columna de productos: viene del JOIN con proveedores (nombre del proveedor habitual)
    private $proveedor;

    public function __get($name){
        if (property_exists($this,$name)){
            return $this->$name;
        }else{
            return "ERROR ATRIBUTO";
        }
    }

    public function __set($name, $value){
        if (property_exists($this,$name)){
            $this->$name = $value;
        }
    }

    // Devuelve true si el stock está por debajo del mínimo
    public function bajoMinimo(): bool {
        return $this->stock < $this->stock_minimo;
    }

}