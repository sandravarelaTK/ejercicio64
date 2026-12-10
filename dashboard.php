<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';
$nombreSistema = obtenerConfig($conn, 'nombre_sistema', 'SISTEMA DE GESTIÓN DOCUMENTAL VPS');

$rol = $_SESSION['rol'] ?? '';
if ($rol === 'admin') {
    $menu = $conn->query("SELECT nombre, url FROM modulos WHERE activo = 1 ORDER BY orden");
} else {
    $stmt = $conn->prepare("SELECT m.nombre, m.url FROM modulos m INNER JOIN permisos p ON p.modulo_id = m.id WHERE p.rol = ? AND m.activo = 1 ORDER BY m.orden");
    $stmt->bind_param('s', $rol);
    $stmt->execute();
    $menu = $stmt->get_result();
}

$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);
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
        Usuario: <b><?php echo htmlspecialchars($_SESSION['usuario']); ?></b> (<?php echo htmlspecialchars($rol); ?>) |
        <a href="logout.php">Cerrar sesión</a>
    </div>

    <h1><?php echo htmlspecialchars($nombreSistema); ?></h1>
    <h3>Menú Principal</h3>

    <?php if ($aviso !== '') { ?><p class="error-message"><?php echo $aviso; ?></p><?php } ?>

    <div class="menu">
        <?php while ($item = $menu->fetch_assoc()) { ?>
            <a href="<?php echo htmlspecialchars($item['url']); ?>"><button><?php echo htmlspecialchars($item['nombre']); ?></button></a>
        <?php } ?>
    </div>
</div>

</body>
</html>
