<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';
verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal - Gestor Formar Innovar</title>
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
            --purple-color: #8b5cf6;
            --teal-color: #14b8a6;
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
        
        .section-header {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            border-left: 4px solid var(--primary-color);
        }
        
        .card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-top: 4px solid var(--primary-color);
            opacity: 0;
            transform: translateY(20px);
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
            border: none;
            border-radius: 30px;
            padding: 8px 20px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            color: white;
        }
        
        .btn-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            color: white;
        }
        
        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        /* Tarjetas de Admisiones */
        .card-admision-1 {
            border-top-color: var(--success-color);
        }
        
        .card-admision-1 .card-icon {
            color: var(--success-color);
        }
        
        .card-admision-2 {
            border-top-color: var(--info-color);
        }
        
        .card-admision-2 .card-icon {
            color: var(--info-color);
        }
        
        .btn-admision {
            background: linear-gradient(to right, var(--success-color), #45a049);
        }
        
        .btn-admision:hover {
            background: linear-gradient(to right, #45a049, var(--success-color));
        }
        
        .btn-seguimiento-admision {
            background: linear-gradient(to right, var(--info-color), #1976d2);
        }
        
        .btn-seguimiento-admision:hover {
            background: linear-gradient(to right, #1976d2, var(--info-color));
        }
        
        /* Tarjetas de Registro Estudiantes */
        .card-registro-1 {
            border-top-color: var(--purple-color);
        }
        
        .card-registro-1 .card-icon {
            color: var(--purple-color);
        }
        
        .card-registro-2 {
            border-top-color: var(--teal-color);
        }
        
        .card-registro-2 .card-icon {
            color: var(--teal-color);
        }
        
        .btn-registro {
            background: linear-gradient(to right, var(--purple-color), #7c3aed);
        }
        
        .btn-registro:hover {
            background: linear-gradient(to right, #7c3aed, var(--purple-color));
        }
        
        .btn-seguimiento-registro {
            background: linear-gradient(to right, var(--teal-color), #0d9488);
        }
        
        .btn-seguimiento-registro:hover {
            background: linear-gradient(to right, #0d9488, var(--teal-color));
        }
        
        .sede-badge {
            background: var(--accent-color);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .section-title {
            color: var(--dark-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .section-subtitle {
            color: #6c757d;
            font-size: 0.9rem;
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
    } else if ($rol == 'profesor') {
        include TEMPLATES_DIR . 'templates/navbar_profesor.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container py-4">
        <div class="dashboard-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0"><i class="fas fa-tachometer-alt me-2 text-primary"></i> Panel Principal</h2>
                    <?php if ($sede_usuario !== 'Todas'): ?>
                        <span class="sede-badge mt-2">
                            <i class="fas fa-map-marker-alt me-1"></i>Sede: <?php echo $sede_usuario; ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sección de Admisiones -->
        <div class="section-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4 class="section-title mb-1">
                        <i class="fas fa-user-graduate me-2 text-success"></i> Gestión de Admisiones
                    </h4>
                    <p class="section-subtitle mb-0">Proceso completo de admisión de nuevos estudiantes</p>
                </div>
                <div class="col-md-4 text-end">
                    <span class="badge bg-success fs-6">Proceso Inicial</span>
                </div>
            </div>
        </div>
        
        <div class="row g-4 mb-5">
            <!-- Tarjeta 1: Formulario de Inscripción -->
            <div class="col-md-6">
                <div class="card h-100 card-admision-1">
                    <div class="card-body text-center p-4 position-relative">
                        <div class="card-icon">
                            <i class="fas fa-file-signature"></i>
                        </div>
                        <h5 class="card-title mb-3">Formulario de Inscripción</h5>
                        <p class="card-text mb-4">Registro inicial de solicitudes de admisión para nuevos estudiantes interesados en el colegio.</p>
                        <a href="formulario_inscripcion.php" class="btn btn-card btn-admision">
                            <i class="fas fa-plus me-1"></i> Nueva Inscripción
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Tarjeta 2: Seguimiento de Admisiones -->
            <div class="col-md-6">
                <div class="card h-100 card-admision-2">
                    <div class="card-body text-center p-4 position-relative">
                        <div class="card-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h5 class="card-title mb-3">Seguimiento de Admisiones</h5>
                        <p class="card-text mb-4">Consulta y gestión del proceso completo de admisión de aspirantes.</p>
                        <a href="seguimiento_admisiones.php" class="btn btn-card btn-seguimiento-admision">
                            <i class="fas fa-search me-1"></i> Ver Admisiones
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sección de Registro de Estudiantes -->
        <div class="section-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h4 class="section-title mb-1">
                        <i class="fas fa-users me-2 text-purple"></i> Registro de Estudiantes
                    </h4>
                    <p class="section-subtitle mb-0">Gestión completa de estudiantes matriculados</p>
                </div>
                <div class="col-md-4 text-end">
                    <span class="badge bg-purple fs-6" style="background: var(--purple-color) !important;">Base de Datos</span>
                </div>
            </div>
        </div>
        
        <div class="row g-4">
            <!-- Tarjeta 3: Registro de Estudiantes -->
            <div class="col-md-6">
                <div class="card h-100 card-registro-1">
                    <div class="card-body text-center p-4 position-relative">
                        <div class="card-icon">
                            <i class="fas fa-user-plus"></i>
                        </div>
                        <h5 class="card-title mb-3">Registro de Estudiantes</h5>
                        <p class="card-text mb-4">Registro completo de estudiantes ya matriculados en el sistema educativo del colegio.</p>
                        <a href="formulario_registro.php" class="btn btn-card btn-registro">
                            <i class="fas fa-user-plus me-1"></i> Registrar Estudiante
                        </a>
                    </div>
                </div>
            </div>

            <!-- Tarjeta 4: Seguimiento de Estudiantes -->
            <div class="col-md-6">
                <div class="card h-100 card-registro-2">
                    <div class="card-body text-center p-4 position-relative">
                        <div class="card-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <h5 class="card-title mb-3">Base de Datos Estudiantes</h5>
                        <p class="card-text mb-4">Consulta y gestión del registro completo de todos los estudiantes matriculados.</p>
                        <a href="seguimiento_estudiantes.php" class="btn btn-card btn-seguimiento-registro">
                            <i class="fas fa-list me-1"></i> Ver Estudiantes
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 150);
            });
        });
    </script>
</body>
</html>