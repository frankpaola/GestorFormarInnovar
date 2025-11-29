<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

// Verificar que solo superusuarios pueden acceder
verificarRol(['superusuario']);

// Solo permitir método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Método no permitido');
}

$bitacora_id = $_POST['bitacora_id'] ?? '';
$redirect_url = $_POST['redirect_url'] ?? 'consulta_bitacoras.php';

// Validaciones básicas
if (empty($bitacora_id) || !is_numeric($bitacora_id)) {
    $_SESSION['mensaje_error'] = "ID de bitácora inválido";
    header("Location: " . $redirect_url);
    exit;
}

try {
    // Eliminar directamente
    $stmt = $pdo->prepare("DELETE FROM gf_bitacoras WHERE id = ?");
    $stmt->execute([$bitacora_id]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['mensaje_exito'] = "Bitácora eliminada exitosamente";
    } else {
        $_SESSION['mensaje_error'] = "No se pudo encontrar la bitácora para eliminar";
    }
} catch (Exception $e) {
    $_SESSION['mensaje_error'] = "Error al eliminar bitácora: " . $e->getMessage();
}

// Redirigir manteniendo los filtros
header("Location: " . $redirect_url);
exit;
?>