<?php
class Factura {

    private $id_factura;

    private $anio;

    private $secuencia;

    private $numero;            // FAC-0001/2026

    private $fecha;             // fecha de expedición

    private $vencimiento;       // hasta cuándo tiene el cliente para pagar

    private $forma_pago;        // transferencia, tarjeta, efectivo o recibo

    private $estado;            // pendiente o cobrada ("vencida" se calcula: ver estaVencida())

    private $fecha_cobro;

    private $id_pedido_cliente; // de qué pedido sale

    // Cliente: enlace (puede ser null) + copia de sus datos
    private $id_cliente;

    private $cliente_nombre;

    private $cliente_nif;

    private $cliente_direccion;

    private $cliente_email;

    private $cliente_telefono;

    private $condiciones;

    private $base;

    private $cuota_iva;

    private $total;

    private $id_usuario;

    private $fecha_creacion;

    // No es una columna de facturas: viene del JOIN con pedidos_cliente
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

    public function estaCobrada(): bool {
        return $this->estado == "cobrada";
    }

    // Vencida = sin cobrar y ya ha pasado el día de vencimiento
    // (las fechas "AAAA-MM-DD" se pueden comparar como texto)
    public function estaVencida(): bool {
        return $this->estado == "pendiente" && $this->vencimiento < date("Y-m-d");
    }

    // Estado para pintar: "pendiente", "vencida" o "cobrada" (sirve también como clase CSS: estado-vencida...)
    public function estadoVisible(): string {
        return $this->estaVencida() ? "vencida" : $this->estado;
    }

    public function textoEstado(): string {
        $textos = ["pendiente" => "Pendiente de cobro", "vencida" => "Vencida", "cobrada" => "Cobrada"];
        return $textos[$this->estadoVisible()];
    }

    // Días que han pasado desde el vencimiento (solo tiene sentido si está vencida)
    public function diasVencida(): int {
        // round(): los días con cambio de hora no duran justo 86400 segundos
        return (int) round((strtotime(date("Y-m-d")) - strtotime($this->vencimiento)) / 86400);
    }

    public function textoFormaPago(): string {
        return FORMAS_PAGO[$this->forma_pago] ?? $this->forma_pago;
    }

}

// Formas de pago que se pueden elegir (valor en la BD => texto que se enseña)
const FORMAS_PAGO = [
    "transferencia" => "Transferencia bancaria",
    "tarjeta"       => "Tarjeta",
    "efectivo"      => "Efectivo",
    "recibo"        => "Recibo domiciliado",
];
