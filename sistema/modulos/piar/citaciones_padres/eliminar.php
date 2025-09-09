<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

$citacionId = intval($_GET['id']);

try {
    $stmt = $pdo->prepare("DELETE FROM citaciones_padres WHERE id = ?");
    $stmt->execute([$citacionId]);
    
    $_SESSION['mensaje'] = 'Citación eliminada correctamente';
    
} catch (PDOException $e) {
    $_SESSION['error'] = 'Error al eliminar la citación: ' . $e->getMessage();
}

header('Location: citaciones_padres.php');
exit;
?>