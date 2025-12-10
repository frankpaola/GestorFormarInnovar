<?php
// ajax_bitacoras.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'grados':
            $ciudad = $_GET['ciudad'] ?? '';
            
            $ordenGrados = [
                'Prejardin' => 1, 'Prejardín' => 1,
                'Jardin' => 2, 'Jardín' => 2,
                'Transicion' => 3, 'Transición' => 3,
                'Primero' => 4, 'Segundo' => 5, 'Tercero' => 6, 
                'Cuarto' => 7, 'Quinto' => 8, 'Sexto' => 9,
                'Septimo' => 10, 'Séptimo' => 10,
                'Octavo' => 11, 'Noveno' => 12,
                'Decimo' => 13, 'Décimo' => 13,
                'Undecimo' => 14
            ];
            
            $stmt = $pdo->prepare("SELECT DISTINCT grado FROM gf_cursos WHERE ciudad = ?");
            $stmt->execute([$ciudad]);
            $gradosExistentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $gradosNormalizados = [];
            foreach ($gradosExistentes as $grado) {
                $gradoNormalizado = $grado['grado'];
                
                if (in_array($gradoNormalizado, ['Prejardín', 'Prejardin'])) {
                    $gradoNormalizado = 'Prejardin';
                } elseif (in_array($gradoNormalizado, ['Jardín', 'Jardin'])) {
                    $gradoNormalizado = 'Jardin';
                } elseif (in_array($gradoNormalizado, ['Transición', 'Transicion'])) {
                    $gradoNormalizado = 'Transicion';
                } elseif (in_array($gradoNormalizado, ['Séptimo', 'Septimo'])) {
                    $gradoNormalizado = 'Septimo';
                } elseif (in_array($gradoNormalizado, ['Décimo', 'Decimo'])) {
                    $gradoNormalizado = 'Decimo';
                }
                
                $gradosNormalizados[$gradoNormalizado] = true;
            }
            
            $gradosOrdenados = [];
            foreach ($ordenGrados as $grado => $orden) {
                if (isset($gradosNormalizados[$grado])) {
                    $nombreDisplay = $grado;
                    if ($grado === 'Prejardin') $nombreDisplay = 'Prejardín';
                    if ($grado === 'Jardin') $nombreDisplay = 'Jardín';
                    if ($grado === 'Transicion') $nombreDisplay = 'Transición';
                    if ($grado === 'Septimo') $nombreDisplay = 'Séptimo';
                    if ($grado === 'Decimo') $nombreDisplay = 'Décimo';
                    
                    $gradosOrdenados[] = ['grado' => $nombreDisplay];
                }
            }
            
            echo json_encode($gradosOrdenados);
            break;
            
        case 'cursos':
            $ciudad = $_GET['ciudad'] ?? '';
            $grado = $_GET['grado'] ?? '';
            
            $stmt = $pdo->prepare("SELECT id, nombre FROM gf_cursos WHERE ciudad = ? AND grado = ? ORDER BY nombre");
            $stmt->execute([$ciudad, $grado]);
            $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($cursos);
            break;
            
        case 'estudiantes':
            $curso_id = $_GET['curso_id'] ?? '';
            
            $stmt = $pdo->prepare("
                SELECT e.id, e.nombre_completo 
                FROM gf_estudiantes e
                JOIN gf_inscripciones i ON e.id = i.estudiante_id
                WHERE i.curso_id = ?
                ORDER BY e.nombre_completo
            ");
            $stmt->execute([$curso_id]);
            $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($estudiantes);
            break;
            
        case 'todos_estudiantes':
            $ciudad = $_GET['ciudad'] ?? '';
            $grado = $_GET['grado'] ?? '';
            
            $stmt = $pdo->prepare("
                SELECT DISTINCT e.id, e.nombre_completo 
                FROM gf_estudiantes e
                JOIN gf_inscripciones i ON e.id = i.estudiante_id
                JOIN gf_cursos c ON i.curso_id = c.id
                WHERE c.ciudad = ? AND c.grado = ?
                ORDER BY e.nombre_completo
            ");
            $stmt->execute([$ciudad, $grado]);
            $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode($estudiantes);
            break;
            
        case 'estudiantes_filtro':
    $ciudad = $_GET['ciudad'] ?? '';
    $grado = $_GET['grado'] ?? '';
    
    $stmt = $pdo->prepare("
        SELECT DISTINCT e.id, e.nombre_completo 
        FROM gf_estudiantes e
        JOIN gf_bitacoras_estudiantes be ON e.id = be.estudiante_id
        JOIN gf_bitacoras b ON be.bitacora_id = b.id
        JOIN gf_inscripciones i ON b.inscripcion_id = i.id
        JOIN gf_cursos c ON i.curso_id = c.id
        WHERE c.ciudad = ? AND c.grado = ?
        ORDER BY e.nombre_completo
    ");
    $stmt->execute([$ciudad, $grado]);
    $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($estudiantes);
    break;
    
        default:
            echo json_encode([]);
    }
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>