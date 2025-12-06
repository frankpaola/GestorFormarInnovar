<?php
// reportes_asistencia.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria','orientador']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Determinar ciudad basada en sede
$ciudad = 'Fusagasugá';
if (strpos($sede_usuario, 'Girardot') !== false) {
    $ciudad = 'Girardot';
}

// Obtener filtros
$fecha = $_GET['fecha'] ?? date('Y-m-d');
$grado = $_GET['grado'] ?? '';
$estudiante_id = $_GET['estudiante_id'] ?? '';
$materia = $_GET['materia'] ?? '';
$agrupar_por = $_GET['agrupar_por'] ?? 'estudiante';
$tipo_asistencia = $_GET['tipo_asistencia'] ?? 'todos';

// Sistema de fechas simple
$usar_rango = isset($_GET['usar_rango']) && $_GET['usar_rango'] == 'si';
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01'); // Inicio del mes
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d'); // Hoy

// Primero, obtener estudiantes del grado si se filtra por grado
$estudiantes_grado = [];
if (!empty($grado)) {
    $sql_estudiantes_grado = "SELECT e.id 
                             FROM gf_estudiantes e
                             JOIN gf_inscripciones i ON e.id = i.estudiante_id
                             JOIN gf_cursos c ON i.curso_id = c.id
                             WHERE c.grado = ? AND c.ciudad = ? AND e.ciudad = ?";
    $stmt_grado = $pdo->prepare($sql_estudiantes_grado);
    $stmt_grado->execute([$grado, $ciudad, $ciudad]);
    $estudiantes_grado = $stmt_grado->fetchAll(PDO::FETCH_COLUMN);
}

// Construir WHERE
$where = ["a.ciudad = ?"];
$params = [$ciudad];

// Filtro por fecha
if ($usar_rango && !empty($fecha_inicio) && !empty($fecha_fin)) {
    $where[] = "a.fecha BETWEEN ? AND ?";
    $params[] = $fecha_inicio;
    $params[] = $fecha_fin;
} else {
    $where[] = "a.fecha = ?";
    $params[] = $fecha;
}

// Filtro por tipo de asistencia
if ($tipo_asistencia != 'todos') {
    $where[] = "a.asistio = ?";
    if ($tipo_asistencia == 'presentes') {
        $params[] = 'Sí';
    } elseif ($tipo_asistencia == 'ausentes') {
        $params[] = 'No';
    } elseif ($tipo_asistencia == 'justificados') {
        $params[] = 'Justificado';
    }
}

// Filtro por grado
if (!empty($grado) && !empty($estudiantes_grado)) {
    $placeholders = str_repeat('?,', count($estudiantes_grado) - 1) . '?';
    $where[] = "a.estudiante_id IN ($placeholders)";
    $params = array_merge($params, $estudiantes_grado);
}

// Filtro por estudiante
if (!empty($estudiante_id)) {
    $where[] = "a.estudiante_id = ?";
    $params[] = $estudiante_id;
}

// Filtro por materia
if (!empty($materia)) {
    $where[] = "a.materia = ?";
    $params[] = $materia;
}

$where_clause = implode(" AND ", $where);

// ============= CONSULTAS CORREGIDAS DEFINITIVAS =============

// 1. ESTADÍSTICAS GENERALES - VERSIÓN CORREGIDA
$sql_estadisticas = "SELECT 
                    COUNT(DISTINCT a.fecha) as total_dias_periodo,
                    COUNT(DISTINCT a.estudiante_id) as total_estudiantes_unicos,
                    
                    -- CONTEO CORRECTO: Asistencias únicas (estudiante-materia-fecha)
                    COUNT(DISTINCT CASE WHEN a.asistio = 'Sí' 
                                  THEN CONCAT(a.estudiante_id, '-', a.materia, '-', a.fecha) 
                                  END) as total_asistencias,
                    
                    -- Inasistencias únicas
                    COUNT(DISTINCT CASE WHEN a.asistio = 'No' 
                                  THEN CONCAT(a.estudiante_id, '-', a.materia, '-', a.fecha) 
                                  END) as total_inasistencias,
                    
                    -- Justificadas únicas
                    COUNT(DISTINCT CASE WHEN a.asistio = 'Justificado' 
                                  THEN CONCAT(a.estudiante_id, '-', a.materia, '-', a.fecha) 
                                  END) as total_justificadas,
                    
                    -- Total de registros (para referencia)
                    COUNT(*) as total_registros
                    FROM as_asistencia a
                    WHERE $where_clause";
                    
$stmt_est = $pdo->prepare($sql_estadisticas);
$stmt_est->execute($params);
$estadisticas = $stmt_est->fetch(PDO::FETCH_ASSOC);

// 2. OBTENER MATERIAS POR DÍA PARA CÁLCULOS
$fecha_consulta_inicio = $usar_rango ? $fecha_inicio : $fecha;
$fecha_consulta_fin = $usar_rango ? $fecha_fin : $fecha;

$sql_materias_dia = "SELECT 
                    fecha,
                    COUNT(DISTINCT materia) as materias_por_dia,
                    COUNT(DISTINCT estudiante_id) as estudiantes_por_dia
                    FROM as_asistencia 
                    WHERE ciudad = ? 
                    AND fecha BETWEEN ? AND ?
                    GROUP BY fecha";
$stmt_materias = $pdo->prepare($sql_materias_dia);
$stmt_materias->execute([$ciudad, $fecha_consulta_inicio, $fecha_consulta_fin]);
$info_materias_dia = $stmt_materias->fetchAll(PDO::FETCH_ASSOC);

// Calcular total posible manualmente
$total_posible = 0;
foreach ($info_materias_dia as $dia) {
    $total_posible += $dia['estudiantes_por_dia'] * $dia['materias_por_dia'];
}

// Calcular porcentajes CORRECTOS
$total_asistencias = $estadisticas['total_asistencias'] ?? 0;
$total_inasistencias = $estadisticas['total_inasistencias'] ?? 0;
$total_justificadas = $estadisticas['total_justificadas'] ?? 0;

$porcentaje_asistencias = $total_posible > 0 ? round(($total_asistencias / $total_posible) * 100, 1) : 0;
$porcentaje_inasistencias = $total_posible > 0 ? round(($total_inasistencias / $total_posible) * 100, 1) : 0;
$porcentaje_justificadas = $total_posible > 0 ? round(($total_justificadas / $total_posible) * 100, 1) : 0;

// 3. REPORTES SEGÚN AGRUPACIÓN - VERSIONES CORREGIDAS Y FUNCIONALES
switch ($agrupar_por) {
    case 'dia':
        // REPORTE POR DÍA - VERSIÓN SIMPLIFICADA Y FUNCIONAL
        $sql = "SELECT 
                a.fecha,
                COUNT(DISTINCT a.estudiante_id) as total_estudiantes,
                COUNT(DISTINCT a.materia) as total_materias_dia,
                
                -- Asistencias únicas por estudiante-materia
                COUNT(DISTINCT CASE WHEN a.asistio = 'Sí' 
                              THEN CONCAT(a.estudiante_id, '-', a.materia) 
                              END) as asistencias,
                
                -- Inasistencias únicas
                COUNT(DISTINCT CASE WHEN a.asistio = 'No' 
                              THEN CONCAT(a.estudiante_id, '-', a.materia) 
                              END) as inasistencias,
                
                -- Justificadas únicas
                COUNT(DISTINCT CASE WHEN a.asistio = 'Justificado' 
                              THEN CONCAT(a.estudiante_id, '-', a.materia) 
                              END) as justificadas
                FROM as_asistencia a
                WHERE $where_clause
                GROUP BY a.fecha
                ORDER BY a.fecha DESC";
        break;
        
    case 'estudiante':
        // REPORTE POR ESTUDIANTE - VERSIÓN SIMPLIFICADA Y FUNCIONAL
        $sql = "SELECT 
                a.estudiante_id,
                COALESCE(e.nombre_completo, 'Desconocido') as estudiante,
                COALESCE(c.grado, 'Sin grado') as grado,
                COUNT(DISTINCT a.fecha) as dias_con_registro,
                
                -- Materias asistidas (Sí)
                COUNT(DISTINCT CASE WHEN a.asistio = 'Sí' 
                              THEN CONCAT(a.fecha, '-', a.materia) 
                              END) as materias_asistidas,
                
                -- Materias faltadas (No)
                COUNT(DISTINCT CASE WHEN a.asistio = 'No' 
                              THEN CONCAT(a.fecha, '-', a.materia) 
                              END) as materias_faltadas,
                
                -- Materias justificadas
                COUNT(DISTINCT CASE WHEN a.asistio = 'Justificado' 
                              THEN CONCAT(a.fecha, '-', a.materia) 
                              END) as materias_justificadas
                FROM as_asistencia a
                LEFT JOIN gf_estudiantes e ON a.estudiante_id = e.id
                LEFT JOIN (
                    SELECT i.estudiante_id, c.grado 
                    FROM gf_inscripciones i
                    JOIN gf_cursos c ON i.curso_id = c.id
                    WHERE c.ciudad = ?
                ) c ON a.estudiante_id = c.estudiante_id
                WHERE $where_clause
                GROUP BY a.estudiante_id
                ORDER BY materias_faltadas DESC, estudiante";
        
        // Agregar parámetro para el JOIN
        array_unshift($params, $ciudad);
        break;
        
    case 'grado':
        // REPORTE POR GRADO - VERSIÓN SIMPLIFICADA Y FUNCIONAL
        $sql = "SELECT 
                COALESCE(c.grado, 'Sin grado') as grado,
                COUNT(DISTINCT a.estudiante_id) as total_estudiantes,
                
                -- Asistencias únicas
                COUNT(DISTINCT CASE WHEN a.asistio = 'Sí' 
                              THEN CONCAT(a.estudiante_id, '-', a.materia, '-', a.fecha) 
                              END) as asistencias,
                
                -- Inasistencias únicas
                COUNT(DISTINCT CASE WHEN a.asistio = 'No' 
                              THEN CONCAT(a.estudiante_id, '-', a.materia, '-', a.fecha) 
                              END) as inasistencias,
                
                -- Justificadas únicas
                COUNT(DISTINCT CASE WHEN a.asistio = 'Justificado' 
                              THEN CONCAT(a.estudiante_id, '-', a.materia, '-', a.fecha) 
                              END) as justificadas
                FROM as_asistencia a
                LEFT JOIN (
                    SELECT i.estudiante_id, c.grado 
                    FROM gf_inscripciones i
                    JOIN gf_cursos c ON i.curso_id = c.id
                    WHERE c.ciudad = ?
                ) c ON a.estudiante_id = c.estudiante_id
                WHERE $where_clause
                GROUP BY COALESCE(c.grado, 'Sin grado')
                ORDER BY inasistencias DESC";
        
        // Agregar parámetro para el JOIN
        array_unshift($params, $ciudad);
        break;
        
    case 'materia':
        // REPORTE POR MATERIA - VERSIÓN SIMPLIFICADA Y FUNCIONAL
        $sql = "SELECT 
                a.materia,
                COUNT(DISTINCT a.estudiante_id) as total_estudiantes,
                COUNT(DISTINCT a.fecha) as total_dias,
                
                -- Asistencias únicas
                COUNT(DISTINCT CASE WHEN a.asistio = 'Sí' 
                              THEN CONCAT(a.estudiante_id, '-', a.fecha) 
                              END) as asistencias,
                
                -- Inasistencias únicas
                COUNT(DISTINCT CASE WHEN a.asistio = 'No' 
                              THEN CONCAT(a.estudiante_id, '-', a.fecha) 
                              END) as inasistencias,
                
                -- Justificadas únicas
                COUNT(DISTINCT CASE WHEN a.asistio = 'Justificado' 
                              THEN CONCAT(a.estudiante_id, '-', a.fecha) 
                              END) as justificadas
                FROM as_asistencia a
                WHERE $where_clause
                GROUP BY a.materia
                ORDER BY inasistencias DESC, a.materia";
        break;
        
    default:
        $sql = "SELECT 
                a.estudiante_id,
                COALESCE(e.nombre_completo, 'Desconocido') as estudiante,
                COUNT(DISTINCT a.fecha) as dias_con_registro,
                COUNT(DISTINCT CASE WHEN a.asistio = 'Sí' 
                              THEN CONCAT(a.fecha, '-', a.materia) 
                              END) as materias_asistidas,
                COUNT(DISTINCT CASE WHEN a.asistio = 'No' 
                              THEN CONCAT(a.fecha, '-', a.materia) 
                              END) as materias_faltadas,
                COUNT(DISTINCT CASE WHEN a.asistio = 'Justificado' 
                              THEN CONCAT(a.fecha, '-', a.materia) 
                              END) as materias_justificadas
                FROM as_asistencia a
                LEFT JOIN gf_estudiantes e ON a.estudiante_id = e.id
                WHERE $where_clause
                GROUP BY a.estudiante_id
                ORDER BY materias_faltadas DESC";
        break;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener grados únicos
$sql_grados = "SELECT DISTINCT grado FROM gf_cursos WHERE ciudad = ? AND grado IS NOT NULL 
               ORDER BY 
               CASE 
                WHEN grado = 'Prejardín' THEN 1
                WHEN grado = 'Jardín' THEN 2
                WHEN grado = 'Transición' THEN 3
                WHEN grado = 'Primero' THEN 4
                WHEN grado = 'Segundo' THEN 5
                WHEN grado = 'Tercero' THEN 6
                WHEN grado = 'Cuarto' THEN 7
                WHEN grado = 'Quinto' THEN 8
                WHEN grado = 'Sexto' THEN 9
                WHEN grado = 'Séptimo' THEN 10
                WHEN grado = 'Octavo' THEN 11
                WHEN grado = 'Noveno' THEN 12
                WHEN grado = 'Décimo' THEN 13
                WHEN grado = 'Undécimo' THEN 14
                ELSE 15
               END";
$stmt_grados = $pdo->prepare($sql_grados);
$stmt_grados->execute([$ciudad]);
$grados = $stmt_grados->fetchAll(PDO::FETCH_COLUMN);

// Obtener estudiantes para filtro
$sql_estudiantes = "SELECT id, nombre_completo 
                    FROM gf_estudiantes 
                    WHERE ciudad = ? 
                    ORDER BY nombre_completo";
$stmt_estudiantes = $pdo->prepare($sql_estudiantes);
$stmt_estudiantes->execute([$ciudad]);
$estudiantes = $stmt_estudiantes->fetchAll(PDO::FETCH_ASSOC);

// Obtener materias únicas
$sql_materias = "SELECT DISTINCT materia FROM as_asistencia 
                 WHERE ciudad = ? AND materia IS NOT NULL 
                 ORDER BY materia";
$stmt_materias = $pdo->prepare($sql_materias);
$stmt_materias->execute([$ciudad]);
$materias = $stmt_materias->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Asistencia - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
            --success-color: #16a34a;
            --warning-color: #f59e0b;
            --danger-color: #dc2626;
            --info-color: #0ea5e9;
        }
        body {
            background-color: #f9fafb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            color: white;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
        }
        .filter-section, .table-container, .stats-section {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e7eb;
            margin-bottom: 1.5rem;
        }
        .stat-card {
            border-radius: 10px;
            padding: 1rem;
            color: white;
            text-align: center;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        .stat-card .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .stat-total { background: linear-gradient(135deg, var(--primary-color), var(--info-color)); }
        .stat-asistencia { background: linear-gradient(135deg, var(--success-color), #22c55e); }
        .stat-inasistencia { background: linear-gradient(135deg, var(--danger-color), #ef4444); }
        .stat-justificada { background: linear-gradient(135deg, var(--warning-color), #f97316); }
        .badge-asistencia { background-color: var(--success-color); }
        .badge-inasistencia { background-color: var(--danger-color); }
        .badge-justificada { background-color: var(--warning-color); }
        .badge-grado { background-color: #6b7280; }
        .loading-spinner {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .fecha-toggle {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        .fecha-toggle label {
            cursor: pointer;
            padding: 8px 15px;
            border-radius: 6px;
            border: 2px solid #d1d5db;
            background: white;
            transition: all 0.3s;
        }
        .fecha-toggle input[type="radio"] {
            display: none;
        }
        .fecha-toggle input[type="radio"]:checked + label {
            border-color: var(--primary-color);
            background: #eff6ff;
            color: var(--primary-color);
            font-weight: 600;
        }
        .info-box {
            background: #f0f9ff;
            border-left: 4px solid var(--info-color);
            padding: 10px 15px;
            margin: 15px 0;
            border-radius: 0 4px 4px 0;
        }
        .table-hover tbody tr:hover {
            background-color: #f8fafc;
        }
        .btn-export {
            background: linear-gradient(135deg, #16a34a, #22c55e);
            border: none;
            color: white;
        }
        .btn-export:hover {
            background: linear-gradient(135deg, #15803d, #16a34a);
            color: white;
        }
    </style>
</head>
<body>
    <!-- Spinner de carga -->
    <div class="loading-spinner" id="loadingSpinner">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Cargando...</span>
        </div>
    </div>
    
    <?php 
    if ($rol == 'superusuario') {
        include TEMPLATES_DIR . 'navbars/navbar_admin.php';
    } else if (in_array($rol, ['gerencia', 'rectoria'])) {
        include TEMPLATES_DIR . 'templates/navbar_administrativo.php';
    } else if ($rol == 'coordinador') {
        include TEMPLATES_DIR . 'templates/navbar_coordinador.php';
    } else if ($rol == 'secretaria') {
        include TEMPLATES_DIR . 'templates/navbar_secretaria.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container-fluid py-3">
        <!-- Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0 h4"><i class="fas fa-chart-bar me-2"></i> Reportes de Asistencia</h2>
                    <div class="mt-2">
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-map-marker-alt me-1"></i><?php echo $ciudad; ?>
                        </span>
                        <span class="badge bg-light text-dark ms-2">
                            <i class="fas fa-filter me-1"></i>Agrupado por: <?php echo ucfirst($agrupar_por); ?>
                        </span>
                        <?php if (!empty($grado)): ?>
                        <span class="badge bg-info text-dark ms-2">
                            <i class="fas fa-graduation-cap me-1"></i>Grado: <?php echo htmlspecialchars($grado); ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <a href="dashboard.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Volver
                    </a>
                    <button onclick="exportarExcel()" class="btn btn-export btn-sm ms-2" <?php echo empty($reportes) ? 'disabled' : ''; ?>>
                        <i class="fas fa-file-excel me-1"></i> Exportar
                    </button>
                </div>
            </div>
        </div>

        <!-- Estadísticas Generales -->
        <div class="stats-section">
            <h5 class="mb-3 text-primary h6"><i class="fas fa-chart-pie me-2"></i>Estadísticas Generales</h5>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-total">
                        <div class="stat-value"><?php echo $total_posible; ?></div>
                        <div class="stat-label">Total Posible</div>
                        <small><i class="fas fa-calculator me-1"></i>Materias × Estudiantes × Días</small>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-asistencia">
                        <div class="stat-value"><?php echo $total_asistencias; ?></div>
                        <div class="stat-label">Asistencias</div>
                        <small>
                            <i class="fas fa-percentage me-1"></i><?php echo $porcentaje_asistencias; ?>%
                        </small>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-inasistencia">
                        <div class="stat-value"><?php echo $total_inasistencias; ?></div>
                        <div class="stat-label">Inasistencias</div>
                        <small>
                            <i class="fas fa-percentage me-1"></i><?php echo $porcentaje_inasistencias; ?>%
                        </small>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="stat-card stat-justificada">
                        <div class="stat-value"><?php echo $total_justificadas; ?></div>
                        <div class="stat-label">Justificadas</div>
                        <small>
                            <i class="fas fa-percentage me-1"></i><?php echo $porcentaje_justificadas; ?>%
                        </small>
                    </div>
                </div>
            </div>
            <div class="info-box">
                <i class="fas fa-info-circle me-2"></i>
                <strong>¿Qué significan estos números?</strong><br>
                <span class="text-muted">
                    <strong>Total Posible:</strong> Número máximo de asistencias posibles (Estudiantes × Materias × Días).<br>
                    <strong>Asistencias:</strong> Número de materias a las que los estudiantes asistieron (sin duplicados por día).<br>
                    <strong>Porcentajes:</strong> Calculados sobre el total posible, mostrando el desempeño real.
                </span>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filter-section">
            <h5 class="mb-3 text-primary h6"><i class="fas fa-filter me-2"></i>Filtros</h5>
            <form method="GET" class="row g-3 align-items-end" id="filterForm" onsubmit="mostrarSpinner()">
                
                <!-- Selector de tipo de fecha -->
                <div class="col-md-12">
                    <div class="fecha-toggle">
                        <input type="radio" name="usar_rango" id="fechaEspecifica" value="no" <?php echo !$usar_rango ? 'checked' : ''; ?> onchange="toggleFechas()">
                        <label for="fechaEspecifica">
                            <i class="fas fa-calendar-day me-2"></i>Fecha específica
                        </label>
                        
                        <input type="radio" name="usar_rango" id="rangoFechas" value="si" <?php echo $usar_rango ? 'checked' : ''; ?> onchange="toggleFechas()">
                        <label for="rangoFechas">
                            <i class="fas fa-calendar-week me-2"></i>Rango de fechas
                        </label>
                    </div>
                </div>
                
                <!-- Fecha específica -->
                <div class="col-md-4 fecha-especifica">
                    <label class="form-label fw-bold">Fecha</label>
                    <input type="date" class="form-control" name="fecha" value="<?php echo $fecha; ?>">
                </div>
                
                <!-- Rango de fechas -->
                <div class="col-md-2 rango-fechas">
                    <label class="form-label fw-bold">Desde</label>
                    <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                </div>
                <div class="col-md-2 rango-fechas">
                    <label class="form-label fw-bold">Hasta</label>
                    <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                </div>
                
                <!-- Otros filtros -->
                <div class="col-md-4">
                    <label class="form-label fw-bold">Agrupar por</label>
                    <select class="form-select" name="agrupar_por">
                        <option value="estudiante" <?php echo $agrupar_por == 'estudiante' ? 'selected' : ''; ?>>Estudiante</option>
                        <option value="dia" <?php echo $agrupar_por == 'dia' ? 'selected' : ''; ?>>Día</option>
                        <option value="grado" <?php echo $agrupar_por == 'grado' ? 'selected' : ''; ?>>Grado</option>
                        <option value="materia" <?php echo $agrupar_por == 'materia' ? 'selected' : ''; ?>>Materia</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">Tipo de asistencia</label>
                    <select class="form-select" name="tipo_asistencia">
                        <option value="todos" <?php echo $tipo_asistencia == 'todos' ? 'selected' : ''; ?>>Todos</option>
                        <option value="presentes" <?php echo $tipo_asistencia == 'presentes' ? 'selected' : ''; ?>>Solo presentes</option>
                        <option value="ausentes" <?php echo $tipo_asistencia == 'ausentes' ? 'selected' : ''; ?>>Solo ausentes</option>
                        <option value="justificados" <?php echo $tipo_asistencia == 'justificados' ? 'selected' : ''; ?>>Solo justificados</option>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">Grado</label>
                    <select class="form-select" name="grado">
                        <option value="">Todos los grados</option>
                        <?php foreach ($grados as $grado_item): ?>
                            <option value="<?php echo $grado_item; ?>" <?php echo $grado == $grado_item ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($grado_item); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">Estudiante</label>
                    <select class="form-select" name="estudiante_id">
                        <option value="">Todos los estudiantes</option>
                        <?php foreach ($estudiantes as $est): ?>
                            <option value="<?php echo $est['id']; ?>" <?php echo $estudiante_id == $est['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($est['nombre_completo']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">Materia</label>
                    <select class="form-select" name="materia">
                        <option value="">Todas las materias</option>
                        <?php foreach ($materias as $materia_item): ?>
                            <option value="<?php echo $materia_item; ?>" <?php echo $materia == $materia_item ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($materia_item); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-12 mt-3">
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-1"></i> Aplicar Filtros
                        </button>
                        <a href="reportes_asistencia.php" class="btn btn-secondary">
                            <i class="fas fa-redo me-1"></i> Limpiar Filtros
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Lista de Reportes -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-primary mb-0">
                    <i class="fas fa-list me-2"></i>
                    Reportes de Asistencia
                    <small class="text-muted">(<?php echo count($reportes); ?> registros)</small>
                </h5>
                <div class="text-muted small">
                    <i class="fas fa-calendar me-1"></i>
                    <?php if ($usar_rango): ?>
                        <?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> - <?php echo date('d/m/Y', strtotime($fecha_fin)); ?>
                    <?php else: ?>
                        <?php echo date('d/m/Y', strtotime($fecha)); ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($reportes)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle me-2"></i>
                    No hay registros de asistencia para los filtros seleccionados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover" id="tablaReportes">
                        <thead>
                            <tr>
                                <?php if ($agrupar_por == 'dia'): ?>
                                    <th>Fecha</th>
                                    <th>Estudiantes</th>
                                    <th>Materias</th>
                                    <th>Asistencias</th>
                                    <th>Inasistencias</th>
                                    <th>Justificadas</th>
                                    <th>% Asistencia</th>
                                    <th>Acciones</th>
                                <?php elseif ($agrupar_por == 'estudiante'): ?>
                                    <th>Estudiante</th>
                                    <th>Grado</th>
                                    <th>Días con registro</th>
                                    <th>Materias Asistidas</th>
                                    <th>Materias Faltadas</th>
                                    <th>Materias Justificadas</th>
                                    <th>Total Registradas</th>
                                    <th>% Asistencia</th>
                                    <th>Acciones</th>
                                <?php elseif ($agrupar_por == 'grado'): ?>
                                    <th>Grado</th>
                                    <th>Estudiantes</th>
                                    <th>Asistencias</th>
                                    <th>Inasistencias</th>
                                    <th>Justificadas</th>
                                    <th>% Asistencia</th>
                                    <th>Acciones</th>
                                <?php elseif ($agrupar_por == 'materia'): ?>
                                    <th>Materia</th>
                                    <th>Estudiantes</th>
                                    <th>Días</th>
                                    <th>Asistencias</th>
                                    <th>Inasistencias</th>
                                    <th>Justificadas</th>
                                    <th>% Asistencia</th>
                                    <th>Acciones</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportes as $reporte): ?>
                            <tr>
                                <?php if ($agrupar_por == 'dia'): ?>
                                    <td>
                                        <strong><?php echo date('d/m/Y', strtotime($reporte['fecha'])); ?></strong><br>
                                        <small class="text-muted"><?php echo date('l', strtotime($reporte['fecha'])); ?></small>
                                    </td>
                                    <td><?php echo $reporte['total_estudiantes']; ?></td>
                                    <td><?php echo $reporte['total_materias_dia']; ?></td>
                                    <td>
                                        <span class="badge badge-asistencia"><?php echo $reporte['asistencias']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-inasistencia"><?php echo $reporte['inasistencias']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-justificada"><?php echo $reporte['justificadas']; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $total_posible_dia = $reporte['total_estudiantes'] * $reporte['total_materias_dia'];
                                        $asistencias = $reporte['asistencias'] ?? 0;
                                        $porcentaje = $total_posible_dia > 0 ? round(($asistencias / $total_posible_dia) * 100, 1) : 0;
                                        $color = $porcentaje >= 90 ? 'success' : ($porcentaje >= 70 ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge bg-<?php echo $color; ?>"><?php echo $porcentaje; ?>%</span>
                                    </td>
                                    <td>
                                        <a href="reportes_asistencia.php?fecha=<?php echo $reporte['fecha']; ?>&agrupar_por=estudiante" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye me-1"></i>Ver estudiantes
                                        </a>
                                    </td>
                                
                                <?php elseif ($agrupar_por == 'estudiante'): ?>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reporte['estudiante']); ?></strong><br>
                                        <small class="text-muted">ID: <?php echo $reporte['estudiante_id']; ?></small>
                                    </td>
                                    <td>
                                        <span class="badge badge-grado"><?php echo htmlspecialchars($reporte['grado']); ?></span>
                                    </td>
                                    <td><?php echo $reporte['dias_con_registro']; ?></td>
                                    <td>
                                        <span class="badge badge-asistencia"><?php echo $reporte['materias_asistidas']; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $faltadas = $reporte['materias_faltadas'];
                                        $color = $faltadas == 0 ? 'danger' : ($faltadas <= 3 ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge badge-inasistencia"><?php echo $faltadas; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-justificada"><?php echo $reporte['materias_justificadas']; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $total_registradas = $reporte['materias_asistidas'] + $reporte['materias_faltadas'] + $reporte['materias_justificadas'];
                                        ?>
                                        <span class="badge bg-secondary"><?php echo $total_registradas; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $total = $total_registradas;
                                        $asistencias = $reporte['materias_asistidas'] ?? 0;
                                        $porcentaje = $total > 0 ? round(($asistencias / $total) * 100, 1) : 0;
                                        $color = $porcentaje >= 90 ? 'success' : ($porcentaje >= 70 ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge bg-<?php echo $color; ?>"><?php echo $porcentaje; ?>%</span>
                                    </td>
                                    <td>
                                        <a href="detalle_estudiante.php?id=<?php echo $reporte['estudiante_id']; ?>" 
                                           class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-user me-1"></i>Detalle
                                        </a>
                                    </td>
                                
                                <?php elseif ($agrupar_por == 'grado'): ?>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reporte['grado']); ?></strong>
                                    </td>
                                    <td><?php echo $reporte['total_estudiantes']; ?></td>
                                    <td>
                                        <span class="badge badge-asistencia"><?php echo $reporte['asistencias']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-inasistencia"><?php echo $reporte['inasistencias']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-justificada"><?php echo $reporte['justificadas']; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $total = $reporte['asistencias'] + $reporte['inasistencias'] + $reporte['justificadas'];
                                        $asistencias = $reporte['asistencias'] ?? 0;
                                        $porcentaje = $total > 0 ? round(($asistencias / $total) * 100, 1) : 0;
                                        $color = $porcentaje >= 90 ? 'success' : ($porcentaje >= 70 ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge bg-<?php echo $color; ?>"><?php echo $porcentaje; ?>%</span>
                                    </td>
                                    <td>
                                        <a href="reportes_asistencia.php?grado=<?php echo urlencode($reporte['grado']); ?>&agrupar_por=estudiante" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-list me-1"></i>Ver estudiantes
                                        </a>
                                    </td>
                                
                                <?php elseif ($agrupar_por == 'materia'): ?>
                                    <td>
                                        <strong><?php echo htmlspecialchars($reporte['materia']); ?></strong>
                                    </td>
                                    <td><?php echo $reporte['total_estudiantes']; ?></td>
                                    <td><?php echo $reporte['total_dias']; ?></td>
                                    <td>
                                        <span class="badge badge-asistencia"><?php echo $reporte['asistencias']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-inasistencia"><?php echo $reporte['inasistencias']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-justificada"><?php echo $reporte['justificadas']; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $total = $reporte['asistencias'] + $reporte['inasistencias'] + $reporte['justificadas'];
                                        $asistencias = $reporte['asistencias'] ?? 0;
                                        $porcentaje = $total > 0 ? round(($asistencias / $total) * 100, 1) : 0;
                                        $color = $porcentaje >= 90 ? 'success' : ($porcentaje >= 70 ? 'warning' : 'danger');
                                        ?>
                                        <span class="badge bg-<?php echo $color; ?>"><?php echo $porcentaje; ?>%</span>
                                    </td>
                                    <td>
                                        <a href="reportes_asistencia.php?materia=<?php echo urlencode($reporte['materia']); ?>&agrupar_por=estudiante" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-users me-1"></i>Ver estudiantes
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Función para mostrar spinner
        function mostrarSpinner() {
            document.getElementById('loadingSpinner').style.display = 'flex';
        }
        
        // Ocultar spinner cuando la página cargue completamente
        window.addEventListener('load', function() {
            document.getElementById('loadingSpinner').style.display = 'none';
        });
        
        // Función para cambiar entre fecha específica y rango
        function toggleFechas() {
            const usarRango = document.getElementById('rangoFechas').checked;
            
            if (usarRango) {
                document.querySelectorAll('.fecha-especifica').forEach(el => el.style.display = 'none');
                document.querySelectorAll('.rango-fechas').forEach(el => el.style.display = 'block');
            } else {
                document.querySelectorAll('.fecha-especifica').forEach(el => el.style.display = 'block');
                document.querySelectorAll('.rango-fechas').forEach(el => el.style.display = 'none');
            }
        }
        
        // Función para exportar a Excel
        function exportarExcel() {
            const table = document.getElementById('tablaReportes');
            if (!table) {
                alert('No hay datos para exportar');
                return;
            }
            
            const html = table.outerHTML;
            
            // Crear archivo Excel
            const blob = new Blob([`<table>${html}</table>`], {
                type: 'application/vnd.ms-excel'
            });
            
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `reporte_asistencia_<?php echo date('Y-m-d'); ?>.xls`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        // AUTO-SUBMIT para filtros comunes
        document.querySelectorAll('select[name="agrupar_por"], select[name="tipo_asistencia"], select[name="grado"]').forEach(element => {
            element.addEventListener('change', function() {
                mostrarSpinner();
                this.form.submit();
            });
        });
        
        // Inicializar toggle
        toggleFechas();
    </script>
</body>
</html>