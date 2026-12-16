<?php
class Categoria {

    private $id_categoria;

    private $nombre;

    // No es una columna de categorias: es el COUNT de productos (getCategoriasConTotal)
    private $total;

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
