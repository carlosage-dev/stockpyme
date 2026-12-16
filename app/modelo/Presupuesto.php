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

    // No son columnas de presupuestos: vienen del LEFT JOIN con pedidos_cliente
    // (si el presupuesto ya se ha enviado a pedido; si no, son null)
    private $id_pedido_cliente;

    private $numero_pedido;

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

    // true si ya se ha enviado a pedido
    public function tienePedido(): bool {
        return $this->id_pedido_cliente != null;
    }

    // Solo se puede enviar a pedido si está aceptado y todavía no tiene pedido
    // (si se borra su pedido, tienePedido() vuelve a ser false y se puede enviar otra vez)
    public function sePuedeEnviarAPedido(): bool {
        return $this->estado == "aceptado" && !$this->tienePedido();
    }

    // Fecha hasta la que es válido, en formato AAAA-MM-DD
    public function fechaValidez(): string {
        return date("Y-m-d", strtotime($this->fecha . " +" . $this->validez_dias . " days"));
    }

    // true si sigue pendiente (borrador o enviado) y ya ha pasado su validez
    public function haCaducado(): bool {
        return ($this->estado == "borrador" || $this->estado == "enviado") && $this->fechaValidez() < date("Y-m-d");
    }

}
