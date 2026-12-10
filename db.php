<?php

$conn = new mysqli("localhost", "root", "", "crud_app6");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8");

function ensureDatabaseSchema($conn)
{
    $createQueries = [
        "CREATE TABLE IF NOT EXISTS usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL,
            password VARCHAR(255) NOT NULL,
            rol VARCHAR(50) NOT NULL DEFAULT 'usuario',
            estado VARCHAR(20) NOT NULL DEFAULT 'activo',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS validaciones_archivos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            cliente VARCHAR(150) NOT NULL DEFAULT '',
            nombre_validacion VARCHAR(200) NOT NULL DEFAULT '',
            fecha_validacion DATE NULL,
            responsable_validacion VARCHAR(150) NOT NULL DEFAULT '',
            descripcion TEXT,
            archivo_demo VARCHAR(255) NOT NULL DEFAULT '',
            estado VARCHAR(20) NOT NULL DEFAULT 'activo',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS archivos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            cliente VARCHAR(150) NOT NULL DEFAULT '',
            nombre_validacion VARCHAR(200) NOT NULL DEFAULT '',
            fecha_validacion DATE NULL,
            responsable_validacion VARCHAR(150) NOT NULL DEFAULT '',
            descripcion TEXT,
            archivo_demo VARCHAR(255) NOT NULL DEFAULT '',
            estado VARCHAR(20) NOT NULL DEFAULT 'activo',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS documentos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(200) NOT NULL,
            tipo VARCHAR(50) NOT NULL DEFAULT '',
            categoria VARCHAR(100) NOT NULL DEFAULT '',
            descripcion TEXT,
            archivo VARCHAR(255) NOT NULL DEFAULT '',
            version_actual INT NOT NULL DEFAULT 1,
            estado VARCHAR(20) NOT NULL DEFAULT 'pendiente',
            usuario VARCHAR(100) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS versiones (
            id INT AUTO_INCREMENT PRIMARY KEY,
            documento_id INT NOT NULL,
            version INT NOT NULL,
            archivo VARCHAR(255) NOT NULL DEFAULT '',
            comentario TEXT,
            usuario VARCHAR(100) NOT NULL DEFAULT '',
            fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS aprobaciones (
            id INT AUTO_INCREMENT PRIMARY KEY,
            documento_id INT NOT NULL,
            decision VARCHAR(20) NOT NULL,
            comentario TEXT,
            usuario VARCHAR(100) NOT NULL DEFAULT '',
            fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS auditoria (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario VARCHAR(100) NOT NULL DEFAULT '',
            modulo VARCHAR(100) NOT NULL DEFAULT '',
            accion VARCHAR(100) NOT NULL DEFAULT '',
            detalle TEXT,
            fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE IF NOT EXISTS configuracion (
            clave VARCHAR(100) PRIMARY KEY,
            valor VARCHAR(255) NOT NULL DEFAULT ''
        )",
        "CREATE TABLE IF NOT EXISTS roles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(50) NOT NULL UNIQUE,
            descripcion VARCHAR(255) NOT NULL DEFAULT ''
        )",
        "CREATE TABLE IF NOT EXISTS modulos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            clave VARCHAR(50) NOT NULL UNIQUE,
            nombre VARCHAR(100) NOT NULL,
            url VARCHAR(255) NOT NULL,
            orden INT NOT NULL DEFAULT 0,
            activo TINYINT NOT NULL DEFAULT 1
        )",
        "CREATE TABLE IF NOT EXISTS permisos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rol VARCHAR(50) NOT NULL,
            modulo_id INT NOT NULL,
            UNIQUE KEY rol_modulo (rol, modulo_id)
        )"
    ];

    foreach ($createQueries as $query) {
        if (!$conn->query($query)) {
            throw new Exception("Error al crear la estructura: " . $conn->error);
        }
    }

    $columnsUsuarios = [];
    $colResult = $conn->query("SHOW COLUMNS FROM usuarios");
    while ($col = $colResult->fetch_assoc()) {
        $columnsUsuarios[] = $col['Field'];
    }

    foreach (['rol', 'estado', 'created_at'] as $column) {
        if (!in_array($column, $columnsUsuarios, true)) {
            $alter = match ($column) {
                'rol' => "ALTER TABLE usuarios ADD COLUMN rol VARCHAR(50) NOT NULL DEFAULT 'usuario'",
                'estado' => "ALTER TABLE usuarios ADD COLUMN estado VARCHAR(20) NOT NULL DEFAULT 'activo'",
                'created_at' => "ALTER TABLE usuarios ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
            };
            if (!$conn->query($alter)) {
                throw new Exception("Error al ajustar columnas de usuarios: " . $conn->error);
            }
        }
    }

    $columnsArchivos = [];
    $colArchivos = $conn->query("SHOW COLUMNS FROM archivos");
    while ($col = $colArchivos->fetch_assoc()) {
        $columnsArchivos[] = $col['Field'];
    }

    $archivoColumns = [
        'cliente' => "ALTER TABLE archivos ADD COLUMN cliente VARCHAR(150) NOT NULL DEFAULT ''",
        'nombre_validacion' => "ALTER TABLE archivos ADD COLUMN nombre_validacion VARCHAR(200) NOT NULL DEFAULT ''",
        'fecha_validacion' => "ALTER TABLE archivos ADD COLUMN fecha_validacion DATE NULL",
        'responsable_validacion' => "ALTER TABLE archivos ADD COLUMN responsable_validacion VARCHAR(150) NOT NULL DEFAULT ''",
        'descripcion' => "ALTER TABLE archivos ADD COLUMN descripcion TEXT",
        'archivo_demo' => "ALTER TABLE archivos ADD COLUMN archivo_demo VARCHAR(255) NOT NULL DEFAULT ''",
        'ruta' => "ALTER TABLE archivos ADD COLUMN ruta VARCHAR(255) DEFAULT ''",
        'usuario_id' => "ALTER TABLE archivos ADD COLUMN usuario_id INT NULL",
        'estado' => "ALTER TABLE archivos ADD COLUMN estado VARCHAR(20) NOT NULL DEFAULT 'activo'",
        'created_at' => "ALTER TABLE archivos ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
    ];

    foreach ($archivoColumns as $column => $alter) {
        if (!in_array($column, $columnsArchivos, true)) {
            $result = $conn->query($alter);
            if ($result === false) {
                $error = $conn->error;
                if (stripos($error, 'duplicate column') === false && stripos($error, 'already exists') === false) {
                    throw new Exception("Error al ajustar columnas de archivos: " . $error);
                }
            }
        }
    }

    $checkUnique = $conn->query("SHOW INDEX FROM usuarios WHERE Column_name = 'email' AND Non_unique = 0");
    if ($checkUnique && $checkUnique->num_rows === 0) {
        $conn->query("CREATE UNIQUE INDEX IF NOT EXISTS email_unique ON usuarios (email)");
    }

    $checkAdmin = $conn->query("SELECT id FROM usuarios WHERE email = 'admin@gmail.com' LIMIT 1");
    if ($checkAdmin && $checkAdmin->num_rows === 0) {
        $adminPassword = password_hash('123456', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $nombre, $email, $adminPassword, $rol);
        $nombre = 'admin';
        $email = 'admin@gmail.com';
        $rol = 'admin';
        $stmt->execute();
        $stmt->close();
    }

    $conn->query("INSERT IGNORE INTO configuracion (clave, valor) VALUES
        ('nombre_sistema', 'SISTEMA DE GESTIÓN DOCUMENTAL VPS'),
        ('tamano_maximo_mb', '5'),
        ('extensiones_permitidas', 'pdf,doc,docx,xls,xlsx,txt,jpg,png')");

    $conn->query("INSERT IGNORE INTO roles (nombre, descripcion) VALUES
        ('admin', 'Acceso total al sistema'),
        ('aprobador', 'Revisa y aprueba documentos'),
        ('usuario', 'Sube y consulta documentos')");

    $conn->query("INSERT IGNORE INTO modulos (clave, nombre, url, orden) VALUES
        ('usuarios', 'Gestión de Usuarios', 'documentacion.php?tab=usuarios', 1),
        ('documental', 'Gestión Documental', 'modulos/gestion_documental.php', 2),
        ('versiones', 'Control de Versiones', 'modulos/versiones.php', 3),
        ('aprobaciones', 'Aprobaciones', 'modulos/aprobaciones.php', 4),
        ('auditoria', 'Auditoría', 'modulos/auditoria.php', 5),
        ('reportes', 'Reportes', 'modulos/reportes.php', 6),
        ('configuracion', 'Configuración', 'modulos/configuracion.php', 7),
        ('permisos', 'Roles y Permisos', 'modulos/permisos.php', 8)");

    $totalPermisos = $conn->query("SELECT COUNT(*) FROM permisos")->fetch_row()[0];
    if ($totalPermisos == 0) {
        $conn->query("INSERT INTO permisos (rol, modulo_id) SELECT 'admin', id FROM modulos");
        $conn->query("INSERT INTO permisos (rol, modulo_id) SELECT 'aprobador', id FROM modulos WHERE clave IN ('documental', 'versiones', 'aprobaciones', 'reportes')");
        $conn->query("INSERT INTO permisos (rol, modulo_id) SELECT 'usuario', id FROM modulos WHERE clave IN ('documental', 'versiones')");
    }
}

function tienePermiso($conn, $clave)
{
    $rol = $_SESSION['rol'] ?? '';
    if ($rol === 'admin') {
        return true;
    }
    $stmt = $conn->prepare("SELECT p.id FROM permisos p INNER JOIN modulos m ON m.id = p.modulo_id WHERE p.rol = ? AND m.clave = ? AND m.activo = 1");
    $stmt->bind_param('ss', $rol, $clave);
    $stmt->execute();
    $existe = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $existe;
}

function verificarPermiso($conn, $clave, $rutaDashboard = '../dashboard.php')
{
    if (!tienePermiso($conn, $clave)) {
        $_SESSION['aviso'] = 'No tiene permiso para entrar a ese módulo';
        header('Location: ' . $rutaDashboard);
        exit();
    }
}

function registrarAuditoria($conn, $modulo, $accion, $detalle)
{
    $usuario = $_SESSION['usuario'] ?? 'sistema';
    $stmt = $conn->prepare("INSERT INTO auditoria (usuario, modulo, accion, detalle) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('ssss', $usuario, $modulo, $accion, $detalle);
    $stmt->execute();
    $stmt->close();
}

function obtenerConfig($conn, $clave, $defecto = '')
{
    $stmt = $conn->prepare("SELECT valor FROM configuracion WHERE clave = ?");
    $stmt->bind_param('s', $clave);
    $stmt->execute();
    $res = $stmt->get_result();
    $fila = $res->fetch_assoc();
    $stmt->close();
    return $fila ? $fila['valor'] : $defecto;
}


try {
    ensureDatabaseSchema($conn);
} catch (Exception $e) {
    die($e->getMessage());
}
