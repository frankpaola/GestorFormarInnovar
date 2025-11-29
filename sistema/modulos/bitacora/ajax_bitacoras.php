<?php
// ajax_bitacoras.php - SOLO conexión directa

// Crear conexión directamente
$host = 'localhost';
$db   = 'gestion_educativa';
$user = 'root';
$pass = '';

header('Content-Type: application/json');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
case 'grados':
    $ciudad = $_GET['ciudad'] ?? '';
    
    // Orden definido con todas las variantes posibles
    $ordenGrados = [
        'Prejardin' => 1, 'Prejardín' => 1,
        'Jardin' => 2, 'Jardín' => 2,
        'Transicion' => 3, 'Transición' => 3,
        'Primero' => 4, 'Segundo' => 5, 'Tercero' => 6, 
        'Cuarto' => 7, 'Quinto' => 8, 'Sexto' => 9,
        'Septimo' => 10, 'Séptimo' => 10,
        'Octavo' => 11, 'Noveno' => 12,
        'Decimo' => 13, 'Décimo' => 13,
        'Once' => 14
    ];
    
    // Obtener grados existentes para esta ciudad
    $stmt = $pdo->prepare("SELECT DISTINCT grado FROM gf_cursos WHERE ciudad = ?");
    $stmt->execute([$ciudad]);
    $gradosExistentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Normalizar y ordenar los grados
    $gradosNormalizados = [];
    foreach ($gradosExistentes as $grado) {
        $gradoNormalizado = $grado['grado'];
        
        // Mapear variantes a nombres consistentes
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
    
    // Ordenar según el orden definido
    $gradosOrdenados = [];
    foreach ($ordenGrados as $grado => $orden) {
        if (isset($gradosNormalizados[$grado])) {
            // Usar nombre bonito para mostrar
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
            
        default:
            echo json_encode([]);
    }
    
} catch (Exception $e) {
    // Enviar error como JSON
    echo json_encode(['error' => $e->getMessage()]);
}
?>