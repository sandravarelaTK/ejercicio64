<?php
session_start();
include 'db.php';

if (isset($_SESSION['usuario'])) {
    registrarAuditoria($conn, 'Sesión', 'Cerrar sesión', 'El usuario cerró sesión');
}

session_destroy();
header('Location: login.php');
exit();
