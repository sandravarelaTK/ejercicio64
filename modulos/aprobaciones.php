<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: ../login.php');
    exit();
}

include '../db.php';
verificarPermiso($conn, 'aprobaciones');

$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $documentoId = (int)($_POST['documento_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $comentario = trim($_POST['comentario'] ?? '');
    $usuario = $_SESSION['usuario'];

    if ($documentoId > 0 && ($decision === 'aprobado' || $decision === 'rechazado')) {
        $stmt = $conn->prepare("INSERT INTO aprobaciones (documento_id, decision, comentario, usuario) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('isss', $documentoId, $decision, $comentario, $usuario);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("UPDATE documentos SET estado = ? WHERE id = ?");
        $stmt->bind_param('si', $decision, $documentoId);
        $stmt->execute();
        $stmt->close();

        registrarAuditoria($conn, 'Aprobaciones', ucfirst($decision), 'Documento ID ' . $documentoId . ' ' . $decision);
        $mensaje = 'Documento ' . $decision;
    }
}

$filtro = $_GET['estado'] ?? 'pendiente';
if ($filtro === 'todos') {
    $documentos = $conn->query("SELECT * FROM documentos ORDER BY id DESC");
} else {
    $stmt = $conn->prepare("SELECT * FROM documentos WHERE estado = ? ORDER BY id DESC");
    $stmt->bind_param('s', $filtro);
    $stmt->execute();
    $documentos = $stmt->get_result();
}

$historial = $conn->query("SELECT a.*, d.nombre FROM aprobaciones a LEFT JOIN documentos d ON d.id = a.documento_id ORDER BY a.id DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Aprobaciones</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .small-btn { width: auto; padding: 6px 10px; margin: 2px; }
        .ok { background: #d8f5d8; border: 1px solid #8cd18c; padding: 10px; border-radius: 8px; }
        .filtros { display: flex; gap: 8px; }
        .filtros a { flex: 1; }
        .activo { background-color: #8b1c1c; }
        td input { margin: 0; padding: 6px; }
    </style>
</head>
<body>

<div class="container" style="width: 1000px; max-width: 95%;">
    <h2>APROBACIONES</h2>

    <?php if ($mensaje !== '') { ?><p class="ok"><?php echo $mensaje; ?></p><?php } ?>

    <div class="filtros">
        <a href="aprobaciones.php?estado=pendiente"><button class="<?php echo $filtro === 'pendiente' ? 'activo' : ''; ?>">Pendientes</button></a>
        <a href="aprobaciones.php?estado=aprobado"><button class="<?php echo $filtro === 'aprobado' ? 'activo' : ''; ?>">Aprobados</button></a>
        <a href="aprobaciones.php?estado=rechazado"><button class="<?php echo $filtro === 'rechazado' ? 'activo' : ''; ?>">Rechazados</button></a>
        <a href="aprobaciones.php?estado=todos"><button class="<?php echo $filtro === 'todos' ? 'activo' : ''; ?>">Todos</button></a>
    </div>

    <table>
        <tr>
            <th>ID</th>
            <th>Documento</th>
            <th>Versión</th>
            <th>Estado</th>
            <th>Archivo</th>
            <th>Decisión</th>
        </tr>
        <?php while ($doc = $documentos->fetch_assoc()) { ?>
        <tr>
            <td><?php echo $doc['id']; ?></td>
            <td><?php echo htmlspecialchars($doc['nombre']); ?></td>
            <td>v<?php echo $doc['version_actual']; ?></td>
            <td><?php echo htmlspecialchars($doc['estado']); ?></td>
            <td><a href="../uploads/<?php echo rawurlencode($doc['archivo']); ?>" target="_blank">Ver</a></td>
            <td>
                <form method="POST" action="aprobaciones.php?estado=<?php echo htmlspecialchars($filtro); ?>">
                    <input type="hidden" name="documento_id" value="<?php echo $doc['id']; ?>">
                    <input type="text" name="comentario" placeholder="Comentario">
                    <button type="submit" name="decision" value="aprobado" class="small-btn">Aprobar</button>
                    <button type="submit" name="decision" value="rechazado" class="small-btn" onclick="return confirm('¿Rechazar este documento?')">Rechazar</button>
                </form>
            </td>
        </tr>
        <?php } ?>
    </table>

    <h3>Historial de aprobaciones</h3>
    <table>
        <tr>
            <th>Documento</th>
            <th>Decisión</th>
            <th>Comentario</th>
            <th>Usuario</th>
            <th>Fecha</th>
        </tr>
        <?php while ($h = $historial->fetch_assoc()) { ?>
        <tr>
            <td><?php echo htmlspecialchars($h['nombre'] ?? 'Eliminado'); ?></td>
            <td><?php echo htmlspecialchars($h['decision']); ?></td>
            <td><?php echo htmlspecialchars($h['comentario']); ?></td>
            <td><?php echo htmlspecialchars($h['usuario']); ?></td>
            <td><?php echo $h['fecha']; ?></td>
        </tr>
        <?php } ?>
    </table>

    <br>
    <a href="../dashboard.php"><button>Volver al menú</button></a>
</div>

</body>
</html>
