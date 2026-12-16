<?php
class PedidoCliente {

    private $id_pedido_cliente;

    private $anio;

    private $secuencia;

    private $numero;            // PED-0001/2026

    private $fecha;

    private $estado;            // pendiente, parcial, servido o cancelado

    private $id_presupuesto;    // de qué presupuesto viene (null = pedido directo)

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

    // No es una columna de pedidos_cliente: viene del LEFT JOIN con presupuestos
    private $numero_presupuesto;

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

    // true si viene de un presupuesto (si no, es un pedido directo)
    public function vieneDePresupuesto(): bool {
        return $this->id_presupuesto != null;
    }

    // Mientras no se haya servido nada, el pedido se puede editar y borrar
    // (servir pedidos llegará en la Fase 7: entonces pasará a "parcial" o "servido")
    public function estaPendiente(): bool {
        return $this->estado == "pendiente";
    }

}
