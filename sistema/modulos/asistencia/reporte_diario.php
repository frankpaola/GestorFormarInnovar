<?php
// reporte_diario.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','docente','director_grado']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Determinar ciudad basada en sede
$ciudad = 'Fusagasugá';
if (strpos($sede_usuario, 'Girardot') !== false) {
    $ciudad = 'Girardot';
}

// Obtener parámetros
$fecha_seleccionada = $_GET['fecha'] ?? date('Y-m-d');
$grado_seleccionado = $_GET['grado'] ?? 'Noveno';

// Determinar día de la semana
$timestamp = strtotime($fecha_seleccionada);
$numero_dia = date('w', $timestamp);

$dias_semana = [
    0 => 'Domingo',
    1 => 'Lunes', 
    2 => 'Martes',
    3 => 'Miércoles',
    4 => 'Jueves',
    5 => 'Viernes',
    6 => 'Sábado'
];

$dia_semana_espanol = $dias_semana[$numero_dia] ?? 'Desconocido';

// Verificar si es fin de semana
$es_fin_de_semana = ($numero_dia == 0 || $numero_dia == 6);

// Obtener todas las materias del día
$materias_reporte = [];
if (!$es_fin_de_semana) {
    $sql_materias_reporte = "SELECT materia FROM as_horarios 
                           WHERE grado = ? AND dia_semana = ? AND ciudad = ? 
                           ORDER BY orden";
    $stmt_materias_reporte = $pdo->prepare($sql_materias_reporte);
    $stmt_materias_reporte->execute([$grado_seleccionado, $dia_semana_espanol, $ciudad]);
    $materias_reporte = $stmt_materias_reporte->fetchAll(PDO::FETCH_COLUMN);
}

// Obtener datos para el reporte diario
$reporte_diario = [];
if (!$es_fin_de_semana && !empty($materias_reporte)) {
    // Obtener estudiantes con su asistencia en todas las materias
    $sql_reporte = "SELECT e.id, e.nombre_completo, e.username,
                   GROUP_CONCAT(CONCAT(a.materia, ':', a.asistio)) as asistencia_materias,
                   n.tipo_novedad_id,
                   tn.nombre as tipo_novedad,
                   n.mensaje as mensaje_novedad
                   FROM gf_estudiantes e 
                   INNER JOIN gf_inscripciones i ON e.id = i.estudiante_id 
                   INNER JOIN gf_cursos c ON i.curso_id = c.id 
                   LEFT JOIN as_asistencia a ON e.id = a.estudiante_id 
                       AND a.fecha = ?
                       AND a.ciudad = ?
                   LEFT JOIN as_novedades n ON e.id = n.estudiante_id 
                       AND n.fecha_novedad = ?
                       AND n.sede = ?
                   LEFT JOIN as_tipos_novedad tn ON n.tipo_novedad_id = tn.id
                   WHERE c.grado = ? 
                     AND c.ciudad = ?
                     AND e.ciudad = ?
                   GROUP BY e.id
                   ORDER BY e.nombre_completo";
    $stmt_reporte = $pdo->prepare($sql_reporte);
    $stmt_reporte->execute([
        $fecha_seleccionada,
        $ciudad,
        $fecha_seleccionada,
        $ciudad,
        $grado_seleccionado,
        $ciudad,
        $ciudad
    ]);
    $estudiantes_reporte = $stmt_reporte->fetchAll(PDO::FETCH_ASSOC);
    
    // Procesar datos para el reporte
    foreach ($estudiantes_reporte as $estudiante) {
        $asistencia_materias = [];
        if ($estudiante['asistencia_materias']) {
            $materias_asistencia = explode(',', $estudiante['asistencia_materias']);
            foreach ($materias_asistencia as $materia_asist) {
                list($materia_nombre, $asistio) = explode(':', $materia_asist);
                $asistencia_materias[$materia_nombre] = $asistio;
            }
        }
        
        // Determinar el estado general
        $tiene_novedad = !empty($estudiante['tipo_novedad']);
        $asistio_todas = true;
        $asistio_alguna = false;
        $tiene_llegada_tarde = false;
        $tiene_pendientes = false;
        $tiene_ausencias = false;
        $tiene_justificadas = false;
        $solo_justificadas = true; // Asumimos que todas son justificadas inicialmente
        
        // Variables para contar
        $contador_materias = count($materias_reporte);
        $contador_si = 0;
        $contador_no = 0;
        $contador_justificado = 0;
        $contador_pendiente = 0;
        $contador_llegada_tarde = 0;
        
        foreach ($materias_reporte as $materia) {
            $asistio = $asistencia_materias[$materia] ?? 'Pendiente';
            
            // Contar por tipo
            if ($asistio === 'Pendiente') {
                $tiene_pendientes = true;
                $asistio_todas = false;
                $solo_justificadas = false;
                $contador_pendiente++;
            } elseif ($asistio === 'Sí') {
                $asistio_alguna = true;
                $solo_justificadas = false;
                $contador_si++;
            } elseif ($asistio === 'No') {
                $tiene_ausencias = true;
                $asistio_todas = false;
                $solo_justificadas = false;
                $contador_no++;
            } elseif ($asistio === 'Llegada Tarde') {
                $tiene_llegada_tarde = true;
                $asistio_alguna = true;
                $asistio_todas = false;
                $solo_justificadas = false;
                $contador_llegada_tarde++;
            } elseif ($asistio === 'Justificado') {
                $tiene_justificadas = true;
                $asistio_todas = false;
                $contador_justificado++;
            }
        }
        
        // Verificar si TODAS las materias son justificadas
        $todas_justificadas = ($contador_justificado > 0 && 
                              ($contador_justificado + $contador_pendiente) == $contador_materias);
        
        // Asignar estado según las reglas
        if ($tiene_pendientes) {
            $estado = 'Pendiente de registro';
        } elseif ($todas_justificadas && $tiene_novedad) {
            $estado = 'No asistió con excusa';
        } elseif ($todas_justificadas) {
            $estado = 'No asistió con excusa';
        } elseif ($asistio_todas && $tiene_novedad) {
            $estado = 'Asistió a todas con novedad';
        } elseif ($asistio_todas) {
            $estado = 'Asistió a todas';
        } elseif ($tiene_llegada_tarde && $tiene_novedad) {
            $estado = 'Llegada tarde con novedad';
        } elseif ($tiene_llegada_tarde) {
            $estado = 'Llegada tarde sin justificación';
        } elseif ($tiene_ausencias && !$asistio_alguna && $tiene_novedad) {
            $estado = 'No asistió con excusa';
        } elseif ($tiene_ausencias && !$asistio_alguna) {
            $estado = 'No asistió sin novedad';
        } elseif (($tiene_ausencias || $tiene_justificadas) && $asistio_alguna && $tiene_novedad) {
            // Aquí es cuando tiene algunas materias con Sí y otras con Justificado/No
            $estado = 'Asistió parcialmente con novedad';
        } elseif ($tiene_ausencias || $tiene_justificadas) {
            $estado = 'Asistió parcialmente';
        } else {
            $estado = 'Estado no definido';
        }
        
        $reporte_diario[] = [
            'id' => $estudiante['id'],
            'nombre_completo' => $estudiante['nombre_completo'],
            'username' => $estudiante['username'],
            'estado' => $estado,
            'tiene_novedad' => $tiene_novedad,
            'tipo_novedad' => $estudiante['tipo_novedad'],
            'asistencia_materias' => $asistencia_materias,
            'tiene_pendientes' => $tiene_pendientes,
            'contador_si' => $contador_si,
            'contador_no' => $contador_no,
            'contador_justificado' => $contador_justificado,
            'contador_pendiente' => $contador_pendiente,
            'todas_justificadas' => $todas_justificadas
        ];
    }
}

// Obtener grados disponibles
$sql_grados = "SELECT DISTINCT grado FROM gf_cursos WHERE ciudad = ?";
$stmt_grados = $pdo->prepare($sql_grados);
$stmt_grados->execute([$ciudad]);
$grados_todos = $stmt_grados->fetchAll(PDO::FETCH_COLUMN);

// Orden personalizado de grados
$orden_grados = [
    'Prejardín', 'Jardín', 'Transición',
    'Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto',
    'Sexto', 'Séptimo', 'Octavo', 'Noveno',
    'Décimo', 'Undécimo', 'Once'
];

$grados = array_values(array_filter($orden_grados, function($grado) use ($grados_todos) {
    return in_array($grado, $grados_todos);
}));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Diario de Asistencia - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
            --success-color: #16a34a;
            --warning-color: #facc15;
            --danger-color: #dc2626;
            --info-color: #0ea5e9;
            --secondary-color-light: #6b7280;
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

        .filter-section, .table-container {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 1px 6px rgba(0, 0, 0, 0.08);
            border: 1px solid #e5e7eb;
            margin-bottom: 1.5rem;
        }

        .badge-dia {
            background-color: var(--primary-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
        }

        .novedad-badge {
            background-color: var(--warning-color);
            color: black;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
        }

        .estudiante-con-novedad {
            background-color: #fffbf0 !important;
        }

        .estudiante-pendiente {
            background-color: #f3f4f6 !important;
        }

        .estado-badge {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }
        
        .justificado-badge {
            background-color: var(--warning-color);
            color: black;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
        }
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
    } else if ($rol == 'docente') {
        include TEMPLATES_DIR . 'templates/navbar_docente.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container-fluid py-3">
        <!-- Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0 h4"><i class="fas fa-chart-bar me-2"></i> Reporte Diario de Asistencia</h2>
                    <div class="mt-2">
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-map-marker-alt me-1"></i><?php echo $ciudad; ?>
                        </span>
                        <span class="badge-dia">
                            <i class="fas fa-calendar me-1"></i><?php echo $dia_semana_espanol; ?> - <?php echo date('d/m/Y', strtotime($fecha_seleccionada)); ?>
                        </span>
                    </div>
                </div>
                <div>
                    <a href="seguimiento_asistencia.php?fecha=<?php echo $fecha_seleccionada; ?>&grado=<?php echo $grado_seleccionado; ?>" 
                       class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Volver a Asistencia
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filter-section">
            <h5 class="mb-3 text-primary h6"><i class="fas fa-filter me-2"></i>Filtros del Reporte</h5>
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Fecha</label>
                    <input type="date" class="form-control" name="fecha" value="<?php echo $fecha_seleccionada; ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Grado</label>
                    <select class="form-select" name="grado" required>
                        <?php foreach ($grados as $grado): ?>
                            <option value="<?php echo $grado; ?>" <?php echo $grado_seleccionado == $grado ? 'selected' : ''; ?>>
                                <?php echo $grado; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i> Generar Reporte
                    </button>
                </div>
            </form>
        </div>

        <!-- REPORTE DIARIO -->
        <?php if ($es_fin_de_semana): ?>
        <div class="alert alert-warning text-center">
            <i class="fas fa-calendar-times fa-2x mb-3"></i>
            <h5>No hay reporte disponible para fines de semana</h5>
            <p class="mb-0">Por favor selecciona una fecha entre lunes y viernes.</p>
        </div>
        <?php elseif (empty($materias_reporte)): ?>
        <div class="alert alert-info text-center">
            <i class="fas fa-info-circle fa-2x mb-3"></i>
            <h5>No hay materias programadas para este día</h5>
            <p class="mb-0">No hay materias programadas para <?php echo $grado_seleccionado; ?> los <?php echo $dia_semana_espanol; ?>s.</p>
        </div>
        <?php else: ?>
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-primary mb-0">
                    <i class="fas fa-chart-bar me-2"></i>
                    Reporte Diario - <?php echo $grado_seleccionado; ?>
                    <small class="text-muted">(<?php echo count($reporte_diario); ?> estudiantes)</small>
                </h5>
                
                <!-- Estadísticas rápidas -->
                <div class="d-flex gap-2">
                    <?php
                    $pendientes = array_filter($reporte_diario, function($est) {
                        return strpos($est['estado'], 'Pendiente') !== false;
                    });
                    $asistieron_todas = array_filter($reporte_diario, function($est) {
                        return strpos($est['estado'], 'Asistió a todas') !== false;
                    });
                    $asistieron_parcial = array_filter($reporte_diario, function($est) {
                        return strpos($est['estado'], 'Asistió parcialmente') !== false;
                    });
                    $no_asistieron = array_filter($reporte_diario, function($est) {
                        return strpos($est['estado'], 'No asistió') !== false;
                    });
                    ?>
                    <span class="badge bg-secondary"><?php echo count($pendientes); ?> pendientes</span>
                    <span class="badge bg-success"><?php echo count($asistieron_todas); ?> asistieron</span>
                    <span class="badge bg-primary"><?php echo count($asistieron_parcial); ?> parcial</span>
                    <span class="badge bg-danger"><?php echo count($no_asistieron); ?> no asistieron</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Estudiante</th>
                            <th>Username</th>
                            <th width="250">Estado del Día</th>
                            <th>Asistencia por Materia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reporte_diario as $index => $estudiante): ?>
                        <tr class="<?php 
                            echo $estudiante['tiene_novedad'] ? 'estudiante-con-novedad ' : ''; 
                            echo $estudiante['tiene_pendientes'] ? 'estudiante-pendiente ' : '';
                            echo $estudiante['todas_justificadas'] ? 'estudiante-con-novedad ' : '';
                        ?>">
                            <td class="fw-bold"><?php echo $index + 1; ?></td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php echo htmlspecialchars($estudiante['nombre_completo']); ?>
                                    <?php if ($estudiante['tiene_novedad']): ?>
                                        <span class="badge novedad-badge ms-2" 
                                              data-bs-toggle="tooltip" 
                                              data-bs-placement="top"
                                              title="Novedad: <?php echo htmlspecialchars($estudiante['tipo_novedad']); ?>">
                                            <i class="fas fa-exclamation-circle me-1"></i>Novedad
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($estudiante['tiene_pendientes']): ?>
                                        <span class="badge bg-secondary ms-2" 
                                              data-bs-toggle="tooltip" 
                                              data-bs-placement="top"
                                              title="Pendiente de registro de asistencia">
                                            <i class="fas fa-clock me-1"></i>Pendiente
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($estudiante['todas_justificadas']): ?>
                                        <span class="badge justificado-badge ms-2" 
                                              data-bs-toggle="tooltip" 
                                              data-bs-placement="top"
                                              title="Todas las materias justificadas">
                                            <i class="fas fa-file-medical me-1"></i>Justificado
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?php echo $estudiante['username']; ?></span>
                            </td>
                            <td>
                                <?php
                                $badge_class = 'bg-secondary';
                                if (strpos($estudiante['estado'], 'Pendiente') !== false) {
                                    $badge_class = 'bg-secondary';
                                } elseif (strpos($estudiante['estado'], 'Asistió a todas') !== false) {
                                    $badge_class = $estudiante['tiene_novedad'] ? 'bg-warning' : 'bg-success';
                                } elseif (strpos($estudiante['estado'], 'Llegada tarde') !== false) {
                                    $badge_class = $estudiante['tiene_novedad'] ? 'bg-warning' : 'bg-info';
                                } elseif (strpos($estudiante['estado'], 'No asistió') !== false) {
                                    $badge_class = $estudiante['tiene_novedad'] ? 'bg-warning' : 'bg-danger';
                                } elseif (strpos($estudiante['estado'], 'Asistió parcialmente') !== false) {
                                    $badge_class = $estudiante['tiene_novedad'] ? 'bg-warning' : 'bg-primary';
                                }
                                ?>
                                <span class="badge estado-badge <?php echo $badge_class; ?>">
                                    <?php echo $estudiante['estado']; ?>
                                </span>
                                <?php if ($estudiante['contador_justificado'] > 0): ?>
                                    <br>
                                    <small class="text-muted">
                                        <?php echo $estudiante['contador_justificado']; ?> materia(s) justificada(s)
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($materias_reporte as $materia): ?>
                                        <?php
                                        $asistio = $estudiante['asistencia_materias'][$materia] ?? 'Pendiente';
                                        $materia_badge = 'bg-secondary';
                                        if ($asistio === 'Sí') $materia_badge = 'bg-success';
                                        elseif ($asistio === 'Justificado') $materia_badge = 'bg-warning';
                                        elseif ($asistio === 'Llegada Tarde') $materia_badge = 'bg-info';
                                        elseif ($asistio === 'No') $materia_badge = 'bg-danger';
                                        elseif ($asistio === 'Pendiente') $materia_badge = 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $materia_badge; ?>" 
                                              data-bs-toggle="tooltip" 
                                              title="<?php echo $materia; ?>">
                                            <?php echo substr($materia, 0, 3) . ': ' . $asistio; ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Inicializar tooltips
        document.addEventListener('DOMContentLoaded', function() {
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        // AUTO-SUBMIT cuando cambia la fecha
        document.querySelector('input[name="fecha"]').addEventListener('change', function() {
            this.form.submit();
        });

        // AUTO-SUBMIT cuando cambia el grado  
        document.querySelector('select[name="grado"]').addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>