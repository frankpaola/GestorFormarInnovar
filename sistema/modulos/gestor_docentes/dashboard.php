<?php
require_once '../../core/auth.php';
require_once '../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia','docente']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestor Docentes</title>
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
            --teal-color: #17a2b8;
            --indigo-color: #6610f2;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .user-greeting {
            font-weight: 500;
            color: rgba(255, 255, 255, 0.9);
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
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 30px;
            padding: 8px 20px;
            font-weight: 500;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            color: white;
            text-decoration: none;
            display: inline-block;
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
        }
        
        .card-1 {
            border-top-color: var(--success-color);
        }
        
        .card-1 .card-icon {
            color: var(--success-color);
        }
        
        .card-2 {
            border-top-color: var(--info-color);
        }
        
        .card-2 .card-icon {
            color: var(--info-color);
        }
        
        .card-3 {
            border-top-color: var(--warning-color);
        }
        
        .card-3 .card-icon {
            color: var(--warning-color);
        }
        
        .card-4 {
            border-top-color: var(--teal-color);
        }
        
        .card-4 .card-icon {
            color: var(--teal-color);
        }
        
        .card-5 {
            border-top-color: var(--indigo-color);
        }
        
        .card-5 .card-icon {
            color: var(--indigo-color);
        }
        
        .card-4 .btn-card {
            background: linear-gradient(to right, #17a2b8, #138496);
        }
        
        .card-4 .btn-card:hover {
            background: linear-gradient(to right, #138496, #17a2b8);
        }
        
        .card-5 .btn-card {
            background: linear-gradient(to right, #6610f2, #5a0bd9);
        }
        
        .card-5 .btn-card:hover {
            background: linear-gradient(to right, #5a0bd9, #6610f2);
        }
        
        .logout-btn {
            border-radius: 30px;
            padding: 5px 15px;
            font-weight: 500;
        }
        
        .external-link {
            background: linear-gradient(to right, #4361ee, #3f37c9);
        }
        
        .external-link:hover {
            background: linear-gradient(to right, #3f37c9, #4361ee);
        }
        
        .disabled-link {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .disabled-link:hover {
            transform: none !important;
            box-shadow: none !important;
        }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container py-4">
        <div class="dashboard-header">
            <h2 class="mb-0"><i class="fas fa-chalkboard-teacher me-2 text-primary"></i> Gestor Docentes</h2>
            <p class="mb-0 mt-2">Acceso a plataformas institucionales</p>
        </div>
        
        <div class="row g-4">
            <!-- Centro de Gestión Académica -->
            <div class="col-md-4">
                <div class="card h-100 card-1">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <h5 class="card-title mb-3">Centro de Gestión Académica</h5>
                        <p class="card-text mb-4">Reportes estudiantiles</p>
                        <a href="https://academico.formarinnovar.com/#/" target="_blank" class="btn btn-card external-link">
                            <i class="fas fa-external-link-alt me-1"></i> Acceder
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Plataforma Institucional -->
            <div class="col-md-4">
                <div class="card h-100 card-2">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <h5 class="card-title mb-3">Plataforma Institucional</h5>
                        <p class="card-text mb-4">Acceso a Moodle institucional</p>
                        <a href="https://formarinnovar.com/moodle/login/index.php" target="_blank" class="btn btn-card external-link">
                            <i class="fas fa-external-link-alt me-1"></i> Acceder
                        </a>
                    </div>
                </div>
            </div>

            <!-- Correo Institucional -->
            <div class="col-md-4">
                <div class="card h-100 card-3">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <h5 class="card-title mb-3">Correo Institucional</h5>
                        <p class="card-text mb-4">Acceso al correo electrónico institucional</p>
                        <a href="https://www.formarinnovar.com:2096/" target="_blank" class="btn btn-card external-link">
                            <i class="fas fa-external-link-alt me-1"></i> Acceder
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- NUEVA TARJETA: Información Institucional -->
            <div class="col-md-4">
                <div class="card h-100 card-4">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-landmark"></i>
                        </div>
                        <h5 class="card-title mb-3">Información Institucional</h5>
                        <p class="card-text mb-4">Documentos institucionales</p>
                        <a href="#" class="btn btn-card disabled-link" onclick="return false;">
                            <i class="fas fa-info-circle me-1"></i> Próximamente
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- NUEVA TARJETA: Horarios -->
            <div class="col-md-4">
                <div class="card h-100 card-5">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h5 class="card-title mb-3">Horarios</h5>
                        <p class="card-text mb-4">Consulta y gestión de horarios académicos</p>
                        <a href="#" class="btn btn-card disabled-link" onclick="return false;">
                            <i class="fas fa-calendar-alt me-1"></i> Próximamente
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Efecto suave al cargar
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