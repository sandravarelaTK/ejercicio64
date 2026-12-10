<?php
session_start();
include 'db.php';

function wantsJson()
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return stripos($accept, 'application/json') !== false || stripos($accept, 'text/html') === false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json)) {
            $_POST = array_merge($_POST, $json);
        }
    }

    $usuario = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario !== '' && $password !== '') {
        $usuario_safe = $conn->real_escape_string($usuario);
        $sql = "SELECT id, nombre, email, password, rol FROM usuarios WHERE LOWER(nombre)=LOWER('$usuario_safe') OR LOWER(email)=LOWER('$usuario_safe') LIMIT 1";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (password_verify($password, $row['password'])) {
                $_SESSION['usuario'] = $row['nombre'];
                $_SESSION['usuario_id'] = $row['id'];
                $_SESSION['rol'] = $row['rol'];
                registrarAuditoria($conn, 'Sesión', 'Iniciar sesión', 'Ingreso al sistema');
                if (wantsJson()) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true, 'message' => 'Login exitoso']);
                    exit();
                }
                header('Location: dashboard.php');
                exit();
            }
        }
    }

    if (wantsJson()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Usuario o contraseña incorrectos']);
        exit();
    }

    $errorLogin = 'Usuario o contraseña incorrectos';
}

if (!wantsJson()) {
    header('Content-Type: text/html; charset=utf-8');
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login VPS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>INICIO DE SESIÓN</h2>

    <?php if (isset($errorLogin)) { ?><p class="error-message"><?php echo $errorLogin; ?></p><?php } ?>

    <form method="POST">
        <input type="text" name="usuario" placeholder="Usuario o correo" required>
        <input type="password" name="password" placeholder="Contraseña" required>
        <button type="submit">INICIAR SESIÓN</button>
    </form>
</div>
</body>
</html>