<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';
$nombreSistema = obtenerConfig($conn, 'nombre_sistema', 'SISTEMA DE GESTIÓN DOCUMENTAL VPS');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard VPS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .menu {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .menu a {
            text-decoration: none;
        }
        .menu button {
            width: auto;
            padding: 8px 10px;
            border: 2px solid #333;
            border-radius: 0;
            font-weight: normal;
            font-size: 12px;
        }
        .usuario-sesion {
            text-align: right;
            font-size: 13px;
        }
    </style>
</head>
<body>

<div class="container" style="width: 560px; text-align: left;">
    <div class="usuario-sesion">
        Usuario: <b><?php echo htmlspecialchars($_SESSION['usuario']); ?></b> |
        <a href="logout.php">Cerrar sesión</a>
    </div>

    <h1><?php echo htmlspecialchars($nombreSistema); ?></h1>
    <h3>Menú Principal</h3>

    <div class="menu">
        <a href="documentacion.php?tab=usuarios"><button>Gestión de Usuarios</button></a>
        <a href="modulos/gestion_documental.php"><button>Gestión Documental</button></a>
        <a href="modulos/versiones.php"><button>Control de Versiones</button></a>
        <a href="modulos/aprobaciones.php"><button>Aprobaciones</button></a>
        <a href="modulos/auditoria.php"><button>Auditoría</button></a>
        <a href="modulos/reportes.php"><button>Reportes</button></a>
        <a href="modulos/configuracion.php"><button>Configuración</button></a>
    </div>
</div>

</body>
</html>
