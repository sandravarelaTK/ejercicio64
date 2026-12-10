<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: ../login.php');
    exit();
}

include '../db.php';
verificarPermiso($conn, 'auditoria');

$usuario = trim($_GET['usuario'] ?? '');
$modulo = trim($_GET['modulo'] ?? '');
$desde = $_GET['desde'] ?? '';
$hasta = $_GET['hasta'] ?? '';

$sql = "SELECT * FROM auditoria WHERE 1=1";
$tipos = '';
$valores = [];

if ($usuario !== '') {
    $sql .= " AND usuario LIKE ?";
    $tipos .= 's';
    $valores[] = '%' . $usuario . '%';
}
if ($modulo !== '') {
    $sql .= " AND modulo = ?";
    $tipos .= 's';
    $valores[] = $modulo;
}
if ($desde !== '') {
    $sql .= " AND DATE(fecha) >= ?";
    $tipos .= 's';
    $valores[] = $desde;
}
if ($hasta !== '') {
    $sql .= " AND DATE(fecha) <= ?";
    $tipos .= 's';
    $valores[] = $hasta;
}
$sql .= " ORDER BY id DESC LIMIT 200";

$stmt = $conn->prepare($sql);
if ($tipos !== '') {
    $stmt->bind_param($tipos, ...$valores);
}
$stmt->execute();
$registros = $stmt->get_result();

$modulos = $conn->query("SELECT DISTINCT modulo FROM auditoria ORDER BY modulo");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Auditoría</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .filtros { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .filtros input, .filtros select { flex: 1; min-width: 140px; margin: 0; padding: 10px; }
        .filtros button { width: auto; }
        select { border: 3px solid #242323; border-radius: 8px; }
    </style>
</head>
<body>

<div class="container" style="width: 1000px; max-width: 95%;">
    <h2>AUDITORÍA</h2>

    <form method="GET" action="auditoria.php" class="filtros">
        <input type="text" name="usuario" placeholder="Usuario" value="<?php echo htmlspecialchars($usuario); ?>">
        <select name="modulo">
            <option value="">Todos los módulos</option>
            <?php while ($m = $modulos->fetch_assoc()) { ?>
                <option value="<?php echo htmlspecialchars($m['modulo']); ?>" <?php echo $m['modulo'] === $modulo ? 'selected' : ''; ?>><?php echo htmlspecialchars($m['modulo']); ?></option>
            <?php } ?>
        </select>
        <input type="date" name="desde" value="<?php echo htmlspecialchars($desde); ?>">
        <input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta); ?>">
        <button type="submit">Filtrar</button>
        <a href="auditoria.php"><button type="button">Limpiar</button></a>
    </form>

    <table>
        <tr>
            <th>ID</th>
            <th>Fecha</th>
            <th>Usuario</th>
            <th>Módulo</th>
            <th>Acción</th>
            <th>Detalle</th>
        </tr>
        <?php while ($r = $registros->fetch_assoc()) { ?>
        <tr>
            <td><?php echo $r['id']; ?></td>
            <td><?php echo $r['fecha']; ?></td>
            <td><?php echo htmlspecialchars($r['usuario']); ?></td>
            <td><?php echo htmlspecialchars($r['modulo']); ?></td>
            <td><?php echo htmlspecialchars($r['accion']); ?></td>
            <td><?php echo htmlspecialchars($r['detalle']); ?></td>
        </tr>
        <?php } ?>
    </table>

    <br>
    <a href="../dashboard.php"><button>Volver al menú</button></a>
</div>

</body>
</html>
