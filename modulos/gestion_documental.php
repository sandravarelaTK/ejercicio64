<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: ../login.php');
    exit();
}

include '../db.php';
verificarPermiso($conn, 'documental');

$mensaje = '';
$error = '';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editDoc = ['nombre' => '', 'categoria' => '', 'descripcion' => ''];

if (!is_dir('../uploads')) {
    mkdir('../uploads');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nombre = trim($_POST['nombre'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        $maxMb = (int)obtenerConfig($conn, 'tamano_maximo_mb', '5');
        $extensiones = explode(',', obtenerConfig($conn, 'extensiones_permitidas', 'pdf'));

        if ($nombre === '') {
            $error = 'El nombre es obligatorio';
        } elseif (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] !== 0) {
            $error = 'Debe seleccionar un archivo';
        } else {
            $original = $_FILES['archivo']['name'];
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

            if (!in_array($ext, array_map('trim', $extensiones))) {
                $error = 'Extensión no permitida. Permitidas: ' . implode(', ', $extensiones);
            } elseif ($_FILES['archivo']['size'] > $maxMb * 1024 * 1024) {
                $error = 'El archivo supera el tamaño máximo de ' . $maxMb . ' MB';
            } else {
                $nombreArchivo = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $original);
                move_uploaded_file($_FILES['archivo']['tmp_name'], '../uploads/' . $nombreArchivo);

                $usuario = $_SESSION['usuario'];
                $tipo = strtoupper($ext);
                $stmt = $conn->prepare("INSERT INTO documentos (nombre, tipo, categoria, descripcion, archivo, version_actual, estado, usuario) VALUES (?, ?, ?, ?, ?, 1, 'pendiente', ?)");
                $stmt->bind_param('ssssss', $nombre, $tipo, $categoria, $descripcion, $nombreArchivo, $usuario);
                $stmt->execute();
                $docId = $stmt->insert_id;
                $stmt->close();

                $comentario = 'Versión inicial';
                $stmt = $conn->prepare("INSERT INTO versiones (documento_id, version, archivo, comentario, usuario) VALUES (?, 1, ?, ?, ?)");
                $stmt->bind_param('isss', $docId, $nombreArchivo, $comentario, $usuario);
                $stmt->execute();
                $stmt->close();

                registrarAuditoria($conn, 'Gestión Documental', 'Crear', 'Documento creado: ' . $nombre);
                $mensaje = 'Documento guardado correctamente';
            }
        }
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if ($id > 0 && $nombre !== '') {
            $stmt = $conn->prepare("UPDATE documentos SET nombre = ?, categoria = ?, descripcion = ? WHERE id = ?");
            $stmt->bind_param('sssi', $nombre, $categoria, $descripcion, $id);
            $stmt->execute();
            $stmt->close();
            registrarAuditoria($conn, 'Gestión Documental', 'Editar', 'Documento editado ID ' . $id);
            $mensaje = 'Documento actualizado';
            $editId = 0;
        }
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $res = $conn->query("SELECT archivo FROM versiones WHERE documento_id = $id");
            while ($fila = $res->fetch_assoc()) {
                if ($fila['archivo'] !== '' && file_exists('../uploads/' . $fila['archivo'])) {
                    unlink('../uploads/' . $fila['archivo']);
                }
            }
            $conn->query("DELETE FROM versiones WHERE documento_id = $id");
            $conn->query("DELETE FROM aprobaciones WHERE documento_id = $id");
            $conn->query("DELETE FROM documentos WHERE id = $id");
            registrarAuditoria($conn, 'Gestión Documental', 'Eliminar', 'Documento eliminado ID ' . $id);
            $mensaje = 'Documento eliminado';
        }
    }
}

if ($editId > 0) {
    $stmt = $conn->prepare("SELECT nombre, categoria, descripcion FROM documentos WHERE id = ?");
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $editDoc = $res->fetch_assoc();
    }
    $stmt->close();
}

$buscar = trim($_GET['buscar'] ?? '');
if ($buscar !== '') {
    $like = '%' . $buscar . '%';
    $stmt = $conn->prepare("SELECT * FROM documentos WHERE nombre LIKE ? OR categoria LIKE ? ORDER BY id DESC");
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $documentos = $stmt->get_result();
} else {
    $documentos = $conn->query("SELECT * FROM documentos ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión Documental</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .small-btn { width: auto; padding: 6px 10px; margin: 2px; }
        .ok { background: #d8f5d8; border: 1px solid #8cd18c; padding: 10px; border-radius: 8px; }
        textarea { width: 100%; box-sizing: border-box; padding: 10px; border: 3px solid #242323; border-radius: 8px; }
    </style>
</head>
<body>

<div class="container" style="width: 1000px; max-width: 95%;">
    <h2>GESTIÓN DOCUMENTAL</h2>

    <?php if ($mensaje !== '') { ?><p class="ok"><?php echo $mensaje; ?></p><?php } ?>
    <?php if ($error !== '') { ?><p class="error-message"><?php echo $error; ?></p><?php } ?>

    <?php if ($editId > 0) { ?>
        <h3>Editar documento</h3>
        <form method="POST" action="gestion_documental.php">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?php echo $editId; ?>">
            <input type="text" name="nombre" placeholder="Nombre del documento" value="<?php echo htmlspecialchars($editDoc['nombre']); ?>" required>
            <input type="text" name="categoria" placeholder="Categoría" value="<?php echo htmlspecialchars($editDoc['categoria']); ?>">
            <textarea name="descripcion" rows="3" placeholder="Descripción"><?php echo htmlspecialchars($editDoc['descripcion']); ?></textarea>
            <button type="submit">Actualizar documento</button>
            <a href="gestion_documental.php"><button type="button" class="small-btn">Cancelar</button></a>
        </form>
    <?php } else { ?>
        <h3>Nuevo documento</h3>
        <form method="POST" action="gestion_documental.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="create">
            <input type="text" name="nombre" placeholder="Nombre del documento" required>
            <input type="text" name="categoria" placeholder="Categoría (Ej: Manual, Contrato, Informe)">
            <textarea name="descripcion" rows="3" placeholder="Descripción"></textarea>
            <input type="file" name="archivo" required>
            <button type="submit">Guardar documento</button>
        </form>
    <?php } ?>

    <form method="GET" action="gestion_documental.php" style="display: flex; gap: 10px; margin-top: 20px;">
        <input type="text" name="buscar" placeholder="Buscar por nombre o categoría" value="<?php echo htmlspecialchars($buscar); ?>">
        <button type="submit" class="small-btn">Buscar</button>
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Tipo</th>
            <th>Categoría</th>
            <th>Versión</th>
            <th>Estado</th>
            <th>Subido por</th>
            <th>Fecha</th>
            <th>Acciones</th>
        </tr>
        <?php while ($doc = $documentos->fetch_assoc()) { ?>
        <tr>
            <td><?php echo $doc['id']; ?></td>
            <td><?php echo htmlspecialchars($doc['nombre']); ?></td>
            <td><?php echo htmlspecialchars($doc['tipo']); ?></td>
            <td><?php echo htmlspecialchars($doc['categoria']); ?></td>
            <td>v<?php echo $doc['version_actual']; ?></td>
            <td><?php echo htmlspecialchars($doc['estado']); ?></td>
            <td><?php echo htmlspecialchars($doc['usuario']); ?></td>
            <td><?php echo $doc['created_at']; ?></td>
            <td>
                <a href="../uploads/<?php echo rawurlencode($doc['archivo']); ?>" target="_blank"><button type="button" class="small-btn">Ver</button></a>
                <a href="gestion_documental.php?edit=<?php echo $doc['id']; ?>"><button type="button" class="small-btn">Editar</button></a>
                <a href="versiones.php?documento=<?php echo $doc['id']; ?>"><button type="button" class="small-btn">Versiones</button></a>
                <form method="POST" action="gestion_documental.php" style="display:inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $doc['id']; ?>">
                    <button type="submit" class="small-btn" onclick="return confirm('¿Desea eliminar este documento y todas sus versiones?')">Eliminar</button>
                </form>
            </td>
        </tr>
        <?php } ?>
    </table>

    <br>
    <a href="../dashboard.php"><button>Volver al menú</button></a>
</div>

</body>
</html>
