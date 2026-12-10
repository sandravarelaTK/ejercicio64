<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: ../login.php');
    exit();
}

include '../db.php';
verificarPermiso($conn, 'configuracion');

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'sistema') {
        $nombreSistema = trim($_POST['nombre_sistema'] ?? '');
        $tamano = (int)($_POST['tamano_maximo_mb'] ?? 5);
        $extensiones = strtolower(str_replace(' ', '', $_POST['extensiones_permitidas'] ?? ''));

        if ($nombreSistema === '' || $tamano < 1 || $extensiones === '') {
            $error = 'Todos los campos son obligatorios';
        } else {
            $datos = [
                'nombre_sistema' => $nombreSistema,
                'tamano_maximo_mb' => (string)$tamano,
                'extensiones_permitidas' => $extensiones
            ];
            foreach ($datos as $clave => $valor) {
                $stmt = $conn->prepare("REPLACE INTO configuracion (clave, valor) VALUES (?, ?)");
                $stmt->bind_param('ss', $clave, $valor);
                $stmt->execute();
                $stmt->close();
            }
            registrarAuditoria($conn, 'Configuración', 'Editar', 'Actualizó la configuración del sistema');
            $mensaje = 'Configuración guardada';
        }
    }

    if ($action === 'password') {
        $actual = $_POST['actual'] ?? '';
        $nueva = $_POST['nueva'] ?? '';
        $confirmar = $_POST['confirmar'] ?? '';
        $id = (int)($_SESSION['usuario_id'] ?? 0);

        $stmt = $conn->prepare("SELECT password FROM usuarios WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$fila || !password_verify($actual, $fila['password'])) {
            $error = 'La contraseña actual no es correcta';
        } elseif (strlen($nueva) < 6) {
            $error = 'La nueva contraseña debe tener mínimo 6 caracteres';
        } elseif ($nueva !== $confirmar) {
            $error = 'Las contraseñas no coinciden';
        } else {
            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            $stmt->bind_param('si', $hash, $id);
            $stmt->execute();
            $stmt->close();
            registrarAuditoria($conn, 'Configuración', 'Cambiar contraseña', 'El usuario cambió su contraseña');
            $mensaje = 'Contraseña actualizada';
        }
    }
}

$nombreSistema = obtenerConfig($conn, 'nombre_sistema');
$tamano = obtenerConfig($conn, 'tamano_maximo_mb');
$extensiones = obtenerConfig($conn, 'extensiones_permitidas');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Configuración</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .ok { background: #d8f5d8; border: 1px solid #8cd18c; padding: 10px; border-radius: 8px; }
        label { display: block; text-align: left; font-weight: bold; margin-top: 8px; }
    </style>
</head>
<body>

<div class="container" style="width: 600px; max-width: 95%;">
    <h2>CONFIGURACIÓN</h2>

    <?php if ($mensaje !== '') { ?><p class="ok"><?php echo $mensaje; ?></p><?php } ?>
    <?php if ($error !== '') { ?><p class="error-message"><?php echo $error; ?></p><?php } ?>

    <h3>Datos del sistema</h3>
    <form method="POST" action="configuracion.php">
        <input type="hidden" name="action" value="sistema">
        <label>Nombre del sistema</label>
        <input type="text" name="nombre_sistema" value="<?php echo htmlspecialchars($nombreSistema); ?>" required>
        <label>Tamaño máximo de archivo (MB)</label>
        <input type="number" name="tamano_maximo_mb" min="1" value="<?php echo htmlspecialchars($tamano); ?>" required>
        <label>Extensiones permitidas (separadas por coma)</label>
        <input type="text" name="extensiones_permitidas" value="<?php echo htmlspecialchars($extensiones); ?>" required>
        <button type="submit">Guardar configuración</button>
    </form>

    <h3>Cambiar mi contraseña</h3>
    <form method="POST" action="configuracion.php">
        <input type="hidden" name="action" value="password">
        <input type="password" name="actual" placeholder="Contraseña actual" required>
        <input type="password" name="nueva" placeholder="Nueva contraseña" required>
        <input type="password" name="confirmar" placeholder="Confirmar nueva contraseña" required>
        <button type="submit">Cambiar contraseña</button>
    </form>

    <br>
    <a href="../dashboard.php"><button>Volver al menú</button></a>
</div>

</body>
</html>
