<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: ../login.php');
    exit();
}

include '../db.php';
verificarPermiso($conn, 'reportes');

if (isset($_GET['exportar'])) {
    registrarAuditoria($conn, 'Reportes', 'Exportar', 'Exportó listado de documentos a CSV');

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="reporte_documentos.csv"');

    $salida = fopen('php://output', 'w');
    fwrite($salida, "\xEF\xBB\xBF");
    fputcsv($salida, ['ID', 'Nombre', 'Tipo', 'Categoría', 'Versión', 'Estado', 'Usuario', 'Fecha'], ';');

    $res = $conn->query("SELECT id, nombre, tipo, categoria, version_actual, estado, usuario, created_at FROM documentos ORDER BY id");
    while ($fila = $res->fetch_assoc()) {
        fputcsv($salida, $fila, ';');
    }
    fclose($salida);
    exit();
}

function contar($conn, $sql)
{
    $res = $conn->query($sql);
    $fila = $res->fetch_row();
    return $fila[0];
}

$totalUsuarios = contar($conn, "SELECT COUNT(*) FROM usuarios");
$totalDocumentos = contar($conn, "SELECT COUNT(*) FROM documentos");
$totalVersiones = contar($conn, "SELECT COUNT(*) FROM versiones");
$totalPendientes = contar($conn, "SELECT COUNT(*) FROM documentos WHERE estado = 'pendiente'");
$totalAprobados = contar($conn, "SELECT COUNT(*) FROM documentos WHERE estado = 'aprobado'");
$totalRechazados = contar($conn, "SELECT COUNT(*) FROM documentos WHERE estado = 'rechazado'");

$porCategoria = $conn->query("SELECT IF(categoria = '', 'Sin categoría', categoria) AS categoria, COUNT(*) AS total FROM documentos GROUP BY categoria ORDER BY total DESC");
$porUsuario = $conn->query("SELECT usuario, COUNT(*) AS total FROM documentos GROUP BY usuario ORDER BY total DESC");
$porTipo = $conn->query("SELECT tipo, COUNT(*) AS total FROM documentos GROUP BY tipo ORDER BY total DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reportes</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .tarjetas { display: flex; flex-wrap: wrap; gap: 10px; }
        .tarjeta { flex: 1; min-width: 130px; background: #fff; border-radius: 10px; padding: 15px; }
        .tarjeta .numero { font-size: 28px; font-weight: bold; color: #d32f2f; }
        .columnas { display: flex; gap: 15px; flex-wrap: wrap; }
        .columnas > div { flex: 1; min-width: 250px; }
    </style>
</head>
<body>

<div class="container" style="width: 1000px; max-width: 95%;">
    <h2>REPORTES</h2>

    <div class="tarjetas">
        <div class="tarjeta"><div class="numero"><?php echo $totalUsuarios; ?></div>Usuarios</div>
        <div class="tarjeta"><div class="numero"><?php echo $totalDocumentos; ?></div>Documentos</div>
        <div class="tarjeta"><div class="numero"><?php echo $totalVersiones; ?></div>Versiones</div>
        <div class="tarjeta"><div class="numero"><?php echo $totalPendientes; ?></div>Pendientes</div>
        <div class="tarjeta"><div class="numero"><?php echo $totalAprobados; ?></div>Aprobados</div>
        <div class="tarjeta"><div class="numero"><?php echo $totalRechazados; ?></div>Rechazados</div>
    </div>

    <div class="columnas">
        <div>
            <h3>Por categoría</h3>
            <table>
                <tr><th>Categoría</th><th>Total</th></tr>
                <?php while ($f = $porCategoria->fetch_assoc()) { ?>
                <tr><td><?php echo htmlspecialchars($f['categoria']); ?></td><td><?php echo $f['total']; ?></td></tr>
                <?php } ?>
            </table>
        </div>
        <div>
            <h3>Por tipo de archivo</h3>
            <table>
                <tr><th>Tipo</th><th>Total</th></tr>
                <?php while ($f = $porTipo->fetch_assoc()) { ?>
                <tr><td><?php echo htmlspecialchars($f['tipo']); ?></td><td><?php echo $f['total']; ?></td></tr>
                <?php } ?>
            </table>
        </div>
        <div>
            <h3>Por usuario</h3>
            <table>
                <tr><th>Usuario</th><th>Total</th></tr>
                <?php while ($f = $porUsuario->fetch_assoc()) { ?>
                <tr><td><?php echo htmlspecialchars($f['usuario']); ?></td><td><?php echo $f['total']; ?></td></tr>
                <?php } ?>
            </table>
        </div>
    </div>

    <br>
    <a href="reportes.php?exportar=1"><button>Exportar documentos a Excel (CSV)</button></a>
    <br><br>
    <a href="../dashboard.php"><button>Volver al menú</button></a>
</div>

</body>
</html>
