<?php
require_once __DIR__ . "/../../vendor/autoload.php";
require_once __DIR__ . "/LimpiadorDatos.php";
require_once __DIR__ . "/Producto.php";

use PhpOffice\PhpSpreadsheet\IOFactory;

/*
 * IMPORTADOR
 * Se encarga de ENCONTRAR los datos dentro de un Excel desordenado:
 * qué hojas tiene, en qué fila está la cabecera y qué columna es cada dato.
 */
class Importador {

    // Los datos de un producto que se pueden importar (clave => texto para el usuario)
    const CAMPOS = [
        "codigo"        => "Código",
        "nombre"        => "Nombre",
        "categoria"     => "Categoría",
        "precio_compra" => "Precio compra",
        "precio_venta"  => "Precio venta",
        "stock"         => "Stock",
        "stock_minimo"  => "Stock mínimo",
    ];

    // Palabras con las que suele aparecer cada dato en la cabecera de un Excel
    // (escritas ya "normalizadas": en minúsculas, sin tildes y sin puntos)
    const SINONIMOS = [
        "codigo"        => ["codigo", "cod", "ref", "referencia", "sku"],
        "nombre"        => ["nombre", "descripcion", "articulo", "producto", "nombre articulo"],
        "categoria"     => ["categoria", "familia", "tipo", "seccion"],
        "precio_compra" => ["precio compra", "p coste", "coste", "precio coste", "compra"],
        "precio_venta"  => ["precio venta", "pvp", "precio", "venta"],
        "stock"         => ["stock", "unidades", "existencias", "cantidad", "uds"],
        "stock_minimo"  => ["stock min", "stock minimo", "minimo", "min"],
    ];

    const EXTENSIONES = ["xlsx", "xls", "csv"];

    const TAMANO_MAXIMO = 2 * 1024 * 1024;   // 2 MB

    // Comprueba que el archivo subido es correcto. Devuelve un array de errores
    public static function validarSubida($archivo): array {
        $errores = [];

        if ($archivo == null || $archivo['error'] == UPLOAD_ERR_NO_FILE){
            $errores[] = "No has elegido ningún archivo";
            return $errores;
        }

        if ($archivo['error'] != UPLOAD_ERR_OK){
            $errores[] = "Error al subir el archivo (código " . $archivo['error'] . ")";
            return $errores;
        }

        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::EXTENSIONES)){
            $errores[] = "Solo se admiten archivos .xlsx, .xls o .csv";
        }

        if ($archivo['size'] > self::TAMANO_MAXIMO){
            $errores[] = "El archivo no puede pasar de 2 MB";
        }

        return $errores;
    }

    // Devuelve los nombres de las hojas del Excel
    public static function leerHojas(string $ruta): array {
        $libro = IOFactory::load($ruta);
        return $libro->getSheetNames();
    }

    // Devuelve la posición de la hoja con más filas (normalmente la de los datos)
    public static function hojaConMasDatos(string $ruta): int {
        $libro = IOFactory::load($ruta);
        $mejor = 0;
        $maxFilas = 0;
        foreach ($libro->getAllSheets() as $i => $hoja){
            if ($hoja->getHighestDataRow() > $maxFilas){
                $maxFilas = $hoja->getHighestDataRow();
                $mejor = $i;
            }
        }
        return $mejor;
    }

    // Devuelve todas las filas de una hoja como un array de arrays
    public static function leerFilas(string $ruta, int $indiceHoja): array {
        $libro = IOFactory::load($ruta);
        $hoja = $libro->getSheet($indiceHoja);
        return $hoja->toArray(null, true, false, false);
    }

    // Busca la fila de cabecera: la primera con al menos 3 celdas con texto
    // Devuelve su posición en el array (0 = primera fila)
    public static function detectarCabecera(array $filas): int {
        foreach ($filas as $i => $fila){
            $celdasConTexto = 0;
            foreach ($fila as $celda){
                if (LimpiadorDatos::limpiarTexto($celda) != ""){
                    $celdasConTexto++;
                }
            }
            if ($celdasConTexto >= 3){
                return $i;
            }
        }
        return 0;
    }

    // Pasa un título a minúsculas, sin tildes ni puntos: "P. Coste" -> "p coste"
    public static function normalizar($texto): string {
        $texto = mb_strtolower(LimpiadorDatos::limpiarTexto($texto));
        $texto = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', '.', ':'],
            ['a', 'e', 'i', 'o', 'u', 'u', '', ''],
            $texto
        );
        return trim(preg_replace('/\s+/', ' ', $texto));
    }

    // Adivina qué columna es cada dato comparando la cabecera con los sinónimos
    // Devuelve un mapa: ["codigo" => 0, "nombre" => 1, ...]
    public static function adivinarMapa(array $cabecera): array {
        $mapa = [];

        // Vuelta 1: coincidencia EXACTA ("pvp" == "pvp")
        foreach ($cabecera as $indice => $titulo){
            $titulo = self::normalizar($titulo);
            foreach (self::SINONIMOS as $campo => $palabras){
                if (!isset($mapa[$campo]) && in_array($titulo, $palabras)){
                    $mapa[$campo] = $indice;
                    break;
                }
            }
        }

        // Vuelta 2: el título CONTIENE un sinónimo ("nombre del articulo" contiene "nombre")
        foreach ($cabecera as $indice => $titulo){
            $titulo = self::normalizar($titulo);
            if ($titulo == "" || in_array($indice, $mapa)){
                continue;   // vacía o ya asignada en la vuelta 1
            }
            foreach (self::SINONIMOS as $campo => $palabras){
                if (isset($mapa[$campo])){
                    continue;
                }
                foreach ($palabras as $palabra){
                    if (str_contains($titulo, $palabra)){
                        $mapa[$campo] = $indice;
                        break 2;   // sale de los dos foreach: pasa a la siguiente columna
                    }
                }
            }
        }

        return $mapa;
    }

    // Convierte lo que elige el usuario en los desplegables en un mapa
    // $columnas = [0 => "codigo", 1 => "", 2 => "nombre"...]  ->  ["codigo" => 0, "nombre" => 2]
    // y comprueba que la elección tiene sentido. Devuelve [mapa, errores]
    public static function columnasAMapa(array $columnas): array {
        $mapa = [];
        $errores = [];

        foreach ($columnas as $indice => $campo){
            if ($campo == ""){
                continue;   // columna ignorada
            }
            if (!array_key_exists($campo, self::CAMPOS)){
                $errores[] = "Campo no válido";
                continue;
            }
            if (isset($mapa[$campo])){
                $errores[] = "Has elegido \"" . self::CAMPOS[$campo] . "\" en dos columnas";
                continue;
            }
            $mapa[$campo] = (int) $indice;
        }

        if (!isset($mapa["codigo"])){
            $errores[] = "Tienes que indicar qué columna es el Código: es lo que identifica cada producto";
        }

        return [$mapa, $errores];
    }

    // Convierte las filas del Excel en "registros" (todavía sin validar)
    // Cada registro guarda su número de fila en el Excel y los valores originales
    // de las columnas elegidas: ["fila" => 5, "raw" => ["codigo" => " cab-003 ", ...]]
    public static function crearRegistros(array $filas, int $filaCabecera, array $mapa): array {
        $registros = [];

        for ($i = $filaCabecera + 1; $i < count($filas); $i++){
            $fila = $filas[$i];

            // Las filas vacías se saltan sin dar error
            if (LimpiadorDatos::esFilaVacia($fila)){
                continue;
            }

            $raw = [];
            foreach ($mapa as $campo => $indice){
                $raw[$campo] = LimpiadorDatos::limpiarTexto($fila[$indice] ?? "");
            }

            $registros[] = ["fila" => $i + 1, "raw" => $raw];
        }

        return $registros;
    }

    // Limpia y valida todos los registros. A cada uno le añade:
    //   "limpio"  => los valores ya limpios (solo los que son correctos)
    //   "existe"  => true si el código ya está en la BD (se actualizará)
    //   "errores" => la lista de problemas de esa fila (vacía si está bien)
    //   "avisos"  => cosas sospechosas que no impiden importar
    //   "cambios" => si ya existe, los valores que cambiarán: ["precio_venta" => [36.0, 39.5]]
    public static function validarRegistros(array $registros, AccesoDatos $ac): array {
        $codigosVistos = [];   // código => fila donde apareció por primera vez

        foreach ($registros as $n => $reg){
            $raw = $reg["raw"];
            $limpio = [];
            $errores = [];
            $existe = false;

            // CÓDIGO: obligatorio y sin repetir dentro del archivo
            $codigo = LimpiadorDatos::limpiarCodigo($raw["codigo"] ?? "");
            $limpio["codigo"] = $codigo;

            if ($codigo == ""){
                $errores[] = "Falta el código";
            } else if (isset($codigosVistos[$codigo])){
                $errores[] = "Código repetido: ya aparece en la fila " . $codigosVistos[$codigo];
            } else {
                $codigosVistos[$codigo] = $reg["fila"];
                $pro = $ac->getProductoPorCodigo($codigo);
                $existe = ($pro !== false);
            }

            // NOMBRE: obligatorio solo si el producto es nuevo
            $nombre = LimpiadorDatos::limpiarTexto($raw["nombre"] ?? "");
            if ($nombre != ""){
                $limpio["nombre"] = $nombre;
            } else if (!$existe){
                $errores[] = "Falta el nombre (es un producto nuevo)";
            }

            // CATEGORÍA: opcional
            $categoria = LimpiadorDatos::limpiarCategoria($raw["categoria"] ?? "");
            if ($categoria != ""){
                $limpio["categoria"] = $categoria;
            }

            // PRECIOS: si vienen, tienen que ser válidos
            foreach (["precio_compra", "precio_venta"] as $campo){
                $valor = $raw[$campo] ?? "";
                if ($valor != ""){
                    $precio = LimpiadorDatos::limpiarPrecio($valor);
                    if ($precio === null){
                        $errores[] = self::CAMPOS[$campo] . " no válido: \"" . $valor . "\"";
                    } else {
                        $limpio[$campo] = $precio;
                    }
                }
            }

            // Un producto nuevo necesita precio de venta
            if (!$existe && ($raw["precio_venta"] ?? "") == ""){
                $errores[] = "Falta el precio de venta (es un producto nuevo)";
            }

            // STOCK Y STOCK MÍNIMO: si vienen, enteros de 0 en adelante
            foreach (["stock", "stock_minimo"] as $campo){
                $valor = $raw[$campo] ?? "";
                if ($valor != ""){
                    $entero = LimpiadorDatos::limpiarEntero($valor);
                    if ($entero === null){
                        $errores[] = self::CAMPOS[$campo] . " no válido: \"" . $valor . "\" (tiene que ser un número entero, 0 o mayor)";
                    } else {
                        $limpio[$campo] = $entero;
                    }
                }
            }

            // AVISOS: cosas raras que NO impiden importar, pero conviene revisar
            $avisos = [];
            if (isset($limpio["precio_compra"]) && isset($limpio["precio_venta"])
                    && $limpio["precio_venta"] < $limpio["precio_compra"]){
                $avisos[] = "Se vende por debajo del precio de compra (pérdida de "
                          . number_format($limpio["precio_compra"] - $limpio["precio_venta"], 2, ',', '.') . " € por unidad)";
            }

            // CAMBIOS: si el producto ya existe, qué valores van a cambiar (antes => después)
            $cambios = [];
            if ($existe && count($errores) == 0){
                $cambios = self::calcularCambios($pro, $limpio);
            }

            $registros[$n]["limpio"] = $limpio;
            $registros[$n]["existe"] = $existe;
            $registros[$n]["cambios"] = $cambios;
            $registros[$n]["errores"] = $errores;
            $registros[$n]["avisos"] = $avisos;
        }

        return $registros;
    }

    // Compara el producto de la BD con los datos limpios del Excel
    // Devuelve solo lo que cambia: ["precio_venta" => [36.0, 39.5], "stock" => [12, 15]]
    private static function calcularCambios(Producto $pro, array $limpio): array {
        $cambios = [];

        if (isset($limpio["nombre"]) && $limpio["nombre"] != $pro->nombre){
            $cambios["nombre"] = [$pro->nombre, $limpio["nombre"]];
        }

        // La categoría se compara sin tildes ni mayúsculas, igual que hace la BD
        $categoriaActual = ($pro->categoria == null) ? "" : $pro->categoria;
        if (isset($limpio["categoria"]) && self::normalizar($limpio["categoria"]) != self::normalizar($categoriaActual)){
            $cambios["categoria"] = [$categoriaActual, $limpio["categoria"]];
        }

        foreach (["precio_compra", "precio_venta"] as $campo){
            if (isset($limpio[$campo]) && round($limpio[$campo], 2) != round((float) $pro->$campo, 2)){
                $cambios[$campo] = [(float) $pro->$campo, $limpio[$campo]];
            }
        }

        foreach (["stock", "stock_minimo"] as $campo){
            if (isset($limpio[$campo]) && $limpio[$campo] != (int) $pro->$campo){
                $cambios[$campo] = [(int) $pro->$campo, $limpio[$campo]];
            }
        }

        return $cambios;
    }

    // Da formato a un valor para enseñarlo: los precios con € y coma decimal
    public static function formatearValor(string $campo, $valor): string {
        if ($valor === null || $valor === ""){
            return "(vacío)";
        }
        if ($campo == "precio_compra" || $campo == "precio_venta"){
            return number_format($valor, 2, ',', '.') . " €";
        }
        return (string) $valor;
    }

}
