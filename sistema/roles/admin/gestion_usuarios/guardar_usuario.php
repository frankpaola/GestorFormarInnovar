<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol('superusuario');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: gestion_usuarios.php');
    exit;
}

$id = $_POST['usuario_id'] ?? null;
$username = $_POST['username'];
$nombre_completo = $_POST['nombre_completo'];
$rol = $_POST['rol'];
$password = $_POST['password'];

// Validaciones básicas
if (empty($username) || empty($nombre_completo) || empty($rol)) {
    $_SESSION['error'] = 'Todos los campos son requeridos';
    header('Location: gestion_usuarios.php');
    exit;
}

try {
    if ($id) {
        // Actualizar usuario existente
        if (!empty($password)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET username = ?, nombre_completo = ?, rol = ?, password = ? WHERE id = ?");
            $stmt->execute([$username, $nombre_completo, $rol, $password_hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE usuarios SET username = ?, nombre_completo = ?, rol = ? WHERE id = ?");
            $stmt->execute([$username, $nombre_completo, $rol, $id]);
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
        $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, nombre_completo, rol) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $password_hash, $nombre_completo, $rol]);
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