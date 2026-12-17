<?php
// VALIDACIÓN DE UN USUARIO. Devuelve la lista de errores (vacía = todo correcto)
//   $password y $password2: en un usuario nuevo son obligatorias;
//   al editar, si se dejan en blanco se mantiene la contraseña que tenía
function validarUsuario($ac, $nombre, $email, $rol, $password, $password2, bool $esNuevo, int $id_usuario = 0): array {
    $errores = [];

    if ($nombre == ""){
        $errores[] = "El nombre es obligatorio";
    } elseif (mb_strlen($nombre) > 100){
        $errores[] = "El nombre no puede tener más de 100 caracteres";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150){
        $errores[] = "El email no es válido";
    } elseif ($ac->existeEmail($email, $id_usuario)){
        $errores[] = "Ya hay un usuario con el email " . $email;
    }

    if (!in_array($rol, ["admin", "empleado"])){
        $errores[] = "Elige un rol: administrador o empleado";
    }

    // Contraseña: obligatoria al crear; al editar solo si se quiere cambiar
    if ($esNuevo || $password != "" || $password2 != ""){
        if (strlen($password) < 8){
            $errores[] = "La contraseña debe tener al menos 8 caracteres";
        } elseif ($password != $password2){
            $errores[] = "Las dos contraseñas no coinciden";
        }
    }

    return $errores;
}
