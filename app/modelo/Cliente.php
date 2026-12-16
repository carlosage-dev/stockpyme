<?php
class Cliente {

    private $id_cliente;

    private $nombre;

    private $tipo;          // "empresa" o "particular"

    private $nif;

    private $email;

    private $telefono;

    private $direccion;

    private $fecha_alta;

    // No es una columna de clientes: la calcula la consulta (subconsulta con count)
    private $num_presupuestos;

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

    // Devuelve true si el cliente es un particular
    public function esParticular(): bool {
        return $this->tipo == "particular";
    }

}
