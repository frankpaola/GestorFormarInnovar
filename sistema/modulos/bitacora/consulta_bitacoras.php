<?php
//consulta_bitacoras.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';
verificarRol(['superusuario','coordinador','orientador','docente','rectoria','gerencia','director_grado']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$rol_para_eliminar = isset($_SESSION['usuario_rol']) ? $_SESSION['usuario_rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Obtener ciudades para el filtro - FILTRADO POR SEDE
function obtenerCiudades($sede_usuario) {
    global $pdo;
    try {
        if ($sede_usuario === 'Todas') {
            $stmt = $pdo->query("SELECT DISTINCT ciudad FROM gf_cursos ORDER BY ciudad");
        } else {
            $stmt = $pdo->prepare("SELECT DISTINCT ciudad FROM gf_cursos WHERE ciudad = ? ORDER BY ciudad");
            $stmt->execute([$sede_usuario]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error BD: " . $e->getMessage());
        return [];
    }
}

// Obtener estudiantes de una bitácora
function obtenerEstudiantesBitacora($bitacora_id) {
    global $pdo;
    try {
        // Obtener estudiantes de la tabla de bitácoras múltiples
        $stmt = $pdo->prepare("
            SELECT DISTINCT e.nombre_completo 
            FROM gf_bitacoras_estudiantes be
            JOIN gf_estudiantes e ON be.estudiante_id = e.id
            WHERE be.bitacora_id = ?
            ORDER BY e.nombre_completo
        ");
        $stmt->execute([$bitacora_id]);
        $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Si no hay estudiantes en bitácoras múltiples, buscar en inscripción original
        if (empty($estudiantes)) {
            $stmt = $pdo->prepare("
                SELECT e.nombre_completo 
                FROM gf_bitacoras b
                JOIN gf_inscripciones i ON b.inscripcion_id = i.id
                JOIN gf_estudiantes e ON i.estudiante_id = e.id
                WHERE b.id = ?
            ");
            $stmt->execute([$bitacora_id]);
            $estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return $estudiantes;
    } catch (Exception $e) {
        error_log("Error obteniendo estudiantes de bitácora: " . $e->getMessage());
        return [];
    }
}

// Obtener bitácoras según filtros - CON FILTRO DE SEDE (ACTUALIZADO)
function obtenerBitacoras($filtros = [], $sede_usuario) {
    global $pdo;
    
    $whereConditions = [];
    $params = [];
    
    $sql = "
        SELECT DISTINCT
            b.id,
            b.semana,
            b.año,
            b.observaciones,
            b.fecha_revision,
            b.creado_en,
            b.es_otra_asignatura,
            b.otra_asignatura,
            b.imagen_nombre,
            b.imagen_tipo,
            b.es_multiple,
            c.nombre as curso_nombre,
            c.ciudad,
            c.grado
        FROM gf_bitacoras b
        JOIN gf_inscripciones i ON b.inscripcion_id = i.id
        JOIN gf_cursos c ON i.curso_id = c.id
    ";
    
    // Si hay filtro por estudiante, necesitamos unir la tabla de bitácoras_estudiantes
    if (!empty($filtros['estudiante_id'])) {
        $sql .= " JOIN gf_bitacoras_estudiantes be ON b.id = be.bitacora_id ";
    }
    
    // Aplicar filtro de sede automáticamente
    if ($sede_usuario !== 'Todas') {
        $whereConditions[] = "c.ciudad = ?";
        $params[] = $sede_usuario;
    }
    
    // Añadir filtros adicionales si existen
    if (!empty($filtros['ciudad'])) {
        $whereConditions[] = "c.ciudad = ?";
        $params[] = $filtros['ciudad'];
    }
    
    if (!empty($filtros['grado'])) {
        $whereConditions[] = "c.grado = ?";
        $params[] = $filtros['grado'];
    }
    
    if (!empty($filtros['curso_id'])) {
        $whereConditions[] = "c.id = ?";
        $params[] = $filtros['curso_id'];
    }
    
    if (!empty($filtros['estudiante_id'])) {
        $whereConditions[] = "be.estudiante_id = ?";
        $params[] = $filtros['estudiante_id'];
    }
    
    if (!empty($filtros['semana'])) {
        // Manejar semanas normales y especiales
        if (in_array($filtros['semana'], ['sp1', 'sp2', 'sp3', 'sp4'])) {
            $whereConditions[] = "b.semana = ?";
            $params[] = $filtros['semana'];
        } else {
            $whereConditions[] = "b.semana = ?";
            $params[] = intval($filtros['semana']);
        }
    }
    
    // Siempre filtrar por 2025
    $whereConditions[] = "b.año = ?";
    $params[] = '2025';
    
    // Añadir WHERE si hay condiciones
    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    // Ordenar
    $sql .= " ORDER BY 
        CASE 
            WHEN b.semana = 'sp1' THEN 8.5
            WHEN b.semana = 'sp2' THEN 16.5
            WHEN b.semana = 'sp3' THEN 24.5
            WHEN b.semana = 'sp4' THEN 32.5
            ELSE b.semana + 0
        END DESC, 
        b.creado_en DESC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo bitácoras: " . $e->getMessage());
        return [];
    }
}

// Procesar filtros
$filtros = [
    'ciudad' => $_GET['ciudad'] ?? '',
    'grado' => $_GET['grado'] ?? '',
    'curso_id' => $_GET['curso_id'] ?? '',
    'estudiante_id' => $_GET['estudiante_id'] ?? '',
    'semana' => $_GET['semana'] ?? '',
    'año' => $_GET['año'] ?? '2025'
];

$bitacoras = obtenerBitacoras($filtros, $sede_usuario);
$ciudades = obtenerCiudades($sede_usuario);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Bitácoras - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-container {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }
        .filter-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #4361ee;
        }
        .bitacora-card {
            border-left: 4px solid #4361ee;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        .bitacora-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .observaciones {
            background: #f8f9fa;
            border-radius: 5px;
            padding: 1rem;
            margin-top: 0.5rem;
        }
        .badge-semana {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
        }
        .badge-sp {
            background: linear-gradient(135deg, #f72585, #b5179e);
        }
        .btn-primary {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #3a0ca3, #4361ee);
            transform: translateY(-1px);
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #dee2e6;
        }
        .sede-info {
            background: #e3f2fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #2196f3;
        }
        .admin-actions {
            border-top: 1px dashed #dc3545;
            padding-top: 1rem;
            margin-top: 1rem;
        }
        .estudiantes-list {
            background: #e8f5e8;
            border-radius: 5px;
            padding: 0.5rem 1rem;
            margin-bottom: 0.5rem;
        }
        .estudiantes-list ul {
            margin-bottom: 0;
            padding-left: 1.5rem;
        }
        .imagen-container {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #eee;
        }
        .imagen-preview {
            max-width: 100%;
            height: auto;
            max-height: 200px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
            cursor: pointer;
            transition: all 0.3s ease;
            object-fit: contain;
            background-color: #f8f9fa;
        }
        .imagen-preview:hover {
            transform: scale(1.02);
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }
        .otro-asignatura {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 0.5rem;
            margin-top: 0.5rem;
            font-size: 0.9em;
        }
        
        /* Estilos para el modal de imagen */
        .image-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            align-items: center;
            justify-content: center;
        }
        .image-modal.active {
            display: flex;
        }
        .image-modal-content {
            max-width: 90%;
            max-height: 90%;
            margin: auto;
            display: block;
        }
        .image-modal-container {
            position: relative;
            padding: 20px;
        }
        .image-modal-close {
            position: absolute;
            top: 10px;
            right: 10px;
            color: white;
            font-size: 30px;
            font-weight: bold;
            cursor: pointer;
            background: rgba(0, 0, 0, 0.5);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        }
        .image-modal-close:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        .image-modal-caption {
            text-align: center;
            color: white;
            padding: 10px;
            font-size: 0.9em;
        }
        .image-modal-controls {
            position: absolute;
            bottom: 20px;
            left: 0;
            width: 100%;
            display: flex;
            justify-content: center;
            gap: 10px;
            z-index: 10000;
        }
        .image-modal-controls .btn {
            background: rgba(0, 0, 0, 0.7);
            border: none;
            color: white;
        }
        .image-modal-controls .btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        .image-loader {
            display: none;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: white;
            font-size: 1.5rem;
        }
        .image-loader.active {
            display: block;
        }
        
        /* Estilos para la galería de imágenes */
        .imagen-thumbnail-container {
            display: inline-block;
            margin: 5px;
            position: relative;
        }
        .imagen-indicator {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(0, 0, 0, 0.6);
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <?php 
    if ($rol == 'superusuario') {
        include TEMPLATES_DIR . 'navbars/navbar_admin.php';
    } else if (in_array($rol, ['gerencia', 'rectoria'])) {
        include TEMPLATES_DIR . 'templates/navbar_administrativo.php';
    } else if ($rol == 'profesor') {
        include TEMPLATES_DIR . 'templates/navbar_profesor.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-primary mb-1">Consulta de Bitácoras</h2>
                <?php if ($sede_usuario !== 'Todas'): ?>
                    <span class="badge bg-info">
                        Sede: <?php echo $sede_usuario; ?>
                    </span>
                <?php endif; ?>
            </div>
            <a href="dashboard_bitacoras.php" class="btn btn-outline-secondary">
                Volver al Dashboard
            </a>
        </div>

        <div class="form-container">
            <form method="GET" id="filtroForm">
                <div class="filter-section">
                    <h5 class="mb-3 text-primary">Filtros de Búsqueda</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Sede/Ciudad</label>
                            <select class="form-select" id="ciudad" name="ciudad" <?php echo ($sede_usuario !== 'Todas') ? 'disabled' : ''; ?>>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                    <option value="">Todas las sedes</option>
                                    <?php foreach ($ciudades as $ciudad): ?>
                                        <option value="<?php echo $ciudad['ciudad']; ?>" <?php echo ($filtros['ciudad'] == $ciudad['ciudad']) ? 'selected' : ''; ?>>
                                            <?php echo $ciudad['ciudad']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="<?php echo $sede_usuario; ?>"><?php echo $sede_usuario; ?></option>
                                <?php endif; ?>
                            </select>
                            <?php if ($sede_usuario !== 'Todas'): ?>
                                <div class="form-text">Sede asignada automáticamente</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Grado</label>
                            <select class="form-select" id="grado" name="grado" <?php echo empty($filtros['ciudad']) ? 'disabled' : ''; ?>>
                                <option value="">Todos los grados</option>
                                <?php if (!empty($filtros['ciudad'])): ?>
                                    <?php 
                                    $grados_stmt = $pdo->prepare("SELECT DISTINCT grado FROM gf_cursos WHERE ciudad = ? ORDER BY grado");
                                    $grados_stmt->execute([$filtros['ciudad']]);
                                    $grados = $grados_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($grados as $grado): ?>
                                        <option value="<?php echo $grado['grado']; ?>" <?php echo ($filtros['grado'] == $grado['grado']) ? 'selected' : ''; ?>>
                                            <?php echo $grado['grado']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Semana</label>
                            <select class="form-select" name="semana">
                                <option value="">Todas las semanas</option>
                                <?php 
                                // Generar semanas con periodos especiales
                                for ($i = 1; $i <= 40; $i++):
                                    if ($i == 8) {
                                        echo '<option value="sp1"' . ($filtros['semana'] == 'sp1' ? ' selected' : '') . '>SP Primer Periodo</option>';
                                    } elseif ($i == 16) {
                                        echo '<option value="sp2"' . ($filtros['semana'] == 'sp2' ? ' selected' : '') . '>SP Segundo Periodo</option>';
                                    } elseif ($i == 24) {
                                        echo '<option value="sp3"' . ($filtros['semana'] == 'sp3' ? ' selected' : '') . '>SP Tercer Periodo</option>';
                                    } elseif ($i == 32) {
                                        echo '<option value="sp4"' . ($filtros['semana'] == 'sp4' ? ' selected' : '') . '>SP Cuarto Periodo</option>';
                                    }
                                ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($filtros['semana'] == $i) ? 'selected' : ''; ?>>
                                        Semana <?php echo $i; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Año</label>
                            <select class="form-select" name="año">
                                <option value="2025" <?php echo ($filtros['año'] == '2025') ? 'selected' : ''; ?>>2025</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Curso</label>
                            <select class="form-select" id="curso" name="curso_id" <?php echo (empty($filtros['ciudad']) || empty($filtros['grado'])) ? 'disabled' : ''; ?>>
                                <option value="">Todos los cursos</option>
                                <?php if (!empty($filtros['ciudad']) && !empty($filtros['grado'])): ?>
                                    <?php 
                                    $cursos_stmt = $pdo->prepare("SELECT id, nombre FROM gf_cursos WHERE ciudad = ? AND grado = ? ORDER BY nombre");
                                    $cursos_stmt->execute([$filtros['ciudad'], $filtros['grado']]);
                                    $cursos = $cursos_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($cursos as $curso): ?>
                                        <option value="<?php echo $curso['id']; ?>" <?php echo ($filtros['curso_id'] == $curso['id']) ? 'selected' : ''; ?>>
                                            <?php echo $curso['nombre']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Estudiante</label>
                            <select class="form-select" id="estudiante" name="estudiante_id" <?php echo (empty($filtros['ciudad']) || empty($filtros['grado'])) ? 'disabled' : ''; ?>>
                                <option value="">Todos los estudiantes</option>
                                <?php if (!empty($filtros['ciudad']) && !empty($filtros['grado'])): ?>
                                    <?php 
                                    // Buscar estudiantes que tienen bitácoras en este grado y ciudad
                                    $estudiantes_stmt = $pdo->prepare("
                                        SELECT DISTINCT e.id, e.nombre_completo 
                                        FROM gf_estudiantes e
                                        JOIN gf_bitacoras_estudiantes be ON e.id = be.estudiante_id
                                        JOIN gf_bitacoras b ON be.bitacora_id = b.id
                                        JOIN gf_inscripciones i ON b.inscripcion_id = i.id
                                        JOIN gf_cursos c ON i.curso_id = c.id
                                        WHERE c.ciudad = ? AND c.grado = ?
                                        ORDER BY e.nombre_completo
                                    ");
                                    $estudiantes_stmt->execute([$filtros['ciudad'], $filtros['grado']]);
                                    $estudiantes = $estudiantes_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($estudiantes as $est): ?>
                                        <option value="<?php echo $est['id']; ?>" <?php echo ($filtros['estudiante_id'] == $est['id']) ? 'selected' : ''; ?>>
                                            <?php echo $est['nombre_completo']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">
                            Buscar Bitácoras
                        </button>
                        <a href="consulta_bitacoras.php" class="btn btn-outline-secondary ms-2">
                            Limpiar Filtros
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="form-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-primary mb-0">
                    Resultados de la Búsqueda
                    <span class="badge bg-primary ms-2"><?php echo count($bitacoras); ?> registros</span>
                </h5>
            </div>

            <?php if (empty($bitacoras)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h4>No se encontraron bitácoras</h4>
                    <p class="text-muted">No hay registros que coincidan con los filtros seleccionados.</p>
                </div>
            <?php else: ?>
                <?php foreach ($bitacoras as $bitacora): 
                    $estudiantes = obtenerEstudiantesBitacora($bitacora['id']);
                ?>
                    <div class="card bitacora-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="card-title mb-1">
                                        <?php echo count($estudiantes); ?> Estudiante(s)
                                        <?php if ($bitacora['es_multiple']): ?>
                                            <span class="badge bg-info ms-2">Múltiple</span>
                                        <?php endif; ?>
                                    </h6>
                                    <p class="text-muted mb-1 small">
                                        <?php 
                                        if ($bitacora['es_otra_asignatura']) {
                                            echo '<span class="fw-bold">Otro:</span> ' . htmlspecialchars($bitacora['otra_asignatura']);
                                        } else {
                                            echo htmlspecialchars($bitacora['curso_nombre']);
                                        }
                                        ?> | 
                                        <?php echo htmlspecialchars($bitacora['grado']); ?> | 
                                        <?php echo htmlspecialchars($bitacora['ciudad']); ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <?php if (in_array($bitacora['semana'], ['sp1', 'sp2', 'sp3', 'sp4'])): ?>
                                        <?php 
                                        $nombres_semanas = [
                                            'sp1' => 'SP Primer Periodo',
                                            'sp2' => 'SP Segundo Periodo', 
                                            'sp3' => 'SP Tercer Periodo',
                                            'sp4' => 'SP Cuarto Periodo'
                                        ];
                                        ?>
                                        <span class="badge badge-sp"><?php echo $nombres_semanas[$bitacora['semana']]; ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-semana">Semana <?php echo $bitacora['semana']; ?></span>
                                    <?php endif; ?>
                                    <span class="badge bg-secondary"><?php echo $bitacora['año']; ?></span>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo date('d/m/Y', strtotime($bitacora['fecha_revision'])); ?>
                                    </small>
                                </div>
                            </div>
                            
                            <!-- Lista de estudiantes -->
                            <?php if (!empty($estudiantes)): ?>
                            <div class="estudiantes-list">
                                <strong class="text-primary">Estudiantes:</strong>
                                <ul>
                                    <?php foreach ($estudiantes as $estudiante): ?>
                                        <li><?php echo htmlspecialchars($estudiante['nombre_completo']); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Nota para asignatura "Otro" -->
                            <?php if ($bitacora['es_otra_asignatura']): ?>
                                <div class="otro-asignatura">
                                    <strong>Asignatura especial:</strong> Esta bitácora fue registrada para la asignatura "<?php echo htmlspecialchars($bitacora['otra_asignatura']); ?>"
                                </div>
                            <?php endif; ?>
                            
                            <!-- Observaciones -->
                            <div class="observaciones">
                                <strong class="text-primary">Observaciones:</strong>
                                <p class="mb-0 mt-1"><?php echo nl2br(htmlspecialchars($bitacora['observaciones'])); ?></p>
                            </div>
                            
                            <!-- Imagen si existe -->
                            <?php if (!empty($bitacora['imagen_nombre'])): ?>
                                <div class="imagen-container">
                                    <strong class="text-primary">Imagen adjunta:</strong>
                                    <div class="mt-2">
                                        <div class="imagen-thumbnail-container">
                                            <img src="<?php echo '../../uploads/bitacoras/' . htmlspecialchars($bitacora['imagen_nombre']); ?>" 
                                                 class="imagen-preview"
                                                 alt="Imagen de bitácora"
                                                 onclick="openImageModal('<?php echo htmlspecialchars($bitacora['imagen_nombre']); ?>', 'Bitácora de la semana <?php echo $bitacora['semana']; ?>')"
                                                 loading="lazy">
                                        </div>
                                        <div class="form-text mt-1">
                                            Click en la imagen para ver en tamaño completo
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- BOTÓN DE ELIMINAR SOLO PARA SUPERUSUARIO -->
                            <?php if ($rol_para_eliminar === 'superusuario'): ?>
                            <div class="admin-actions">
                                <form method="POST" action="eliminar_bitacora.php" class="d-inline" onsubmit="return confirmarEliminacion(this, event)">
                                    <input type="hidden" name="bitacora_id" value="<?php echo $bitacora['id']; ?>">
                                    <input type="hidden" name="redirect_url" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        Eliminar Bitácora
                                    </button>
                                </form>
                                <small class="text-muted ms-2">
                                    Solo visible para administradores
                                </small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de imagen personalizado -->
    <div id="imageModal" class="image-modal">
        <div class="image-modal-container">
            <span class="image-modal-close" onclick="closeImageModal()">&times;</span>
            <div class="image-loader" id="imageLoader">
                <i class="fas fa-spinner fa-spin"></i> Cargando imagen...
            </div>
            <img id="modalImage" class="image-modal-content" alt="Imagen ampliada">
            <div class="image-modal-caption" id="modalCaption"></div>
            <div class="image-modal-controls">
                <button class="btn btn-sm" onclick="downloadImage()">
                    Descargar
                </button>
                <button class="btn btn-sm" onclick="closeImageModal()">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de Confirmación para Eliminar - SOLO si es superusuario -->
    <?php if ($rol_para_eliminar === 'superusuario'): ?>
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="confirmDeleteModalLabel">
                        Confirmar Eliminación
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <strong>¡ADVERTENCIA CRÍTICA!</strong>
                    </div>
                    
                    <p>¿Está seguro que desea <strong class="text-danger">ELIMINAR PERMANENTEMENTE</strong> esta bitácora?</p>
                    
                    <div class="alert alert-warning mt-3">
                        <strong>Esta acción NO se puede deshacer.</strong> Todos los datos serán eliminados permanentemente de la base de datos.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        Cancelar
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                        Sí, Eliminar Permanentemente
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables para eliminación - SOLO si es superusuario
        <?php if ($rol_para_eliminar === 'superusuario'): ?>
        let deleteForm = null;

        function confirmarEliminacion(form, event) {
            event.preventDefault();
            deleteForm = form;
            const confirmDeleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
            confirmDeleteModal.show();
            return false;
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (deleteForm) {
                const confirmDeleteModal = bootstrap.Modal.getInstance(document.getElementById('confirmDeleteModal'));
                confirmDeleteModal.hide();
                const deleteBtn = deleteForm.querySelector('button[type="submit"]');
                const originalHtml = deleteBtn.innerHTML;
                deleteBtn.innerHTML = 'Eliminando...';
                deleteBtn.disabled = true;
                setTimeout(() => {
                    deleteForm.submit();
                }, 500);
            }
        });
        <?php endif; ?>

        // Funciones para el modal de imagen personalizado
        let currentImageUrl = '';
        let currentImageName = '';

        function openImageModal(imageName, caption = '') {
            currentImageName = imageName;
            currentImageUrl = '../../uploads/bitacoras/' + imageName;
            
            const modal = document.getElementById('imageModal');
            const modalImage = document.getElementById('modalImage');
            const modalCaption = document.getElementById('modalCaption');
            const imageLoader = document.getElementById('imageLoader');
            
            // Mostrar loader
            modal.classList.add('active');
            imageLoader.classList.add('active');
            modalImage.style.display = 'none';
            
            // Cargar imagen
            modalImage.onload = function() {
                imageLoader.classList.remove('active');
                modalImage.style.display = 'block';
                
                // Ajustar tamaño de la imagen
                adjustImageSize(modalImage);
            };
            
            modalImage.onerror = function() {
                imageLoader.classList.remove('active');
                modalImage.style.display = 'none';
                modalCaption.textContent = 'Error al cargar la imagen';
            };
            
            modalImage.src = currentImageUrl;
            modalCaption.textContent = caption || 'Imagen de bitácora';
            
            // Bloquear scroll del body
            document.body.style.overflow = 'hidden';
        }

        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            const modalImage = document.getElementById('modalImage');
            
            modal.classList.remove('active');
            modalImage.src = '';
            
            // Restaurar scroll del body
            document.body.style.overflow = 'auto';
        }

        function downloadImage() {
            if (currentImageUrl) {
                const link = document.createElement('a');
                link.href = currentImageUrl;
                link.download = currentImageName || 'bitacora_imagen';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
        }

        function adjustImageSize(imgElement) {
            const modal = document.getElementById('imageModal');
            const modalContent = imgElement.parentElement;
            
            const maxWidth = window.innerWidth * 0.9;
            const maxHeight = window.innerHeight * 0.9;
            
            let width = imgElement.naturalWidth;
            let height = imgElement.naturalHeight;
            
            if (width > maxWidth) {
                height = height * (maxWidth / width);
                width = maxWidth;
            }
            
            if (height > maxHeight) {
                width = width * (maxHeight / height);
                height = maxHeight;
            }
            
            imgElement.style.width = width + 'px';
            imgElement.style.height = height + 'px';
        }

        // Cerrar modal con tecla ESC
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeImageModal();
            }
        });

        // Cerrar modal al hacer click fuera de la imagen
        document.getElementById('imageModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeImageModal();
            }
        });

        // Pre-cargar imágenes al pasar el mouse sobre las miniaturas (opcional)
        document.addEventListener('DOMContentLoaded', function() {
            const previews = document.querySelectorAll('.imagen-preview');
            previews.forEach(preview => {
                preview.addEventListener('mouseenter', function() {
                    // Crear una imagen oculta para precargar
                    const img = new Image();
                    img.src = this.src;
                });
            });
        });

        document.getElementById('ciudad').addEventListener('change', function() {
            const ciudad = this.value;
            const gradoSelect = document.getElementById('grado');
            const cursoSelect = document.getElementById('curso');
            const estudianteSelect = document.getElementById('estudiante');
            
            if (ciudad) {
                fetch(`ajax_bitacoras.php?action=grados&ciudad=${encodeURIComponent(ciudad)}`)
                    .then(response => response.json())
                    .then(data => {
                        gradoSelect.innerHTML = '<option value="">Todos los grados</option>';
                        if (data && data.length > 0) {
                            data.forEach(grado => {
                                gradoSelect.innerHTML += `<option value="${grado.grado}">${grado.grado}</option>`;
                            });
                        }
                        gradoSelect.disabled = false;
                        
                        cursoSelect.disabled = true;
                        estudianteSelect.disabled = true;
                        cursoSelect.innerHTML = '<option value="">Todos los cursos</option>';
                        estudianteSelect.innerHTML = '<option value="">Todos los estudiantes</option>';
                    });
            } else {
                resetFiltros();
            }
        });

        document.getElementById('grado').addEventListener('change', function() {
            const ciudad = document.getElementById('ciudad').value;
            const grado = this.value;
            const cursoSelect = document.getElementById('curso');
            const estudianteSelect = document.getElementById('estudiante');
            
            if (ciudad && grado) {
                // Habilitar filtro de estudiantes al seleccionar grado
                estudianteSelect.disabled = false;
                
                fetch(`ajax_bitacoras.php?action=cursos&ciudad=${encodeURIComponent(ciudad)}&grado=${encodeURIComponent(grado)}`)
                    .then(response => response.json())
                    .then(data => {
                        cursoSelect.innerHTML = '<option value="">Todos los cursos</option>';
                        if (data && data.length > 0) {
                            data.forEach(curso => {
                                cursoSelect.innerHTML += `<option value="${curso.id}">${curso.nombre}</option>`;
                            });
                        }
                        cursoSelect.disabled = false;
                        
                        // Cargar estudiantes del grado y ciudad
                        cargarEstudiantesFiltro(ciudad, grado);
                    });
            }
        });

        // Función para cargar estudiantes en el filtro
        function cargarEstudiantesFiltro(ciudad, grado) {
            const estudianteSelect = document.getElementById('estudiante');
            
            fetch(`ajax_bitacoras.php?action=estudiantes_filtro&ciudad=${encodeURIComponent(ciudad)}&grado=${encodeURIComponent(grado)}`)
                .then(response => response.json())
                .then(data => {
                    estudianteSelect.innerHTML = '<option value="">Todos los estudiantes</option>';
                    if (data && data.length > 0) {
                        data.forEach(estudiante => {
                            const selected = ('<?php echo $filtros['estudiante_id'] ?? ''; ?>' == estudiante.id) ? 'selected' : '';
                            estudianteSelect.innerHTML += `<option value="${estudiante.id}" ${selected}>${estudiante.nombre_completo}</option>`;
                        });
                    }
                    estudianteSelect.disabled = false;
                })
                .catch(error => {
                    console.error('Error cargando estudiantes:', error);
                    estudianteSelect.innerHTML = '<option value="">Error al cargar estudiantes</option>';
                });
        }

        // Modificar la función en ajax_bitacoras.php para agregar este nuevo action
        document.getElementById('curso').addEventListener('change', function() {
            const cursoId = this.value;
            // Ya no deshabilitamos el filtro de estudiante al cambiar curso
        });

        function resetFiltros() {
            document.getElementById('grado').disabled = true;
            document.getElementById('curso').disabled = true;
            document.getElementById('estudiante').disabled = true;
            document.getElementById('grado').innerHTML = '<option value="">Todos los grados</option>';
            document.getElementById('curso').innerHTML = '<option value="">Todos los cursos</option>';
            document.getElementById('estudiante').innerHTML = '<option value="">Todos los estudiantes</option>';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const ciudadSelect = document.getElementById('ciudad');
            const sedeUsuario = '<?php echo $sede_usuario; ?>';
            
            // Si hay una sede asignada y no es "Todas", cargar grados automáticamente
            if (sedeUsuario !== 'Todas' && ciudadSelect.value) {
                console.log("Cargando grados automáticamente para sede:", sedeUsuario);
                
                const ciudad = ciudadSelect.value;
                const gradoSelect = document.getElementById('grado');
                const cursoSelect = document.getElementById('curso');
                const estudianteSelect = document.getElementById('estudiante');
                
                fetch(`ajax_bitacoras.php?action=grados&ciudad=${encodeURIComponent(ciudad)}`)
                    .then(response => response.json())
                    .then(data => {
                        console.log("Grados recibidos automáticamente:", data);
                        gradoSelect.innerHTML = '<option value="">Todos los grados</option>';
                        if (data && data.length > 0) {
                            data.forEach(grado => {
                                const selected = ('<?php echo $filtros['grado'] ?? ''; ?>' == grado.grado) ? 'selected' : '';
                                gradoSelect.innerHTML += `<option value="${grado.grado}" ${selected}>${grado.grado}</option>`;
                            });
                        }
                        gradoSelect.disabled = false;
                        
                        // Si ya hay un grado seleccionado en los filtros, cargar cursos y estudiantes
                        <?php if (!empty($filtros['grado'])): ?>
                            setTimeout(() => {
                                // Cargar cursos
                                fetch(`ajax_bitacoras.php?action=cursos&ciudad=${encodeURIComponent(ciudad)}&grado=${encodeURIComponent('<?php echo $filtros['grado']; ?>')}`)
                                    .then(response => response.json())
                                    .then(data => {
                                        cursoSelect.innerHTML = '<option value="">Todos los cursos</option>';
                                        if (data && data.length > 0) {
                                            data.forEach(curso => {
                                                const selected = ('<?php echo $filtros['curso_id'] ?? ''; ?>' == curso.id) ? 'selected' : '';
                                                cursoSelect.innerHTML += `<option value="${curso.id}" ${selected}>${curso.nombre}</option>`;
                                            });
                                        }
                                        cursoSelect.disabled = false;
                                    });
                                
                                // Cargar estudiantes
                                cargarEstudiantesFiltro(ciudad, '<?php echo $filtros['grado']; ?>');
                            }, 100);
                        <?php else: ?>
                            cursoSelect.disabled = true;
                            estudianteSelect.disabled = true;
                            cursoSelect.innerHTML = '<option value="">Todos los cursos</option>';
                            estudianteSelect.innerHTML = '<option value="">Todos los estudiantes</option>';
                        <?php endif; ?>
                    })
                    .catch(error => {
                        console.error('Error cargando grados automáticamente:', error);
                        gradoSelect.innerHTML = '<option value="">Error al cargar grados</option>';
                        gradoSelect.disabled = false;
                    });
            }
        });
    </script>
</body>
</html>