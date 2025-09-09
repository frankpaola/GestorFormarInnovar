<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

$atencionId = intval($_GET['id']);

try {
    $pdo->beginTransaction();
    
    // Eliminar firmas
    $stmt = $pdo->prepare("DELETE FROM atenciones_padres_firmas WHERE atencion_id = ?");
    $stmt->execute([$atencionId]);
    
    // Eliminar asistentes
    $stmt = $pdo->prepare("DELETE FROM atenciones_padres_asistentes WHERE atencion_id = ?");
    $stmt->execute([$atencionId]);
    
    // Eliminar atención principal
    $stmt = $pdo->prepare("DELETE FROM atenciones_padres WHERE id = ?");
    $stmt->execute([$atencionId]);
    
    $pdo->commit();
    $_SESSION['mensaje'] = 'Atención a padres eliminada correctamente';
    
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['error'] = 'Error al eliminar la atención: ' . $e->getMessage();
}

header('Location: atencion_padres.php');
exit;