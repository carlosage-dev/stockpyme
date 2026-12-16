<?php
class Presupuesto {

    private $id_presupuesto;

    private $anio;

    private $secuencia;

    private $numero;            // PTTO-0001/2026

    private $fecha;

    private $validez_dias;

    private $estado;            // borrador, enviado, aceptado o rechazado

    // Cliente: enlace (puede ser null) + copia de sus datos
    private $id_cliente;

    private $cliente_nombre;

    private $cliente_nif;

    private $cliente_direccion;

    private $cliente_email;

    private $cliente_telefono;

    private $condiciones;

    private $total;

    private $id_usuario;

    private $fecha_creacion;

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

    // Un presupuesto aceptado o rechazado ya no se puede modificar
    public function estaCerrado(): bool {
        return $this->estado == "aceptado" || $this->estado == "rechazado";
    }

}
