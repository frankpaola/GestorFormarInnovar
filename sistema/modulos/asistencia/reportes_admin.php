<?php
// reportes_admin.php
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

// Obtener filtros
$fecha = $_GET['fecha'] ?? date('Y-m-d');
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
        ORDER BY n.creado_en DESC";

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
                            <?php foreach ($reportes as $index => $reporte): ?>
                            <tr class="estudiante-con-novedad">
                                <td class="fw-bold"><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php echo htmlspecialchars($reporte['estudiante_nombre']); ?>
                                        <span class="badge novedad-badge ms-2">
                                            <i class="fas fa-exclamation-circle me-1"></i>
                                            <?php echo htmlspecialchars($reporte['tipo_novedad_nombre']); ?>
                                        </span>
                                    </div>
                                    <small class="text-muted"><?php echo htmlspecialchars($reporte['estudiante_username']); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($reporte['grado_estudiante']); ?></span>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($reporte['tipo_novedad_nombre']); ?>
                                </td>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($reporte['fecha_novedad'])); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($reporte['nombre_acudiente']); ?>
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

    <!-- Modal para detalles del reporte - Mismo estilo que seguimiento_asistencia.php -->
    <div class="modal fade" id="modalDetalles" tabindex="-1" aria-labelledby="modalDetallesLabel" aria-hidden="true">
        <div class="modal-dialog">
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
                        
                        // Formatear la fecha
                        let fechaNovedad = 'No disponible';
                        if (reporte.fecha_novedad) {
                            const fecha = new Date(reporte.fecha_novedad);
                            fechaNovedad = fecha.toLocaleDateString('es-ES', {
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
                        
                        let contenido = `
                            <div class="mb-3">
                                <strong>Estudiante:</strong><br>
                                ${reporte.estudiante_nombre}
                                <small class="text-muted d-block">${reporte.estudiante_username}</small>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Grado:</strong><br>
                                <span class="badge bg-secondary">${reporte.grado_estudiante || 'N/A'}</span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Tipo de Novedad:</strong><br>
                                <span class="badge bg-warning">${reporte.tipo_novedad_nombre}</span>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Fecha de Novedad:</strong><br>
                                ${fechaNovedad}
                            </div>
                            
                            <div class="mb-3">
                                <strong>Acudiente:</strong><br>
                                ${reporte.nombre_acudiente || 'No especificado'}
                            </div>
                            
                            <div class="mb-3">
                                <strong>Teléfono:</strong><br>
                                ${reporte.telefono_acudiente || 'No especificado'}
                            </div>
                            
                            <div class="mb-3">
                                <strong>Mensaje:</strong><br>
                                <div class="alert alert-light border">${reporte.mensaje || 'Sin mensaje'}</div>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Código de Novedad:</strong><br>
                                <code>${reporte.codigo_novedad}</code>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Fecha de Reporte:</strong><br>
                                ${fechaReporte}
                            </div>
                        `;
                        
                        // Agregar archivo adjunto si existe
                        if (reporte.archivo_adjunto) {
                            const extension = reporte.archivo_adjunto.split('.').pop().toLowerCase();
                            const esImagen = ['jpg', 'jpeg', 'png', 'gif'].includes(extension);
                            
                            contenido += `
                                <div class="mb-3">
                                    <strong>Archivo Adjunto:</strong><br>
                            `;
                            
                            if (esImagen) {
                                contenido += `
                                    <img src="descargar_archivo.php?archivo=${reporte.archivo_adjunto}&vista=1" 
                                         class="img-fluid mt-2 border rounded" 
                                         style="max-height: 300px;"
                                         alt="Documento adjunto">
                                    <br>
                                    <a href="descargar_archivo.php?archivo=${reporte.archivo_adjunto}" 
                                       class="btn btn-sm btn-outline-primary mt-2">
                                        <i class="fas fa-download me-1"></i>Descargar
                                    </a>
                                `;
                            } else {
                                contenido += `
                                    <div class="alert alert-info">
                                        <i class="fas fa-file me-2"></i>Archivo adjunto disponible
                                    </div>
                                    <a href="descargar_archivo.php?archivo=${reporte.archivo_adjunto}" 
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-download me-1"></i>Descargar archivo
                                    </a>
                                `;
                            }
                            
                            contenido += `
                                </div>
                            `;
                        }
                        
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
    </script>
</body>
</html>