<?php
class Movimiento {

    private $id_movimiento;

    private $id_producto;

    private $tipo;

    private $cantidad;

    private $fecha;

    private $id_usuario;

    private $observaciones;

    // No son columnas de movimientos: vienen del JOIN con productos
    private $codigo;

    private $nombre;

    private $usuario;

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
