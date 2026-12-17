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

    // Tampoco son columnas: vienen del LEFT JOIN con facturas (null si todavía no tiene factura)
    private $id_factura;

    private $numero_factura;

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

    // Mientras no se haya servido nada, el pedido se puede editar, borrar y cancelar
    // (al servir algo pasa a "parcial" o "servido")
    public function estaPendiente(): bool {
        return $this->estado == "pendiente";
    }

    // Se puede servir mientras quede algo por entregar
    public function puedeServirse(): bool {
        return $this->estado == "pendiente" || $this->estado == "parcial";
    }

    // Se puede facturar cuando está servido entero y todavía no tiene factura
    public function puedeFacturarse(): bool {
        return $this->estado == "servido" && $this->id_factura == null;
    }

    // Texto del estado para enseñarlo en pantalla ("parcial" se entiende mejor como "Servido en parte")
    public function textoEstado(): string {
        $textos = ["pendiente" => "Pendiente", "parcial" => "Servido en parte", "servido" => "Servido", "cancelado" => "Cancelado"];
        return $textos[$this->estado] ?? $this->estado;
    }

}
