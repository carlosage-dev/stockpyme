<?php
class PedidoProveedor {

    private $id_pedido_proveedor;

    private $anio;

    private $secuencia;

    private $numero;            // PC-0001/2026 (Pedido de Compra)

    private $fecha;

    private $estado;            // borrador, enviado, parcial, recibido, cerrado o cancelado

    private $id_proveedor;

    private $condiciones;

    private $total;

    private $id_usuario;

    private $fecha_creacion;

    // No son columnas de pedidos_proveedor: vienen del JOIN con proveedores.
    // (A diferencia de los clientes, el pedido no guarda una copia: un proveedor
    //  con pedidos no se puede borrar, así que sus datos siempre están ahí)
    private $proveedor_nombre;

    private $proveedor_cif;

    private $proveedor_contacto;

    private $proveedor_email;

    private $proveedor_telefono;

    private $proveedor_direccion;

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

    // Mientras es un borrador (todavía no se ha mandado al proveedor) se puede editar y borrar
    public function esBorrador(): bool {
        return $this->estado == "borrador";
    }

    // Enviado o recibido en parte: estamos esperando mercancía del proveedor
    public function esperandoMercancia(): bool {
        return in_array($this->estado, ["enviado", "parcial"]);
    }

    // "Cerrar con faltas": solo si ya ha llegado algo y falta el resto
    public function puedeCerrarse(): bool {
        return $this->estado == "parcial";
    }

    // "Cancelar": solo si se ha enviado y todavía no ha llegado nada (no ha movido stock)
    public function puedeCancelarse(): bool {
        return $this->estado == "enviado";
    }

    // Texto del estado para mostrarlo ("parcial" -> "Recibido en parte")
    public function textoEstado(): string {
        $textos = ["borrador" => "Borrador", "enviado" => "Enviado", "parcial" => "Recibido en parte",
                   "recibido" => "Recibido", "cerrado" => "Cerrado con faltas", "cancelado" => "Cancelado"];
        return $textos[$this->estado] ?? ucfirst($this->estado);
    }

}
