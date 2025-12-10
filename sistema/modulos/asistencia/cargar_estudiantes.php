<?php
// cargar_estudiantes.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'db.php';

header('Content-Type: application/json');

$id_estudiante = $_GET['id'] ?? '';
$sede = $_GET['sede'] ?? ''; // Agregar parámetro de sede

if (empty($id_estudiante)) {
    echo json_encode(['success' => false, 'error' => 'ID de estudiante requerido']);
    exit;
}

try {
    // Buscar por username (que es el ID del estudiante)
    $sql = "SELECT e.id, e.nombre_completo, e.username, e.ciudad,
                   c.grado, c.ciudad as ciudad_curso
            FROM gf_estudiantes e
            LEFT JOIN gf_inscripciones i ON e.id = i.estudiante_id
            LEFT JOIN gf_cursos c ON i.curso_id = c.id
            WHERE e.username = ? 
            LIMIT 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_estudiante]);
    $estudiante = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($estudiante) {
        // Verificar si se proporcionó sede y si coincide
        if (!empty($sede)) {
            $ciudad_valida = $estudiante['ciudad'] === $sede || 
                            (isset($estudiante['ciudad_curso']) && $estudiante['ciudad_curso'] === $sede);
            
            if (!$ciudad_valida) {
                echo json_encode([
                    'success' => false,
                    'error' => 'El estudiante no pertenece a la sede seleccionada'
                ]);
                exit;
            }
        }
        
        echo json_encode([
            'success' => true,
            'data' => $estudiante
        ]);
    } else {
        // Intentar buscar por ID numérico también
        $sql_id = "SELECT e.id, e.nombre_completo, e.username, e.ciudad,
                          c.grado, c.ciudad as ciudad_curso
                   FROM gf_estudiantes e
                   LEFT JOIN gf_inscripciones i ON e.id = i.estudiante_id
                   LEFT JOIN gf_cursos c ON i.curso_id = c.id
                   WHERE e.id = ? 
                   LIMIT 1";
        
        $stmt_id = $pdo->prepare($sql_id);
        $stmt_id->execute([intval($id_estudiante)]);
        $estudiante_id = $stmt_id->fetch(PDO::FETCH_ASSOC);
        
        if ($estudiante_id) {
            // Verificar sede si se proporcionó
            if (!empty($sede)) {
                $ciudad_valida = $estudiante_id['ciudad'] === $sede || 
                                (isset($estudiante_id['ciudad_curso']) && $estudiante_id['ciudad_curso'] === $sede);
                
                if (!$ciudad_valida) {
                    echo json_encode([
                        'success' => false,
                        'error' => 'El estudiante no pertenece a la sede seleccionada'
                    ]);
                    exit;
                }
            }
            
            echo json_encode([
                'success' => true,
                'data' => $estudiante_id
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => 'Estudiante no encontrado. Verifique el ID ingresado.'
            ]);
        }
    }
    
} catch (Exception $e) {
    error_log('Error en buscar_estudiante.php: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error en la consulta. Por favor intente nuevamente.'
    ]);
}
?>