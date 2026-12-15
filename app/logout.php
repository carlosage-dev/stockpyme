<?php
// CERRAR SESIÓN: vaciamos y destruimos la sesión y volvemos al login
session_start();
$_SESSION = [];
session_destroy();

header("Location: login.php");
exit();
