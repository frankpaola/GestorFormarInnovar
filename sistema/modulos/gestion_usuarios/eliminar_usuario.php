<?php
require_once '../../core/auth.php';
require_once '../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if (!isset($_GET['id'])) {
    header('Location: gestion_usuarios.php');
    exit;
}

$id = $_GET['id'];

// No permitir eliminarse a sí mismo
if ($id == $_SESSION['usuario_id']) {
    $_SESSION['error'] = 'No puedes eliminar tu propio usuario';
    header('Location: gestion_usuarios.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['mensaje'] = 'Usuario eliminado correctamente';
    } else {
        $_SESSION['error'] = 'Usuario no encontrado';
    }
} catch (PDOException $e) {
    $_SESSION['error'] = 'Error al eliminar el usuario: ' . $e->getMessage();
}

header('Location: gestion_usuarios.php');
?>