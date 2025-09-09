<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /GestorFormarInnovar/sistema/modulos/piar/citaciones_padres/citaciones_padres.php');
    exit;
}

$citacionId = intval($_POST['id']);

try {
    // Actualizar la citación (todos los campos son opcionales)
    $stmt = $pdo->prepare("
        UPDATE citaciones_padres SET
            ciudad = ?,
            fecha = ?,
            padre1_nombre = ?,
            padre2_nombre = ?,
            asunto = ?,
            contenido = ?,
            firmante_nombre = ?,
            firmante_rol = ?
        WHERE id = ?
    ");
    
    $stmt->execute([
        $_POST['ciudad'] ?? '',
        $_POST['fecha'] ?? '',
        $_POST['padre1_nombre'] ?? '',
        $_POST['padre2_nombre'] ?? '',
        $_POST['asunto'] ?? '',
        $_POST['contenido'] ?? '',
        $_POST['firmante_nombre'] ?? '',
        $_POST['firmante_rol'] ?? '',
        $citacionId
    ]);
    
    $_SESSION['mensaje'] = 'Citación guardada correctamente';
    header("Location: /piarApp/includes/citacion_padres_form.php?id=$citacionId");
    exit;
    
} catch (PDOException $e) {
    $_SESSION['error'] = 'Error al guardar la citación: ' . $e->getMessage();
    header("Location: /piarApp/includes/citacion_padres_form.php?id=$citacionId");
    exit;
}
?>