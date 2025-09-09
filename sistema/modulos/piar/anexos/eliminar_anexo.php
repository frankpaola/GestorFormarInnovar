<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if (!isset($_GET['id']) || !isset($_GET['anexo'])) {
    $_SESSION['error'] = 'Parámetros incorrectos';
    header('Location: ../piar.php');
    exit;
}

$piarId = $_GET['id'];
$anexo = $_GET['anexo'];

// Validar que el anexo sea válido
$anexosValidos = ['anexo1', 'anexo2', 'anexo3'];
if (!in_array($anexo, $anexosValidos)) {
    $_SESSION['error'] = 'Anexo no válido';
    header('Location: editar.php?id=' . $piarId);
    exit;
}

try {
    // Eliminar el anexo específico
    $tabla = 'piar_' . $anexo;
    $stmt = $pdo->prepare("DELETE FROM $tabla WHERE piar_id = ?");
    $stmt->execute([$piarId]);
    
    $_SESSION['mensaje'] = ucfirst($anexo) . ' eliminado correctamente';
    
} catch (PDOException $e) {
    $_SESSION['error'] = 'Error al eliminar el anexo: ' . $e->getMessage();
}

header('Location: editar.php?id=' . $piarId);
exit;
?>