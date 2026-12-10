<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: ../login.php');
    exit();
}

include '../db.php';
verificarPermiso($conn, 'permisos');

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'crearRol') {
        $nombre = strtolower(trim($_POST['nombre'] ?? ''));
        $descripcion = trim($_POST['descripcion'] ?? '');

        if ($nombre === '') {
            $error = 'El nombre del rol es obligatorio';
        } else {
            $stmt = $conn->prepare("INSERT IGNORE INTO roles (nombre, descripcion) VALUES (?, ?)");
            $stmt->bind_param('ss', $nombre, $descripcion);
            $stmt->execute();
            if ($stmt->affected_rows > 0) {
                registrarAuditoria($conn, 'Roles y Permisos', 'Crear rol', 'Rol creado: ' . $nombre);
                $mensaje = 'Rol creado';
            } else {
                $error = 'Ese rol ya existe';
            }
            $stmt->close();
        }
    }

    if ($action === 'eliminarRol') {
        $nombre = $_POST['nombre'] ?? '';
        $stmt = $conn->prepare("SELECT COUNT(*) FROM usuarios WHERE rol = ?");
        $stmt->bind_param('s', $nombre);
        $stmt->execute();
        $enUso = $stmt->get_result()->fetch_row()[0];
        $stmt->close();

        if ($nombre === 'admin') {
            $error = 'El rol admin no se puede eliminar';
        } elseif ($enUso > 0) {
            $error = 'No se puede eliminar, hay ' . $enUso . ' usuario(s) con ese rol';
        } else {
            $stmt = $conn->prepare("DELETE FROM permisos WHERE rol = ?");
            $stmt->bind_param('s', $nombre);
            $stmt->execute();
            $stmt->close();
            $stmt = $conn->prepare("DELETE FROM roles WHERE nombre = ?");
            $stmt->bind_param('s', $nombre);
            $stmt->execute();
            $stmt->close();
            registrarAuditoria($conn, 'Roles y Permisos', 'Eliminar rol', 'Rol eliminado: ' . $nombre);
            $mensaje = 'Rol eliminado';
        }
    }

    if ($action === 'guardarPermisos') {
        $marcados = $_POST['permiso'] ?? [];
        $conn->query("DELETE FROM permisos WHERE rol <> 'admin'");

        $stmt = $conn->prepare("INSERT INTO permisos (rol, modulo_id) VALUES (?, ?)");
        foreach ($marcados as $rol => $modulosRol) {
            if ($rol === 'admin') {
                continue;
            }
            foreach ($modulosRol as $moduloId => $valor) {
                $moduloId = (int)$moduloId;
                $stmt->bind_param('si', $rol, $moduloId);
                $stmt->execute();
            }
        }
        $stmt->close();

        registrarAuditoria($conn, 'Roles y Permisos', 'Editar permisos', 'Se actualizaron los permisos por rol');
        $mensaje = 'Permisos guardados';
    }

    if ($action === 'guardarModulos') {
        $nombres = $_POST['nombre_modulo'] ?? [];
        $ordenes = $_POST['orden'] ?? [];
        $activos = $_POST['activo'] ?? [];

        $stmt = $conn->prepare("UPDATE modulos SET nombre = ?, orden = ?, activo = ? WHERE id = ?");
        foreach ($nombres as $id => $nombre) {
            $id = (int)$id;
            $nombre = trim($nombre);
            $orden = (int)($ordenes[$id] ?? 0);
            $activo = isset($activos[$id]) ? 1 : 0;
            if ($nombre !== '') {
                $stmt->bind_param('siii', $nombre, $orden, $activo, $id);
                $stmt->execute();
            }
        }
        $stmt->close();

        registrarAuditoria($conn, 'Roles y Permisos', 'Editar módulos', 'Se actualizaron los módulos del menú');
        $mensaje = 'Módulos guardados';
    }
}

$roles = [];
$res = $conn->query("SELECT * FROM roles ORDER BY id");
while ($fila = $res->fetch_assoc()) {
    $roles[] = $fila;
}

$modulos = [];
$res = $conn->query("SELECT * FROM modulos ORDER BY orden");
while ($fila = $res->fetch_assoc()) {
    $modulos[] = $fila;
}

$permisos = [];
$res = $conn->query("SELECT rol, modulo_id FROM permisos");
while ($fila = $res->fetch_assoc()) {
    $permisos[$fila['rol']][$fila['modulo_id']] = true;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Roles y Permisos</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .small-btn { width: auto; padding: 6px 10px; margin: 2px; }
        .ok { background: #d8f5d8; border: 1px solid #8cd18c; padding: 10px; border-radius: 8px; }
        td input[type=checkbox] { width: auto; }
        td input[type=text], td input[type=number] { margin: 0; padding: 6px; }
        .form-inline { display: flex; gap: 10px; }
        .form-inline input { flex: 1; }
        .form-inline button { width: auto; }
    </style>
</head>
<body>

<div class="container" style="width: 1000px; max-width: 95%;">
    <h2>ROLES Y PERMISOS</h2>

    <?php if ($mensaje !== '') { ?><p class="ok"><?php echo $mensaje; ?></p><?php } ?>
    <?php if ($error !== '') { ?><p class="error-message"><?php echo $error; ?></p><?php } ?>

    <h3>Roles</h3>
    <form method="POST" action="permisos.php" class="form-inline">
        <input type="hidden" name="action" value="crearRol">
        <input type="text" name="nombre" placeholder="Nombre del rol" required>
        <input type="text" name="descripcion" placeholder="Descripción">
        <button type="submit">Crear rol</button>
    </form>

    <table>
        <tr>
            <th>Rol</th>
            <th>Descripción</th>
            <th>Acción</th>
        </tr>
        <?php foreach ($roles as $r) { ?>
        <tr>
            <td><?php echo htmlspecialchars($r['nombre']); ?></td>
            <td><?php echo htmlspecialchars($r['descripcion']); ?></td>
            <td>
                <?php if ($r['nombre'] !== 'admin') { ?>
                <form method="POST" action="permisos.php" style="display:inline;">
                    <input type="hidden" name="action" value="eliminarRol">
                    <input type="hidden" name="nombre" value="<?php echo htmlspecialchars($r['nombre']); ?>">
                    <button type="submit" class="small-btn" onclick="return confirm('¿Eliminar este rol?')">Eliminar</button>
                </form>
                <?php } ?>
            </td>
        </tr>
        <?php } ?>
    </table>

    <h3>Permisos por rol</h3>
    <form method="POST" action="permisos.php">
        <input type="hidden" name="action" value="guardarPermisos">
        <table>
            <tr>
                <th>Módulo</th>
                <?php foreach ($roles as $r) { ?>
                    <th><?php echo htmlspecialchars($r['nombre']); ?></th>
                <?php } ?>
            </tr>
            <?php foreach ($modulos as $m) { ?>
            <tr>
                <td><?php echo htmlspecialchars($m['nombre']); ?></td>
                <?php foreach ($roles as $r) { ?>
                    <td>
                        <?php if ($r['nombre'] === 'admin') { ?>
                            <input type="checkbox" checked disabled>
                        <?php } else { ?>
                            <input type="checkbox" name="permiso[<?php echo htmlspecialchars($r['nombre']); ?>][<?php echo $m['id']; ?>]" value="1" <?php echo isset($permisos[$r['nombre']][$m['id']]) ? 'checked' : ''; ?>>
                        <?php } ?>
                    </td>
                <?php } ?>
            </tr>
            <?php } ?>
        </table>
        <br>
        <button type="submit">Guardar permisos</button>
    </form>

    <h3>Módulos del sistema</h3>
    <form method="POST" action="permisos.php">
        <input type="hidden" name="action" value="guardarModulos">
        <table>
            <tr>
                <th>Clave</th>
                <th>Nombre en el menú</th>
                <th>Orden</th>
                <th>Activo</th>
            </tr>
            <?php foreach ($modulos as $m) { ?>
            <tr>
                <td><?php echo htmlspecialchars($m['clave']); ?></td>
                <td><input type="text" name="nombre_modulo[<?php echo $m['id']; ?>]" value="<?php echo htmlspecialchars($m['nombre']); ?>"></td>
                <td><input type="number" name="orden[<?php echo $m['id']; ?>]" value="<?php echo $m['orden']; ?>" style="width: 70px;"></td>
                <td><input type="checkbox" name="activo[<?php echo $m['id']; ?>]" value="1" <?php echo $m['activo'] ? 'checked' : ''; ?>></td>
            </tr>
            <?php } ?>
        </table>
        <br>
        <button type="submit">Guardar módulos</button>
    </form>

    <br>
    <a href="../dashboard.php"><button>Volver al menú</button></a>
</div>

</body>
</html>
