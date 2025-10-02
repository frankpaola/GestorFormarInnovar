<?php
require_once '../../core/auth.php';
require_once '../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: gestion_usuarios.php');
    exit;
}

$id = $_POST['usuario_id'] ?? null;
$username = $_POST['username'];
$nombre_completo = $_POST['nombre_completo'];
$email = $_POST['email'];
$telefono = $_POST['telefono'];
$rol = $_POST['rol'];
$sede = $_POST['sede']; // NUEVO CAMPO
$password = $_POST['password'];

// Validaciones básicas
if (empty($username) || empty($nombre_completo) || empty($email) || empty($telefono) || empty($rol) || empty($sede)) {
    $_SESSION['error'] = 'Todos los campos son requeridos';
    header('Location: gestion_usuarios.php');
    exit;
}

// Validar formato de email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'El formato del email no es válido';
    header('Location: gestion_usuarios.php');
    exit;
}

try {
    if ($id) {
        // Actualizar usuario existente
        if (!empty($password)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET username = ?, nombre_completo = ?, email = ?, telefono = ?, rol = ?, sede = ?, password = ? WHERE id = ?");
            $stmt->execute([$username, $nombre_completo, $email, $telefono, $rol, $sede, $password_hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE usuarios SET username = ?, nombre_completo = ?, email = ?, telefono = ?, rol = ?, sede = ? WHERE id = ?");
            $stmt->execute([$username, $nombre_completo, $email, $telefono, $rol, $sede, $id]);
        }
        $_SESSION['mensaje'] = 'Usuario actualizado correctamente';
    } else {
        // Crear nuevo usuario
        if (empty($password)) {
            $_SESSION['error'] = 'La contraseña es requerida para nuevos usuarios';
            header('Location: gestion_usuarios.php');
            exit;
        }
        
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, nombre_completo, email, telefono, rol, sede) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, $password_hash, $nombre_completo, $email, $telefono, $rol, $sede]);
        $_SESSION['mensaje'] = 'Usuario creado correctamente';
    }
} catch (PDOException $e) {
    if ($e->errorInfo[1] === 1062) {
        $_SESSION['error'] = 'El nombre de usuario ya existe';
    } else {
        $_SESSION['error'] = 'Error al guardar el usuario: ' . $e->getMessage();
    }
}

header('Location: gestion_usuarios.php');
?>