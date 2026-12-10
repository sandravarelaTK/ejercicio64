<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: ../login.php');
    exit();
}

include '../db.php';
verificarPermiso($conn, 'versiones');

$mensaje = '';
$error = '';
$documentoId = (int)($_GET['documento'] ?? 0);

if (!is_dir('../uploads')) {
    mkdir('../uploads');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $documentoId = (int)($_POST['documento_id'] ?? 0);
    $usuario = $_SESSION['usuario'];

    $res = $conn->query("SELECT * FROM documentos WHERE id = $documentoId");
    $doc = $res->fetch_assoc();

    if ($doc && $action === 'nueva') {
        $comentario = trim($_POST['comentario'] ?? '');
        $maxMb = (int)obtenerConfig($conn, 'tamano_maximo_mb', '5');
        $extensiones = array_map('trim', explode(',', obtenerConfig($conn, 'extensiones_permitidas', 'pdf')));

        if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== 0) {
            $error = 'Debe seleccionar un archivo';
        } else {
            $original = $_FILES['archivo']['name'];
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

            if (!in_array($ext, $extensiones)) {
                $error = 'Extensión no permitida';
            } elseif ($_FILES['archivo']['size'] > $maxMb * 1024 * 1024) {
                $error = 'El archivo supera el tamaño máximo de ' . $maxMb . ' MB';
            } else {
                $nombreArchivo = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $original);
                move_uploaded_file($_FILES['archivo']['tmp_name'], '../uploads/' . $nombreArchivo);

                $nuevaVersion = $doc['version_actual'] + 1;
                $tipo = strtoupper($ext);

                $stmt = $conn->prepare("INSERT INTO versiones (documento_id, version, archivo, comentario, usuario) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param('iisss', $documentoId, $nuevaVersion, $nombreArchivo, $comentario, $usuario);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("UPDATE documentos SET version_actual = ?, archivo = ?, tipo = ?, estado = 'pendiente' WHERE id = ?");
                $stmt->bind_param('issi', $nuevaVersion, $nombreArchivo, $tipo, $documentoId);
                $stmt->execute();
                $stmt->close();

                registrarAuditoria($conn, 'Control de Versiones', 'Nueva versión', 'Documento ID ' . $documentoId . ' pasa a v' . $nuevaVersion);
                $mensaje = 'Nueva versión v' . $nuevaVersion . ' cargada';
            }
        }
    }

    if ($doc && $action === 'restaurar') {
        $versionId = (int)($_POST['version_id'] ?? 0);
        $res = $conn->query("SELECT * FROM versiones WHERE id = $versionId AND documento_id = $documentoId");
        $vieja = $res->fetch_assoc();

        if ($vieja) {
            $nuevaVersion = $doc['version_actual'] + 1;
            $comentario = 'Restaurada desde v' . $vieja['version'];
            $archivo = $vieja['archivo'];

            $stmt = $conn->prepare("INSERT INTO versiones (documento_id, version, archivo, comentario, usuario) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('iisss', $documentoId, $nuevaVersion, $archivo, $comentario, $usuario);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("UPDATE documentos SET version_actual = ?, archivo = ?, estado = 'pendiente' WHERE id = ?");
            $stmt->bind_param('isi', $nuevaVersion, $archivo, $documentoId);
            $stmt->execute();
            $stmt->close();

            registrarAuditoria($conn, 'Control de Versiones', 'Restaurar', 'Documento ID ' . $documentoId . ' restaurado desde v' . $vieja['version']);
            $mensaje = 'Versión restaurada como v' . $nuevaVersion;
        }
    }
}

$listaDocs = $conn->query("SELECT id, nombre, version_actual FROM documentos ORDER BY nombre");

$documento = null;
if ($documentoId > 0) {
    $res = $conn->query("SELECT * FROM documentos WHERE id = $documentoId");
    $documento = $res->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de Versiones</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .small-btn { width: auto; padding: 6px 10px; margin: 2px; }
        .ok { background: #d8f5d8; border: 1px solid #8cd18c; padding: 10px; border-radius: 8px; }
        select { width: 100%; padding: 12px; border: 3px solid #242323; border-radius: 8px; }
    </style>
</head>
<body>

<div class="container" style="width: 900px; max-width: 95%;">
    <h2>CONTROL DE VERSIONES</h2>

    <?php if ($mensaje !== '') { ?><p class="ok"><?php echo $mensaje; ?></p><?php } ?>
    <?php if ($error !== '') { ?><p class="error-message"><?php echo $error; ?></p><?php } ?>

    <form method="GET" action="versiones.php">
        <select name="documento" onchange="this.form.submit()">
            <option value="0">-- Seleccione un documento --</option>
            <?php while ($d = $listaDocs->fetch_assoc()) { ?>
                <option value="<?php echo $d['id']; ?>" <?php echo $d['id'] == $documentoId ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($d['nombre']) . ' (v' . $d['version_actual'] . ')'; ?>
                </option>
            <?php } ?>
        </select>
    </form>

    <?php if ($documento) { ?>
        <h3><?php echo htmlspecialchars($documento['nombre']); ?> - versión actual v<?php echo $documento['version_actual']; ?> (<?php echo htmlspecialchars($documento['estado']); ?>)</h3>

        <form method="POST" action="versiones.php?documento=<?php echo $documentoId; ?>" enctype="multipart/form-data">
            <input type="hidden" name="action" value="nueva">
            <input type="hidden" name="documento_id" value="<?php echo $documentoId; ?>">
            <input type="file" name="archivo" required>
            <input type="text" name="comentario" placeholder="Comentario de los cambios" required>
            <button type="submit">Subir nueva versión</button>
        </form>

        <table>
            <tr>
                <th>Versión</th>
                <th>Comentario</th>
                <th>Usuario</th>
                <th>Fecha</th>
                <th>Acciones</th>
            </tr>
            <?php
            $versiones = $conn->query("SELECT * FROM versiones WHERE documento_id = $documentoId ORDER BY version DESC");
            while ($v = $versiones->fetch_assoc()) {
            ?>
            <tr>
                <td>v<?php echo $v['version']; ?><?php echo $v['version'] == $documento['version_actual'] ? ' (actual)' : ''; ?></td>
                <td><?php echo htmlspecialchars($v['comentario']); ?></td>
                <td><?php echo htmlspecialchars($v['usuario']); ?></td>
                <td><?php echo $v['fecha']; ?></td>
                <td>
                    <a href="../uploads/<?php echo rawurlencode($v['archivo']); ?>" target="_blank"><button type="button" class="small-btn">Descargar</button></a>
                    <?php if ($v['version'] != $documento['version_actual']) { ?>
                    <form method="POST" action="versiones.php?documento=<?php echo $documentoId; ?>" style="display:inline;">
                        <input type="hidden" name="action" value="restaurar">
                        <input type="hidden" name="documento_id" value="<?php echo $documentoId; ?>">
                        <input type="hidden" name="version_id" value="<?php echo $v['id']; ?>">
                        <button type="submit" class="small-btn" onclick="return confirm('¿Restaurar esta versión?')">Restaurar</button>
                    </form>
                    <?php } ?>
                </td>
            </tr>
            <?php } ?>
        </table>
    <?php } ?>

    <br>
    <a href="../dashboard.php"><button>Volver al menú</button></a>
</div>

</body>
</html>
