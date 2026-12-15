<?php
class Usuario {

    private $id_usuario;

    private $nombre;

    private $email;

    private $password_hash;

    private $rol;

    private $fecha_alta;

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
