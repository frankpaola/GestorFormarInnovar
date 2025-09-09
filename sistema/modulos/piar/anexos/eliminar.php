<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if (!isset($_GET['id'])) {
    $_SESSION['error'] = 'No se especificó el PIAR a eliminar';
    header('Location: ../piar.php');
    exit;
}

$piarId = $_GET['id'];

try {
    // Iniciar transacción para eliminar también los anexos relacionados
    $pdo->beginTransaction();
    
    // 1. Eliminar los anexos del PIAR
    $stmt = $pdo->prepare("DELETE FROM piar_anexos WHERE piar_id = ?");
    $stmt->execute([$piarId]);
    
    // 2. Eliminar el PIAR
    $stmt = $pdo->prepare("DELETE FROM piars WHERE id = ?");
    $stmt->execute([$piarId]);
    
    $pdo->commit();
    
    $_SESSION['mensaje'] = 'PIAR eliminado correctamente';
    
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['error'] = 'Error al eliminar el PIAR: ' . $e->getMessage();
}

header('Location: ../../../roles/admin/piar/piar.php');
exit;
?>