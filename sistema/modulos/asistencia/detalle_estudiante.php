<?php
// detalle_estudiante.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Determinar ciudad basada en sede
$ciudad = 'Fusagasugá';
if (strpos($sede_usuario, 'Girardot') !== false) {
    $ciudad = 'Girardot';
}

// Obtener ID del estudiante
$estudiante_id = $_GET['id'] ?? 0;

// Obtener información del estudiante y su grado
$sql_estudiante = "SELECT e.*, c.grado as grado_estudiante
                  FROM gf_estudiantes e
                  LEFT JOIN gf_inscripciones i ON e.id = i.estudiante_id
                  LEFT JOIN gf_cursos c ON i.curso_id = c.id
                  WHERE e.id = ?
                  LIMIT 1";
$stmt_estudiante = $pdo->prepare($sql_estudiante);
$stmt_estudiante->execute([$estudiante_id]);
$estudiante = $stmt_estudiante->fetch(PDO::FETCH_ASSOC);

if (!$estudiante) {
    die("Estudiante no encontrado");
}

// Obtener asistencias del estudiante
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

$sql_asistencias = "SELECT a.*, 
                   DATE_FORMAT(a.fecha, '%W') as dia_semana,
                   DATE_FORMAT(a.fecha, '%d/%m/%Y') as fecha_formateada
                   FROM as_asistencia a
                   WHERE a.estudiante_id = ? 
                   AND a.ciudad = ?
                   AND a.fecha BETWEEN ? AND ?
                   ORDER BY a.fecha DESC, a.materia";

$stmt_asistencias = $pdo->prepare($sql_asistencias);
$stmt_asistencias->execute([$estudiante_id, $ciudad, $fecha_inicio, $fecha_fin]);
$asistencias = $stmt_asistencias->fetchAll(PDO::FETCH_ASSOC);

// Calcular estadísticas
$total_registros = 0;
$total_asistencias = 0;
$total_inasistencias = 0;
$total_justificadas = 0;
$dias_unicos = [];

foreach ($asistencias as $asistencia) {
    $total_registros++;
    $dia = $asistencia['fecha'];
    if (!in_array($dia, $dias_unicos)) {
        $dias_unicos[] = $dia;
    }
    
    switch ($asistencia['asistio']) {
        case 'Sí':
            $total_asistencias++;
            break;
        case 'No':
            $total_inasistencias++;
            break;
        case 'Justificado':
            $total_justificadas++;
            break;
    }
}

$total_dias = count($dias_unicos);
$porcentaje_asistencia = $total_registros > 0 ? round(($total_asistencias / $total_registros) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle de Asistencia - <?php echo htmlspecialchars($estudiante['nombre_completo']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --success-color: #16a34a;
            --warning-color: #f59e0b;
            --danger-color: #dc2626;
        }
        
        body {
            background-color: #f9fafb;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color), #1e40af);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            color: white;
        }
        
        .badge-asistencia { background-color: var(--success-color); }
        .badge-inasistencia { background-color: var(--danger-color); }
        .badge-justificada { background-color: var(--warning-color); }
        
        .stat-card {
            border-radius: 10px;
            padding: 1rem;
            color: white;
            text-align: center;
        }
        
        .stat-total { background: linear-gradient(135deg, #6366f1, #8b5cf6); }
        .stat-asistencia { background: linear-gradient(135deg, var(--success-color), #22c55e); }
        .stat-inasistencia { background: linear-gradient(135deg, var(--danger-color), #ef4444); }
        .stat-justificada { background: linear-gradient(135deg, var(--warning-color), #f97316); }
    </style>
</head>
<body>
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
                    <h2 class="mb-0 h4">
                        <i class="fas fa-user-graduate me-2"></i>
                        <?php echo htmlspecialchars($estudiante['nombre_completo']); ?>
                    </h2>
                    <div class="mt-2">
<span class="badge bg-light text-dark me-2">
    Grado: <?php echo htmlspecialchars($estudiante['grado_estudiante'] ?? 'No asignado'); ?>
</span>
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-map-marker-alt me-1"></i><?php echo $ciudad; ?>
                        </span>
                    </div>
                </div>
                <div>
                    <a href="reportes_asistencia.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Volver a Reportes
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-filter me-2"></i>Filtrar por fecha</h5>
                <form method="GET" class="row g-3">
                    <input type="hidden" name="id" value="<?php echo $estudiante_id; ?>">
                    <div class="col-md-4">
                        <label class="form-label">Fecha inicio</label>
                        <input type="date" class="form-control" name="fecha_inicio" value="<?php echo $fecha_inicio; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fecha fin</label>
                        <input type="date" class="form-control" name="fecha_fin" value="<?php echo $fecha_fin; ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search me-1"></i> Filtrar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="row mb-3">
            <div class="col-md-3">
                <div class="stat-card stat-total">
                    <div class="stat-value"><?php echo $total_registros; ?></div>
                    <div class="stat-label">Total Registros</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-asistencia">
                    <div class="stat-value"><?php echo $total_asistencias; ?></div>
                    <div class="stat-label">Asistencias</div>
                    <small><?php echo $porcentaje_asistencia; ?>%</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-inasistencia">
                    <div class="stat-value"><?php echo $total_inasistencias; ?></div>
                    <div class="stat-label">Inasistencias</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card stat-justificada">
                    <div class="stat-value"><?php echo $total_justificadas; ?></div>
                    <div class="stat-label">Justificadas</div>
                </div>
            </div>
        </div>

        <!-- Tabla de asistencias -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Historial de Asistencias
                    <small class="float-end"><?php echo count($asistencias); ?> registros</small>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($asistencias)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No hay registros de asistencia para este estudiante en el período seleccionado.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Día</th>
                                    <th>Materia</th>
                                    <th>Asistencia</th>
                                    <th>Observaciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($asistencias as $asistencia): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo $asistencia['fecha_formateada']; ?></strong>
                                    </td>
                                    <td>
                                        <?php echo ucfirst($asistencia['dia_semana']); ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($asistencia['materia']); ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $badge_class = '';
                                        switch ($asistencia['asistio']) {
                                            case 'Sí':
                                                $badge_class = 'badge-asistencia';
                                                break;
                                            case 'No':
                                                $badge_class = 'badge-inasistencia';
                                                break;
                                            case 'Justificado':
                                                $badge_class = 'badge-justificada';
                                                break;
                                            default:
                                                $badge_class = 'bg-secondary';
                                        }
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo $asistencia['asistio']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small><?php echo htmlspecialchars($asistencia['observaciones'] ?? ''); ?></small>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>