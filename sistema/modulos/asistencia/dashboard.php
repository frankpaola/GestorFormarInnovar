<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria','docente','director_grado','orientador']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Determinar ciudad basada en sede
$ciudad = 'Fusagasugá';
if (strpos($sede_usuario, 'Girardot') !== false) {
    $ciudad = 'Girardot';
}

// Obtener últimos reportes para admin (NO para docentes)
$ultimos_reportes = [];
if (in_array($rol, ['superusuario', 'coordinador', 'rectoria', 'gerencia', 'secretaria'])) {
    $sql_ultimos = "SELECT n.*, e.nombre_completo as estudiante_nombre, tn.nombre as tipo_novedad
                    FROM as_novedades n
                    LEFT JOIN gf_estudiantes e ON n.estudiante_id = e.id
                    LEFT JOIN as_tipos_novedad tn ON n.tipo_novedad_id = tn.id
                    WHERE n.sede = ?
                    ORDER BY n.creado_en DESC
                    LIMIT 5";
    $stmt_ultimos = $pdo->prepare($sql_ultimos);
    $stmt_ultimos->execute([$ciudad]);
    $ultimos_reportes = $stmt_ultimos->fetchAll(PDO::FETCH_ASSOC);
}

// Determinar layout según rol
$es_docente = ($rol == 'docente');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Asistencia - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4cc9f0;
            --dark-color: #2b2d42;
            --light-color: #f8f9fa;
            --success-color: #4caf50;
            --info-color: #2196f3;
            --warning-color: #ff9800;
            --danger-color: #f44336;
            --purple-color: #9c27b0;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .dashboard-header {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        }
        
        .card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-top: 4px solid var(--primary-color);
            height: 100%;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .card-title {
            color: var(--dark-color);
            font-weight: 600;
        }
        
        .card-text {
            color: #6c757d;
        }
        
        .btn-card {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 30px;
            padding: 8px 20px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            color: white;
        }
        
        .btn-card:hover {
            background: linear-gradient(to right, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            color: white;
        }
        
        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }
        
        .card-1 {
            border-top-color: var(--success-color);
        }
        
        .card-1 .card-icon {
            color: var(--success-color);
        }
        
        .card-1 .btn-card {
            background: linear-gradient(to right, #4caf50, #388e3c);
        }
        
        .card-1 .btn-card:hover {
            background: linear-gradient(to right, #388e3c, #4caf50);
        }
        
        .card-2 {
            border-top-color: var(--info-color);
        }
        
        .card-2 .card-icon {
            color: var(--info-color);
        }
        
        .card-2 .btn-card {
            background: linear-gradient(to right, #2196f3, #1976d2);
        }
        
        .card-2 .btn-card:hover {
            background: linear-gradient(to right, #1976d2, #2196f3);
        }
        
        .card-3 {
            border-top-color: var(--warning-color);
        }
        
        .card-3 .card-icon {
            color: var(--warning-color);
        }
        
        .card-3 .btn-card {
            background: linear-gradient(to right, #ff9800, #f57c00);
        }
        
        .card-3 .btn-card:hover {
            background: linear-gradient(to right, #f57c00, #ff9800);
        }
        
        .card-4 {
            border-top-color: var(--purple-color);
        }
        
        .card-4 .card-icon {
            color: var(--purple-color);
        }
        
        .card-4 .btn-card {
            background: linear-gradient(to right, #9c27b0, #7b1fa2);
        }
        
        .card-4 .btn-card:hover {
            background: linear-gradient(to right, #7b1fa2, #9c27b0);
        }
        
        .sede-badge {
            background: var(--accent-color);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }
        
        .list-group-item {
            border: none;
            border-bottom: 1px solid #eee;
            padding: 1rem;
        }
        
        .list-group-item:last-child {
            border-bottom: none;
        }
        
        .reporte-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
        }
        
        .fade-in {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.5s, transform 0.5s;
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
    } else if ($rol == 'secretaria') {
        include TEMPLATES_DIR . 'templates/navbar_secretaria.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container py-4">
        <div class="dashboard-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0"><i class="fas fa-clipboard-check me-2 text-primary"></i> Panel de Asistencia</h2>
                    <div class="mt-2">
                        <span class="sede-badge">
                            <i class="fas fa-map-marker-alt me-1"></i>Sede: <?php echo $sede_usuario; ?>
                        </span>
                        <?php if ($es_docente): ?>
                        <span class="badge bg-primary ms-2">
                            <i class="fas fa-chalkboard-teacher me-1"></i>Docente
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Primera fila de 2 tarjetas (para todos) -->
        <div class="row g-4 mb-4">
            <!-- Toma de Asistencia -->
            <div class="col-md-6">
                <div class="card h-100 card-1 fade-in">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h5 class="card-title mb-3">Toma de Asistencia</h5>
                        <p class="card-text mb-4">
                            Registra la asistencia diaria de los estudiantes por materia. 
                            Marca presencias, ausencias y justificaciones.
                        </p>
                        <a href="seguimiento_asistencia.php" class="btn btn-card">
                            <i class="fas fa-edit me-1"></i> Tomar Asistencia
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Reporte del Día -->
            <div class="col-md-6">
                <div class="card h-100 card-2 fade-in">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <h5 class="card-title mb-3">Reporte del Día</h5>
                        <p class="card-text mb-4">
                            Visualiza el resumen diario de asistencia por estudiante. 
                            Ve el estado completo del día en todas las materias.
                        </p>
                        <a href="reporte_diario.php?fecha=<?php echo date('Y-m-d'); ?>" 
                           class="btn btn-card">
                            <i class="fas fa-chart-pie me-1"></i> Ver Reporte
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Segunda fila de 2 tarjetas (SOLO para NO docentes) -->
        <?php if (!$es_docente): ?>
        <div class="row g-4">
            <!-- Reportes de Asistencia -->
            <div class="col-md-6">
                <div class="card h-100 card-4 fade-in">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h5 class="card-title mb-3">Reportes de Asistencia</h5>
                        <p class="card-text mb-4">
                            Análisis completo de asistencia por estudiante, grado, materia o día. 
                            Filtros avanzados y exportación a Excel.
                        </p>
                        <a href="reportes_asistencia.php" class="btn btn-card">
                            <i class="fas fa-chart-line me-1"></i> Ver Reportes
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Reportes de Justificaciones -->
            <div class="col-md-6">
                <div class="card h-100 card-3 fade-in">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h5 class="card-title mb-3">Reportes de Justificaciones</h5>
                        <p class="card-text mb-4">
                            Revisa todos los reportes de novedades y justificaciones 
                            enviados por los acudientes.
                        </p>
                        <a href="reportes_admin.php" class="btn btn-card">
                            <i class="fas fa-search me-1"></i> Ver Reportes
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Si es docente, mostrar mensaje -->
        <?php else: ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="alert alert-info fade-in text-center p-4">
                    <i class="fas fa-info-circle fa-2x mb-3 text-info"></i>
                    <h5>Opciones de Reportes Complejos</h5>
                    <p class="mb-0">
                        Como docente, tienes acceso a las funciones básicas de asistencia.<br>
                        Los reportes avanzados están disponibles para coordinadores y administradores.
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Últimos reportes (SOLO para NO docentes) -->
        <?php if (!$es_docente && !empty($ultimos_reportes)): ?>
        <div class="row mt-5">
            <div class="col-12">
                <div class="stat-card fade-in">
                    <h5 class="mb-3">
                        <i class="fas fa-history me-2 text-warning"></i>Últimos Reportes
                    </h5>
                    <div class="list-group">
                        <?php foreach ($ultimos_reportes as $reporte): ?>
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($reporte['estudiante_nombre']); ?></strong>
                                    <small class="text-muted ms-2">Grado: <?php echo htmlspecialchars($reporte['grado_estudiante']); ?></small>
                                    <div class="mt-1">
                                        <span class="badge reporte-badge bg-warning">
                                            <?php echo htmlspecialchars($reporte['tipo_novedad']); ?>
                                        </span>
                                        <small class="text-muted ms-2">
                                            Fecha: <?php echo date('d/m/Y', strtotime($reporte['fecha_novedad'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <div>
                                    <small class="text-muted">
                                        <?php echo date('H:i', strtotime($reporte['creado_en'])); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-end mt-3">
                        <a href="reportes_admin.php" class="btn btn-sm btn-outline-warning">
                            <i class="fas fa-external-link-alt me-1"></i>Ver todos los reportes
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Animación de entrada
            const fadeElements = document.querySelectorAll('.fade-in');
            fadeElements.forEach((element, index) => {
                setTimeout(() => {
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 150);
            });
        });
    </script>
</body>
</html>