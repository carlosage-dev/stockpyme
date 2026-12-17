<?php
class Proveedor {

    private $id_proveedor;

    private $nombre;

    private $cif;

    private $contacto;      // persona con la que hablamos (comercial, encargado...)

    private $email;

    private $telefono;

    private $direccion;

    private $fecha_alta;

    // No son columnas de proveedores: las calcula la consulta (subconsultas con count)
    private $num_pedidos;

    private $num_productos;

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

}
