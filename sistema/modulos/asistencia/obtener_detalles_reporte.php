<?php
// obtener_detalles_reporte.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria']);

$id = $_GET['id'] ?? 0;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'ID no válido']);
    exit;
}

try {
    $sql = "SELECT n.*, 
            tn.nombre as tipo_novedad_nombre,
            e.nombre_completo as estudiante_nombre,
            e.username as estudiante_username
            FROM as_novedades n
            LEFT JOIN as_tipos_novedad tn ON n.tipo_novedad_id = tn.id
            LEFT JOIN gf_estudiantes e ON n.estudiante_id = e.id
            WHERE n.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $reporte = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($reporte) {
        echo json_encode(['success' => true, 'reporte' => $reporte]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Reporte no encontrado']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}