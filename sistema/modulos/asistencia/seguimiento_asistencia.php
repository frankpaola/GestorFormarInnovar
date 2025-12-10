<?php
// seguimiento_asistencia.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria','docente','director_grado']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Determinar ciudad basada en sede
$ciudad = 'Fusagasugá';
if (strpos($sede_usuario, 'Girardot') !== false) {
    $ciudad = 'Girardot';
}

// Procesar guardado de asistencia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_asistencia'])) {
    try {
        $fecha = $_POST['fecha'];
        $grado = $_POST['grado'];
        $materia = $_POST['materia'];
        $dia_semana = $_POST['dia_semana'];
        
        // Eliminar asistencia previa para esta fecha y materia
        $sql_delete = "DELETE a FROM as_asistencia a 
                      WHERE a.fecha = ? AND a.materia = ? AND a.ciudad = ?";
        $stmt_delete = $pdo->prepare($sql_delete);
        $stmt_delete->execute([$fecha, $materia, $ciudad]);
        
        // Insertar nueva asistencia (solo si no está vacío o "Pendiente")
        if (isset($_POST['asistencia'])) {
            foreach ($_POST['asistencia'] as $estudiante_id => $asistio) {
                // Solo guardar si no está vacío o "Pendiente"
                if ($asistio !== '' && $asistio !== 'Pendiente') {
                    $observaciones = $_POST['observaciones'][$estudiante_id] ?? '';
                    
                    $sql_insert = "INSERT INTO as_asistencia (estudiante_id, materia, fecha, asistio, observaciones, profesor_id, ciudad) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $stmt_insert = $pdo->prepare($sql_insert);
                    $stmt_insert->execute([$estudiante_id, $materia, $fecha, $asistio, $observaciones, $usuario_id, $ciudad]);
                }
            }
        }
        
        $_SESSION['mensaje_exito'] = "Asistencia guardada correctamente para $materia";
        header("Location: " . $_SERVER['PHP_SELF'] . "?" . $_SERVER['QUERY_STRING']);
        exit;
        
    } catch (Exception $e) {
        $_SESSION['mensaje_error'] = "Error al guardar la asistencia: " . $e->getMessage();
    }
}

// Obtener parámetros
$fecha_seleccionada = $_GET['fecha'] ?? $_POST['fecha'] ?? date('Y-m-d');
$grado_seleccionado = $_GET['grado'] ?? $_POST['grado'] ?? 'Noveno';
$materia_seleccionada = $_GET['materia'] ?? $_POST['materia'] ?? '';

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

// Obtener materias del día seleccionado (solo si no es fin de semana)
$materias_dia = [];
if (!$es_fin_de_semana) {
    $sql_materias = "SELECT materia, orden FROM as_horarios 
                    WHERE grado = ? AND dia_semana = ? AND ciudad = ? 
                    ORDER BY orden";
    $stmt_materias = $pdo->prepare($sql_materias);
    $stmt_materias->execute([$grado_seleccionado, $dia_semana_espanol, $ciudad]);
    $materias_dia = $stmt_materias->fetchAll(PDO::FETCH_ASSOC);
}

// Si no se ha seleccionado materia y hay materias disponibles, usar la primera
if (!$materia_seleccionada && count($materias_dia) > 0) {
    $materia_seleccionada = $materias_dia[0]['materia'];
}

// Obtener estudiantes del grado seleccionado con novedades
$estudiantes = [];
if (!$es_fin_de_semana && $materia_seleccionada) {
    $sql_estudiantes = "SELECT e.id, e.nombre_completo, e.username,
                       IFNULL(a.asistio, 'Pendiente') as estado_asistencia,
                       a.observaciones,
                       n.tipo_novedad_id,
                       tn.nombre as tipo_novedad,
                       n.mensaje as mensaje_novedad,
                       n.anexo_novedad,  -- CAMBIADO: archivo_adjunto -> anexo_novedad
                       n.nombre_acudiente,
                       n.telefono_acudiente,
                       n.id_acudiente,  -- AGREGADO: Nuevo campo
                       n.hora_ingreso,  -- AGREGADO: Nuevo campo
                       n.hora_salida,   -- AGREGADO: Nuevo campo
                       n.persona_recoge, -- AGREGADO: Nuevo campo
                       n.id_persona_recoge, -- AGREGADO: Nuevo campo
                       n.creado_en as fecha_novedad
                       FROM gf_estudiantes e 
                       INNER JOIN gf_inscripciones i ON e.id = i.estudiante_id 
                       INNER JOIN gf_cursos c ON i.curso_id = c.id 
                       LEFT JOIN as_asistencia a ON e.id = a.estudiante_id 
                           AND a.materia = ? 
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
    $stmt_estudiantes = $pdo->prepare($sql_estudiantes);
    $stmt_estudiantes->execute([
        $materia_seleccionada, 
        $fecha_seleccionada, 
        $ciudad,
        $fecha_seleccionada, // Para novedades
        $ciudad,             // Para novedades
        $grado_seleccionado, 
        $ciudad,
        $ciudad
    ]);
    $estudiantes = $stmt_estudiantes->fetchAll(PDO::FETCH_ASSOC);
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
    'Décimo', 'Undécimo'
];

$grados = array_values(array_filter($orden_grados, function($grado) use ($grados_todos) {
    return in_array($grado, $grados_todos);
}));

// Mostrar mensajes
$mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
$mensaje_error = $_SESSION['mensaje_error'] ?? '';
unset($_SESSION['mensaje_exito'], $_SESSION['mensaje_error']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulo de Asistencia - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
            --success-color: #16a34a;
            --warning-color: #facc15;
            --danger-color: #dc2626;
            --neutral-color: #94a3b8;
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

        .materia-card {
            background: white;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 0.5rem;
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .materia-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .materia-card.active {
            border-color: var(--primary-color);
            background-color: #f0f7ff;
        }

        .estado-asistencia {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 8px;
            border: 2px solid white;
        }

        .estado-si { background-color: var(--success-color); }
        .estado-no { background-color: var(--danger-color); }
        .estado-justificado { background-color: var(--warning-color); }
        .estado-pendiente { 
            background-color: var(--neutral-color); 
            border: 2px dashed #64748b;
        }

        .btn-guardar {
            background-color: var(--success-color);
            border: none;
            color: white;
            font-weight: 600;
        }

        .btn-guardar:hover {
            background-color: #15803d;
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

        .estudiante-con-novedad:hover {
            background-color: #fef3cd !important;
        }

        .contador-asistencia {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .contador-item {
            padding: 8px 15px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .contador-pendientes {
            background-color: #f1f5f9;
            color: #475569;
        }
        
        .contador-presentes {
            background-color: #dcfce7;
            color: #166534;
        }
        
        .contador-ausentes {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .contador-justificados {
            background-color: #fef9c3;
            color: #854d0e;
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
            <h2 class="mb-0 h4"><i class="fas fa-clipboard-check me-2"></i> Módulo de Asistencia</h2>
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
            <a href="dashboard.php" class="btn btn-light btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
            <a href="reporte_diario.php?fecha=<?php echo $fecha_seleccionada; ?>&grado=<?php echo $grado_seleccionado; ?>" 
               class="btn btn-info btn-sm ms-2">
                <i class="fas fa-chart-bar me-1"></i> Reporte del Día
            </a>
        </div>
    </div>
</div>

        <?php if ($mensaje_exito): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $mensaje_exito; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($mensaje_error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $mensaje_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="filter-section">
            <h5 class="mb-3 text-primary h6"><i class="fas fa-filter me-2"></i>Filtros de Asistencia</h5>
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Fecha</label>
                    <input type="date" class="form-control" name="fecha" value="<?php echo $fecha_seleccionada; ?>" required>
                </div>
                <div class="col-md-3">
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
                    <label class="form-label fw-bold">Materia</label>
                    <select class="form-select" name="materia" required>
                        <?php if ($es_fin_de_semana): ?>
                            <option value="">No hay materias - Fin de semana</option>
                        <?php elseif (empty($materias_dia)): ?>
                            <option value="">No hay materias para <?php echo $grado_seleccionado; ?> los <?php echo $dia_semana_espanol; ?>s</option>
                        <?php else: ?>
                            <?php foreach ($materias_dia as $materia): ?>
                                <option value="<?php echo $materia['materia']; ?>" <?php echo $materia_seleccionada == $materia['materia'] ? 'selected' : ''; ?>>
                                    <?php echo $materia['orden']; ?>. <?php echo $materia['materia']; ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i> Buscar
                    </button>
                </div>
            </form>
        </div>

        <!-- Materias del Día -->
        <?php if (!$es_fin_de_semana): ?>
        <div class="filter-section">
            <h5 class="mb-3 text-primary h6"><i class="fas fa-book me-2"></i>Materias del Día - <?php echo $dia_semana_espanol; ?></h5>
            
            <?php if (empty($materias_dia)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    No hay materias programadas para <?php echo $grado_seleccionado; ?> los <?php echo $dia_semana_espanol; ?>s.
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($materias_dia as $materia): ?>
                        <div class="col-md-4 mb-2">
                            <div class="materia-card <?php echo $materia_seleccionada == $materia['materia'] ? 'active' : ''; ?>"
                                 onclick="seleccionarMateria('<?php echo $materia['materia']; ?>')">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-primary me-2"><?php echo $materia['orden']; ?></span>
                                        <strong><?php echo $materia['materia']; ?></strong>
                                    </div>
                                    <i class="fas fa-chevron-right text-muted"></i>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Formulario de Asistencia -->
        <?php if ($materia_seleccionada && !$es_fin_de_semana): 
            // Contadores para mostrar estadísticas
            $contadores = [
                'Pendiente' => 0,
                'Sí' => 0,
                'No' => 0,
                'Justificado' => 0
            ];
            
            foreach ($estudiantes as $estudiante) {
                $estado = $estudiante['estado_asistencia'];
                if (isset($contadores[$estado])) {
                    $contadores[$estado]++;
                } else {
                    $contadores['Pendiente']++;
                }
            }
        ?>
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-primary mb-0">
                    <i class="fas fa-users me-2"></i>
                    Asistencia: <?php echo $materia_seleccionada; ?>
                    <small class="text-muted">(<?php echo count($estudiantes); ?> estudiantes)</small>
                </h5>
                <div>
                    <button type="button" class="btn btn-success btn-sm me-2" onclick="marcarTodos('Sí')">
                        <i class="fas fa-check me-1"></i> Marcar Todos Presentes
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm" onclick="marcarTodos('Pendiente')">
                        <i class="fas fa-undo me-1"></i> Limpiar Todos
                    </button>
                </div>
            </div>

            <!-- Contadores de estado -->
            <div class="contador-asistencia">
                <div class="contador-item contador-pendientes">
                    <i class="fas fa-clock me-1"></i>
                    Pendientes: <?php echo $contadores['Pendiente']; ?>
                </div>
                <div class="contador-item contador-presentes">
                    <i class="fas fa-check-circle me-1"></i>
                    Presentes: <?php echo $contadores['Sí']; ?>
                </div>
                <div class="contador-item contador-ausentes">
                    <i class="fas fa-times-circle me-1"></i>
                    Ausentes: <?php echo $contadores['No']; ?>
                </div>
                <div class="contador-item contador-justificados">
                    <i class="fas fa-file-medical me-1"></i>
                    Justificados: <?php echo $contadores['Justificado']; ?>
                </div>
            </div>

            <form method="POST" id="formAsistencia">
                <input type="hidden" name="guardar_asistencia" value="1">
                <input type="hidden" name="fecha" value="<?php echo $fecha_seleccionada; ?>">
                <input type="hidden" name="grado" value="<?php echo $grado_seleccionado; ?>">
                <input type="hidden" name="materia" value="<?php echo $materia_seleccionada; ?>">
                <input type="hidden" name="dia_semana" value="<?php echo $dia_semana_espanol; ?>">
                
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="50">#</th>
                                <th>Estudiante</th>
                                <th>Username</th>
                                <th width="140">Asistencia</th>
                                <th>Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estudiantes as $index => $estudiante): 
                                // Determinar valor por defecto
                                if ($estudiante['tipo_novedad']) {
                                    $valor_por_defecto = 'Justificado';
                                } else {
                                    $valor_por_defecto = $estudiante['estado_asistencia'] === '' ? 'Pendiente' : $estudiante['estado_asistencia'];
                                }
                            ?>
                            <tr class="<?php echo $estudiante['tipo_novedad'] ? 'estudiante-con-novedad' : ''; ?>">
                                <td class="fw-bold"><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <span class="estado-asistencia estado-<?php echo strtolower($valor_por_defecto[0] ?? 'p'); ?>"></span>
                                        <?php echo htmlspecialchars($estudiante['nombre_completo']); ?>
                                        <?php if ($estudiante['tipo_novedad']): ?>
                                            <span class="badge novedad-badge ms-2" 
                                                  data-bs-toggle="tooltip" 
                                                  data-bs-placement="top"
                                                  title="Novedad: <?php echo htmlspecialchars($estudiante['tipo_novedad']); ?>">
                                                <i class="fas fa-exclamation-circle me-1"></i>Novedad
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $estudiante['username']; ?></span>
                                </td>
                                <td>
                                    <select class="form-select form-select-sm" name="asistencia[<?php echo $estudiante['id']; ?>]"
                                            onchange="actualizarEstado(this, <?php echo $estudiante['id']; ?>)">
                                        <option value="Pendiente" <?php echo $valor_por_defecto == 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                        <option value="Sí" <?php echo $valor_por_defecto == 'Sí' ? 'selected' : ''; ?>>Sí - Presente</option>
                                        <option value="No" <?php echo $valor_por_defecto == 'No' ? 'selected' : ''; ?>>No - Ausente</option>
                                        <option value="Justificado" <?php echo $valor_por_defecto == 'Justificado' ? 'selected' : ''; ?>>Justificado</option>
                                    </select>
                                    <?php if ($estudiante['tipo_novedad']): ?>
                                        <small class="text-muted d-block">Tiene novedad registrada</small>
                                    <?php endif; ?>
                                </td>
<td>
    <input type="text" class="form-control form-control-sm" 
           name="observaciones[<?php echo $estudiante['id']; ?>]"
           placeholder="Observaciones..."
           value="<?php 
               if ($estudiante['tipo_novedad']) {
                   $obs = 'NOVEDAD: ' . htmlspecialchars($estudiante['tipo_novedad']);
                   if ($estudiante['mensaje_novedad']) {
                       $obs .= ' - ' . htmlspecialchars($estudiante['mensaje_novedad']);
                   }
                   if ($estudiante['nombre_acudiente']) {
                       $obs .= ' (Acudiente: ' . htmlspecialchars($estudiante['nombre_acudiente']);
                       if ($estudiante['id_acudiente']) {
                           $obs .= ' - Doc: ' . htmlspecialchars($estudiante['id_acudiente']);
                       }
                       if ($estudiante['telefono_acudiente']) {
                           $obs .= ' - Tel: ' . htmlspecialchars($estudiante['telefono_acudiente']);
                       }
                       $obs .= ')';
                   }
                   
                   // Agregar información de horas si existen
                   if ($estudiante['hora_ingreso']) {
                       $hora = substr($estudiante['hora_ingreso'], 0, 5);
                       $obs .= ' | Hora ingreso: ' . $hora;
                   }
                   if ($estudiante['hora_salida']) {
                       $hora = substr($estudiante['hora_salida'], 0, 5);
                       $obs .= ' | Hora salida: ' . $hora;
                   }
                   if ($estudiante['persona_recoge']) {
                       $obs .= ' | Recoge: ' . htmlspecialchars($estudiante['persona_recoge']);
                       if ($estudiante['id_persona_recoge']) {
                           $obs .= ' (Doc: ' . htmlspecialchars($estudiante['id_persona_recoge']) . ')';
                       }
                   }
                   
                   echo $obs;
               } else {
                   echo htmlspecialchars($estudiante['observaciones'] ?? '');
               }
           ?>"
           <?php echo $estudiante['tipo_novedad'] ? 'readonly' : ''; ?>>
    
    <?php if ($estudiante['tipo_novedad']): ?>
        <!-- Botón para ver detalles de la novedad -->
        <button type="button" class="btn btn-sm btn-outline-info mt-1" 
                onclick="mostrarDetallesNovedad(<?php echo $estudiante['id']; ?>)">
            <i class="fas fa-info-circle me-1"></i>Ver detalles
        </button>
    <?php endif; ?>
</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-guardar">
                        <i class="fas fa-save me-1"></i> Guardar Asistencia
                    </button>
                    <small class="d-block text-muted mt-1">
                        <i class="fas fa-info-circle me-1"></i>
                        Nota: Los estudiantes marcados como "Pendiente" no se guardarán en la base de datos.
                    </small>
                </div>
            </form>
        </div>
        <?php elseif ($es_fin_de_semana): ?>
        <div class="alert alert-warning text-center">
            <i class="fas fa-calendar-times fa-2x mb-3"></i>
            <h5>No se puede tomar asistencia los fines de semana</h5>
            <p class="mb-0">Por favor selecciona una fecha entre lunes y viernes.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal para detalles de novedad -->
    <div class="modal fade" id="modalNovedad" tabindex="-1" aria-labelledby="modalNovedadLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="modalNovedadLabel">
                        <i class="fas fa-exclamation-circle me-2"></i>Detalles de Novedad
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detallesNovedad">
                    <!-- Los detalles se cargarán aquí -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function seleccionarMateria(materia) {
            const url = new URL(window.location);
            url.searchParams.set('materia', materia);
            window.location.href = url.toString();
        }

        function marcarTodos(estado) {
            document.querySelectorAll('select[name^="asistencia"]').forEach(select => {
                select.value = estado;
                const estudianteId = select.name.match(/\d+/)[0];
                actualizarEstado(select, estudianteId);
            });
            
            // Actualizar contadores visualmente
            actualizarContadores();
        }

        function actualizarEstado(select, estudianteId) {
            const row = select.closest('tr');
            const estadoDiv = row.querySelector('.estado-asistencia');
            
            // Remover clases anteriores
            estadoDiv.className = 'estado-asistencia';
            
            // Agregar nueva clase según el estado
            const estado = select.value;
            
            if (estado === 'Pendiente') {
                estadoDiv.classList.add('estado-pendiente');
            } else if (estado === 'Sí') {
                estadoDiv.classList.add('estado-si');
            } else if (estado === 'No') {
                estadoDiv.classList.add('estado-no');
            } else if (estado === 'Justificado') {
                estadoDiv.classList.add('estado-justificado');
            }
            
            // Actualizar contadores
            actualizarContadores();
        }

        function actualizarContadores() {
            const contadores = {
                'Pendiente': 0,
                'Sí': 0,
                'No': 0,
                'Justificado': 0
            };
            
            document.querySelectorAll('select[name^="asistencia"]').forEach(select => {
                const estado = select.value;
                if (contadores.hasOwnProperty(estado)) {
                    contadores[estado]++;
                }
            });
            
            // Actualizar visualmente los contadores (opcional)
            const elementos = document.querySelectorAll('.contador-item');
            elementos.forEach(el => {
                const texto = el.textContent;
                if (texto.includes('Pendientes')) {
                    el.innerHTML = `<i class="fas fa-clock me-1"></i> Pendientes: ${contadores['Pendiente']}`;
                } else if (texto.includes('Presentes')) {
                    el.innerHTML = `<i class="fas fa-check-circle me-1"></i> Presentes: ${contadores['Sí']}`;
                } else if (texto.includes('Ausentes')) {
                    el.innerHTML = `<i class="fas fa-times-circle me-1"></i> Ausentes: ${contadores['No']}`;
                } else if (texto.includes('Justificados')) {
                    el.innerHTML = `<i class="fas fa-file-medical me-1"></i> Justificados: ${contadores['Justificado']}`;
                }
            });
        }

// Función para mostrar detalles de novedad
function mostrarDetallesNovedad(estudianteId) {
    const estudiantes = <?php echo json_encode($estudiantes); ?>;
    const estudiante = estudiantes.find(e => e.id == estudianteId);
    
    if (estudiante && estudiante.tipo_novedad) {
        let fechaNovedad = 'No disponible';
        if (estudiante.fecha_novedad) {
            const fecha = new Date(estudiante.fecha_novedad);
            fechaNovedad = fecha.toLocaleDateString('es-ES', {
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }
        
        // Formatear horas si existen
        let hora_ingreso = '';
        let hora_salida = '';
        
        if (estudiante.hora_ingreso) {
            hora_ingreso = estudiante.hora_ingreso.substring(0, 5);
        }
        
        if (estudiante.hora_salida) {
            hora_salida = estudiante.hora_salida.substring(0, 5);
        }
        
        let contenido = `
            <div class="mb-3">
                <strong>Tipo de Novedad:</strong>
                <span class="badge bg-warning">${estudiante.tipo_novedad}</span>
            </div>
            
            <div class="mb-3">
                <strong>Fecha de Reporte:</strong><br>
                ${fechaNovedad}
            </div>
            
            <div class="mb-3">
                <strong>Acudiente:</strong><br>
                ${estudiante.nombre_acudiente || 'No especificado'}
                ${estudiante.id_acudiente ? `<div class="mt-1"><small class="text-muted">Documento: ${estudiante.id_acudiente}</small></div>` : ''}
            </div>
            
            <div class="mb-3">
                <strong>Teléfono:</strong><br>
                ${estudiante.telefono_acudiente || 'No especificado'}
            </div>
            
            ${hora_ingreso ? `
                <div class="mb-3">
                    <strong>Hora de Ingreso:</strong><br>
                    <span class="badge bg-info">${hora_ingreso}</span>
                </div>
            ` : ''}
            
            ${hora_salida ? `
                <div class="mb-3">
                    <strong>Hora de Salida:</strong><br>
                    <span class="badge bg-warning">${hora_salida}</span>
                </div>
            ` : ''}
            
            ${estudiante.persona_recoge ? `
                <div class="mb-3">
                    <strong>Persona que Recoge:</strong><br>
                    ${estudiante.persona_recoge}
                    ${estudiante.id_persona_recoge ? `<div class="mt-1"><small class="text-muted">Documento: ${estudiante.id_persona_recoge}</small></div>` : ''}
                </div>
            ` : ''}
        `;
        
        if (estudiante.mensaje_novedad) {
            contenido += `
                <div class="mb-3">
                    <strong>Mensaje:</strong><br>
                    <div class="border rounded p-3 bg-light mt-2">
                        ${estudiante.mensaje_novedad.replace(/\n/g, '<br>')}
                    </div>
                </div>
            `;
        }
        
        // CAMBIADO: archivo_adjunto -> anexo_novedad
        if (estudiante.anexo_novedad) {
            const extension = estudiante.anexo_novedad.split('.').pop().toLowerCase();
            const esImagen = ['jpg', 'jpeg', 'png', 'gif'].includes(extension);
            
            if (esImagen) {
                contenido += `
                    <div class="mb-3">
                        <strong>Imagen Adjunta:</strong><br>
                        <img src="descargar_archivo.php?archivo=${estudiante.anexo_novedad}&vista=1" 
                             class="img-fluid mt-2 border rounded" 
                             style="max-height: 300px;"
                             alt="Documento médico">
                        <br>
                        <a href="descargar_archivo.php?archivo=${estudiante.anexo_novedad}" 
                           class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fas fa-download me-1"></i>Descargar
                        </a>
                    </div>
                `;
            } else {
                contenido += `
                    <div class="mb-3">
                        <strong>Archivo Adjunto:</strong><br>
                        <a href="descargar_archivo.php?archivo=${estudiante.anexo_novedad}" 
                           class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-download me-1"></i>Descargar archivo
                        </a>
                    </div>
                `;
            }
        }
        
        document.getElementById('detallesNovedad').innerHTML = contenido;
        
        const modal = new bootstrap.Modal(document.getElementById('modalNovedad'));
        modal.show();
    }
}

        // Inicializar estados al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('select[name^="asistencia"]').forEach(select => {
                const estudianteId = select.name.match(/\d+/)[0];
                actualizarEstado(select, estudianteId);
            });

            // Inicializar tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        // Prevenir envío accidental del formulario
        let formularioEnviado = false;
        document.getElementById('formAsistencia')?.addEventListener('submit', function(e) {
            if (formularioEnviado) {
                e.preventDefault();
                return;
            }
            
            // Confirmar si hay pendientes
            const pendientes = Array.from(document.querySelectorAll('select[name^="asistencia"]'))
                .filter(select => select.value === 'Pendiente').length;
            
            if (pendientes > 0) {
                if (!confirm(`Hay ${pendientes} estudiantes marcados como "Pendiente". ¿Deseas guardar de todos modos?`)) {
                    e.preventDefault();
                    return;
                }
            }
            
            formularioEnviado = true;
            this.querySelector('button[type="submit"]').innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Guardando...';
            this.querySelector('button[type="submit"]').disabled = true;
        });

        // AUTO-SUBMIT cuando cambia la fecha
        document.querySelector('input[name="fecha"]')?.addEventListener('change', function() {
            this.form.submit();
        });

        // AUTO-SUBMIT cuando cambia el grado  
        document.querySelector('select[name="grado"]')?.addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>