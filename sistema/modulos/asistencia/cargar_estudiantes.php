<?php
// cargar_estudiantes.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'db.php';

header('Content-Type: application/json');

$sede = $_GET['sede'] ?? '';
$grado = $_GET['grado'] ?? '';

if (empty($sede) || empty($grado)) {
    echo json_encode([]);
    exit;
}

try {
    $sql = "SELECT DISTINCT e.id, e.nombre_completo
            FROM gf_estudiantes e
            INNER JOIN gf_inscripciones i ON e.id = i.estudiante_id
            INNER JOIN gf_cursos c ON i.curso_id = c.id
            WHERE c.grado = ? AND c.ciudad = ? AND e.ciudad = ?
            ORDER BY e.nombre_completo";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$grado, $sede, $sede]);
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($estudiantes);
    
} catch (Exception $e) {
    echo json_encode([]);
}
?>