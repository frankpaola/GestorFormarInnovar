<?php
// reportes_admin.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','orientador']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Determinar ciudad basada en sede
$ciudad = 'Fusagasugá';
if (strpos($sede_usuario, 'Girardot') !== false) {
    $ciudad = 'Girardot';
}

// Obtener filtros - FECHA VACÍA POR DEFECTO
$fecha = $_GET['fecha'] ?? '';
$tipo_novedad = $_GET['tipo_novedad'] ?? 'todos';
$grado = $_GET['grado'] ?? '';
$nombre_estudiante = $_GET['nombre_estudiante'] ?? '';

// Construir consulta
$where = ["n.sede = ?"];
$params = [$ciudad];

if ($tipo_novedad != 'todos') {
    $where[] = "n.tipo_novedad_id = ?";
    $params[] = $tipo_novedad;
}

if (!empty($grado)) {
    $where[] = "n.grado_estudiante = ?";
    $params[] = $grado;
}

// SOLO FILTRAR POR FECHA SI SE ESPECIFICA
if (!empty($fecha)) {
    $where[] = "n.fecha_novedad = ?";
    $params[] = $fecha;
}

if (!empty($nombre_estudiante)) {
    $where[] = "(e.nombre_completo LIKE ? OR e.username LIKE ?)";
    $params[] = "%$nombre_estudiante%";
    $params[] = "%$nombre_estudiante%";
}

$where_clause = implode(" AND ", $where);

// Obtener reportes
$sql = "SELECT n.*, 
        tn.nombre as tipo_novedad_nombre,
        e.nombre_completo as estudiante_nombre,
        e.username as estudiante_username
        FROM as_novedades n
        LEFT JOIN as_tipos_novedad tn ON n.tipo_novedad_id = tn.id
        LEFT JOIN gf_estudiantes e ON n.estudiante_id = e.id
        WHERE $where_clause
        ORDER BY n.fecha_novedad DESC, n.creado_en DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reportes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener tipos de novedad
$sql_tipos = "SELECT id, nombre FROM as_tipos_novedad WHERE activo = 1";
$stmt_tipos = $pdo->prepare($sql_tipos);
$stmt_tipos->execute();
$tipos_novedad = $stmt_tipos->fetchAll(PDO::FETCH_ASSOC);

// Obtener grados únicos de reportes
$sql_grados = "SELECT DISTINCT grado_estudiante FROM as_novedades WHERE sede = ? ORDER BY 
              CASE grado_estudiante
                WHEN 'Prejardín' THEN 1
                WHEN 'Jardín' THEN 2
                WHEN 'Transición' THEN 3
                WHEN 'Primero' THEN 4
                WHEN 'Segundo' THEN 5
                WHEN 'Tercero' THEN 6
                WHEN 'Cuarto' THEN 7
                WHEN 'Quinto' THEN 8
                WHEN 'Sexto' THEN 9
                WHEN 'Séptimo' THEN 10
                WHEN 'Octavo' THEN 11
                WHEN 'Noveno' THEN 12
                WHEN 'Décimo' THEN 13
                WHEN 'Undécimo' THEN 14
                ELSE 15
              END";
$stmt_grados = $pdo->prepare($sql_grados);
$stmt_grados->execute([$ciudad]);
$grados = $stmt_grados->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Justificaciones - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
            --success-color: #16a34a;
            --warning-color: #facc15;
            --danger-color: #dc2626;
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
        
        .badge-tipo {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        
        .badge-inasistencia { background-color: #ef4444 !important; }
        .badge-llegada { background-color: #f59e0b !important; }
        .badge-retiro { background-color: #8b5cf6 !important; }
        .badge-incapacidad { background-color: #10b981 !important; }
        .badge-otras { background-color: #6b7280 !important; }
        
        .small-text {
            font-size: 0.85rem;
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
                    <h2 class="mb-0 h4"><i class="fas fa-file-alt me-2"></i> Reportes de Justificaciones</h2>
                    <div class="mt-2">
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-map-marker-alt me-1"></i><?php echo $ciudad; ?>
                        </span>
                        <?php if (!empty($fecha)): ?>
                        <span class="badge bg-info text-white ms-2">
                            <i class="fas fa-calendar-day me-1"></i>
                            <?php echo date('d/m/Y', strtotime($fecha)); ?>
                        </span>
                        <?php else: ?>
                        <span class="badge bg-success text-white ms-2">
                            <i class="fas fa-calendar-alt me-1"></i>
                            Todas las fechas
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div>
                    <a href="dashboard.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Volver
                    </a>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filter-section">
            <h5 class="mb-3 text-primary h6"><i class="fas fa-filter me-2"></i>Filtros</h5>
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Fecha</label>
                    <input type="date" class="form-control" name="fecha" value="<?php echo $fecha; ?>">
                    <small class="text-muted">Dejar vacío para ver todas</small>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Tipo de Novedad</label>
                    <select class="form-select" name="tipo_novedad">
                        <option value="todos">Todos los tipos</option>
                        <?php foreach ($tipos_novedad as $tipo): ?>
                            <option value="<?php echo $tipo['id']; ?>" <?php echo $tipo_novedad == $tipo['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($tipo['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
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
                <div class="col-md-3">
                    <label class="form-label fw-bold">Estudiante</label>
                    <input type="text" class="form-control" name="nombre_estudiante" 
                           value="<?php echo htmlspecialchars($nombre_estudiante); ?>" 
                           placeholder="Buscar por nombre...">
                </div>
                <div class="col-md-4 mt-3">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search me-1"></i> Buscar
                    </button>
                </div>
                <div class="col-md-4 mt-3">
                    <a href="reportes_admin.php" class="btn btn-secondary w-100">
                        <i class="fas fa-redo me-1"></i> Limpiar filtros
                    </a>
                </div>
            </form>
        </div>

        <!-- Lista de Reportes -->
        <div class="table-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-primary mb-0">
                    <i class="fas fa-list me-2"></i>
                    Reportes de Justificaciones
                    <small class="text-muted">(<?php echo count($reportes); ?> registros)</small>
                </h5>
                
                <?php if (!empty($nombre_estudiante)): ?>
                    <div class="alert alert-info py-2 mb-0">
                        <i class="fas fa-info-circle me-2"></i>
                        Buscando por: <strong>"<?php echo htmlspecialchars($nombre_estudiante); ?>"</strong>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (empty($reportes)): ?>
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle me-2"></i>
                    No hay reportes de justificaciones para los filtros seleccionados.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="50">#</th>
                                <th>Estudiante</th>
                                <th>Grado</th>
                                <th>Tipo</th>
                                <th>Fecha</th>
                                <th>Acudiente</th>
                                <th>Teléfono</th>
                                <th width="100">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportes as $index => $reporte): 
                                // Determinar clase del badge según tipo de novedad
                                $badge_class = 'badge-secondary';
                                switch(strtolower($reporte['tipo_novedad_nombre'])) {
                                    case 'inasistencia': $badge_class = 'badge-inasistencia'; break;
                                    case 'llegada tarde': $badge_class = 'badge-llegada'; break;
                                    case 'retiro durante la jornada': $badge_class = 'badge-retiro'; break;
                                    case 'incapacidad': $badge_class = 'badge-incapacidad'; break;
                                    case 'otras': $badge_class = 'badge-otras'; break;
                                }
                            ?>
                            <tr class="estudiante-con-novedad">
                                <td class="fw-bold"><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php echo htmlspecialchars($reporte['estudiante_nombre']); ?>
                                    </div>
                                    <small class="text-muted">ID: <?php echo htmlspecialchars($reporte['estudiante_username']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($reporte['grado_estudiante']); ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-tipo <?php echo $badge_class; ?>">
                                        <?php echo htmlspecialchars($reporte['tipo_novedad_nombre']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($reporte['fecha_novedad'])); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($reporte['nombre_acudiente']); ?>
                                    <?php if ($reporte['id_acudiente']): ?>
                                        <div class="small-text text-muted">
                                            Doc: <?php echo htmlspecialchars($reporte['id_acudiente']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($reporte['telefono_acudiente']); ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                            onclick="mostrarDetallesReporte(<?php echo $reporte['id']; ?>)">
                                        <i class="fas fa-info-circle me-1"></i>Ver detalles
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal para detalles del reporte -->
    <div class="modal fade" id="modalDetalles" tabindex="-1" aria-labelledby="modalDetallesLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="modalDetallesLabel">
                        <i class="fas fa-exclamation-circle me-2"></i>Detalles del Reporte
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detallesReporte">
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
// Función para mostrar detalles del reporte
function mostrarDetallesReporte(reporteId) {
    fetch(`obtener_detalles_reporte.php?id=${reporteId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const reporte = data.reporte;
                
                // Formatear fechas
                let fechaNovedad = 'No disponible';
                if (reporte.fecha_novedad) {
                    const fecha = new Date(reporte.fecha_novedad);
                    fechaNovedad = fecha.toLocaleDateString('es-ES', {
                        weekday: 'long',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    });
                }
                
                let fechaReporte = 'No disponible';
                if (reporte.creado_en) {
                    const fecha = new Date(reporte.creado_en);
                    fechaReporte = fecha.toLocaleDateString('es-ES', {
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                }
                
                // Formatear horas CORRECTAMENTE - usar solo la hora de la base de datos
                let hora_ingreso = '';
                let hora_salida = '';
                
                if (reporte.hora_ingreso) {
                    // La hora ya viene en formato HH:MM:SS, solo extraer HH:MM
                    hora_ingreso = reporte.hora_ingreso.substring(0, 5);
                }
                
                if (reporte.hora_salida) {
                    // La hora ya viene en formato HH:MM:SS, solo extraer HH:MM
                    hora_salida = reporte.hora_salida.substring(0, 5);
                }
                
                // Determinar color del badge según tipo
                let badgeClass = 'bg-secondary';
                let tipoNombre = reporte.tipo_novedad_nombre || 'Desconocido';
                switch(tipoNombre.toLowerCase()) {
                    case 'inasistencia': badgeClass = 'bg-danger'; break;
                    case 'llegada tarde': badgeClass = 'bg-warning'; break;
                    case 'retiro durante la jornada': badgeClass = 'bg-purple'; break;
                    case 'incapacidad': badgeClass = 'bg-success'; break;
                    case 'otras': badgeClass = 'bg-secondary'; break;
                }
                
                // Construir contenido del modal
                let contenido = `
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <strong>Estudiante:</strong><br>
                                ${reporte.estudiante_nombre}
                                <div class="mt-1">
                                    <small class="text-muted">ID: ${reporte.estudiante_username}</small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Grado:</strong><br>
                                <span class="badge bg-secondary">${reporte.grado_estudiante || 'N/A'}</span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Acudiente:</strong><br>
                                ${reporte.nombre_acudiente || 'No especificado'}
                                ${reporte.id_acudiente ? `<div class="mt-1"><small class="text-muted">Documento: ${reporte.id_acudiente}</small></div>` : ''}
                            </div>
                            
                            <div class="mb-3">
                                <strong>Teléfono:</strong><br>
                                <i class="fas fa-phone text-primary"></i> ${reporte.telefono_acudiente || 'No especificado'}
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <strong>Tipo de Novedad:</strong><br>
                                <span class="badge ${badgeClass}">${tipoNombre}</span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Fecha para aplicar la novedad:</strong><br>
                                ${fechaNovedad}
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
                            
                            ${reporte.persona_recoge ? `
                                <div class="mb-3">
                                    <strong>Persona que Recoge:</strong><br>
                                    ${reporte.persona_recoge}
                                    ${reporte.id_persona_recoge ? `<div class="mt-1"><small class="text-muted">Documento: ${reporte.id_persona_recoge}</small></div>` : ''}
                                </div>
                            ` : ''}
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-12">
                            <div class="mb-3">
                                <strong>Mensaje o Razón:</strong><br>
                                <div class="border rounded p-3 bg-light mt-2">
                                    ${reporte.mensaje ? reporte.mensaje.replace(/\n/g, '<br>') : '<em class="text-muted">Sin mensaje adicional</em>'}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <strong>Código de Novedad:</strong><br>
                                <code class="text-primary">${reporte.codigo_novedad}</code>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Fecha de Reporte:</strong><br>
                                ${fechaReporte}
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            ${reporte.anexo_novedad ? `
                                <div class="mb-3">
                                    <strong>Anexo Adjunto:</strong><br>
                                    <a href="descargar_archivo.php?archivo=${reporte.anexo_novedad}" 
                                       class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="fas fa-download me-1"></i>Descargar archivo
                                    </a>
                                </div>
                            ` : ''}
                            
                            <div class="mb-3">
                                <strong>Aceptaciones:</strong><br>
                                <div class="mt-2">
                                    <span class="badge ${reporte.acepto_condiciones ? 'bg-success' : 'bg-secondary'} me-2">
                                        ${reporte.acepto_condiciones ? '✓ Condiciones Aceptadas' : 'Condiciones'}
                                    </span>
                                    <span class="badge ${reporte.acepto_habeas_data ? 'bg-success' : 'bg-secondary'}">
                                        ${reporte.acepto_habeas_data ? '✓ Habeas Data Aceptado' : 'Habeas Data'}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                document.getElementById('detallesReporte').innerHTML = contenido;
                
                const modal = new bootstrap.Modal(document.getElementById('modalDetalles'));
                modal.show();
            } else {
                alert('Error al cargar los detalles del reporte');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al cargar los detalles del reporte');
        });
}

        // AUTO-SUBMIT cuando cambia la fecha
        document.querySelector('input[name="fecha"]').addEventListener('change', function() {
            this.form.submit();
        });

        // AUTO-SUBMIT cuando cambia el tipo  
        document.querySelector('select[name="tipo_novedad"]').addEventListener('change', function() {
            this.form.submit();
        });

        // AUTO-SUBMIT cuando cambia el grado
        document.querySelector('select[name="grado"]').addEventListener('change', function() {
            this.form.submit();
        });

        // Buscar al presionar Enter en el campo de estudiante
        document.querySelector('input[name="nombre_estudiante"]').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.form.submit();
            }
        });

        // Agregar clase CSS para badge morado si no existe
        if (!document.querySelector('style[data-badge-purple]')) {
            const style = document.createElement('style');
            style.setAttribute('data-badge-purple', 'true');
            style.textContent = `
                .bg-purple { background-color: #8b5cf6 !important; }
            `;
            document.head.appendChild(style);
        }
    </script>
</body>
</html>