<?php
// eliminar_bitacora.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

// Solo superusuario puede eliminar
verificarRol(['superusuario']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Método no permitido');
}

$bitacora_id = $_POST['bitacora_id'] ?? '';
$redirect_url = $_POST['redirect_url'] ?? 'consulta_bitacoras.php';

if (empty($bitacora_id) || !is_numeric($bitacora_id)) {
    $_SESSION['mensaje_error'] = "ID de bitácora inválido";
    header("Location: " . $redirect_url);
    exit;
}

try {
    // 1. Obtener información de la imagen para eliminarla del servidor
    $stmt = $pdo->prepare("SELECT imagen_nombre FROM gf_bitacoras WHERE id = ?");
    $stmt->execute([$bitacora_id]);
    $bitacora = $stmt->fetch();
    
    // 2. Eliminar registros de estudiantes asociados en bitácoras múltiples
    $stmt = $pdo->prepare("DELETE FROM gf_bitacoras_estudiantes WHERE bitacora_id = ?");
    $stmt->execute([$bitacora_id]);
    
    // 3. Eliminar la bitácora principal
    $stmt = $pdo->prepare("DELETE FROM gf_bitacoras WHERE id = ?");
    $stmt->execute([$bitacora_id]);
    
    // 4. Eliminar la imagen del servidor si existe
    if ($bitacora && !empty($bitacora['imagen_nombre'])) {
        $directorio_imagenes = '../../uploads/bitacoras/';
        $ruta_imagen = $directorio_imagenes . $bitacora['imagen_nombre'];
        
        if (file_exists($ruta_imagen)) {
            unlink($ruta_imagen);
        }
    }
    
    $_SESSION['mensaje_exito'] = "Bitácora eliminada exitosamente";
    
} catch (Exception $e) {
    $_SESSION['mensaje_error'] = "Error al eliminar bitácora: " . $e->getMessage();
}

// Redirigir manteniendo los filtros
header("Location: " . $redirect_url);
exit;
?>