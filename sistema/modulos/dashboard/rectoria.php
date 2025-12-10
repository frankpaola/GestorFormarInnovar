<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

verificarRol(['rectoria']);

$paginaTitulo = "Dashboard Principal - Rectoría";
include_once TEMPLATES_DIR . 'navbars/navbar_admin.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $paginaTitulo ?></title>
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
            padding: 10px 25px;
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
            border-top-color: var(--primary-color);
        }
        
        .card-1 .card-icon {
            color: var(--primary-color);
        }
        
        .card-2 {
            border-top-color: #6c757d;
        }
        
        .card-2 .card-icon {
            color: #6c757d;
        }
        
        .card-3 {
            border-top-color: var(--success-color);
        }
        
        .card-3 .card-icon {
            color: var(--success-color);
        }
        
        .card-4 {
            border-top-color: var(--info-color);
        }
        
        .card-4 .card-icon {
            color: var(--info-color);
        }
        
        .card-5 {
            border-top-color: var(--warning-color);
        }
        
        .card-5 .card-icon {
            color: var(--warning-color);
        }
        
        .card-6 {
            border-top-color: #9c27b0;
        }
        
        .card-6 .card-icon {
            color: #9c27b0;
        }
        
        /* Estilo para tarjeta de asistencia */
        .card-7 {
            border-top-color: #ff6b6b;
        }
        
        .card-7 .card-icon {
            color: #ff6b6b;
        }
        
        /* NUEVO: Estilo para tarjeta de reportes de justificaciones */
        .card-8 {
            border-top-color: #17a2b8;
        }
        
        .card-8 .card-icon {
            color: #17a2b8;
        }
    </style>
</head>
<body>
    
    <div class="container py-4">
        <div class="dashboard-header">
            <h2 class="mb-0"><i class="fas fa-tachometer-alt me-2 text-primary"></i> Panel de Rectoría</h2>
            <p class="mb-0 mt-2">Bienvenido, <?= htmlspecialchars($_SESSION['usuario_nombre']) ?></p>
        </div>
        
        <div class="row g-4">
            <!-- Tarjeta de Módulo PIAR -->
            <div class="col-md-4">
                <div class="card h-100 card-1">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <h5 class="card-title mb-3">Módulo PIAR</h5>
                        <p class="card-text mb-4">Gestión de Planes Individuales de Ajustes Razonables</p>
                        <a href="<?= BASE_URL ?>sistema/modulos/piar/dashboard/admin/dashboard.php" class="btn btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Acceder al PIAR
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Tarjeta de Módulo Tickets -->
            <div class="col-md-4">
                <div class="card h-100 card-2">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-ticket-alt"></i>
                        </div>
                        <h5 class="card-title mb-3">Módulo de Tickets</h5>
                        <p class="card-text mb-4">Sistema de gestión de tickets y soporte a padres</p>
                        <a href="<?= BASE_URL ?>sistema/modulos/tickets/dashboard.php" class="btn btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Acceder a Tickets
                        </a>
                    </div>
                </div>
            </div>

            <!-- Tarjeta de Gestión de Usuarios -->
            <div class="col-md-4">
                <div class="card h-100 card-3">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <h5 class="card-title mb-3">Gestión de Usuarios</h5>
                        <p class="card-text mb-4">Administra los usuarios y permisos del sistema</p>
                        <a href="<?= BASE_URL ?>sistema/modulos/gestion_usuarios/gestion_usuarios.php" class="btn btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Gestionar Usuarios
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Tarjeta de Gestor Docentes -->
            <div class="col-md-4">
                <div class="card h-100 card-4">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h5 class="card-title mb-3">Gestor Docentes</h5>
                        <p class="card-text mb-4">Accede al centro de gestión académica de docentes</p>
                        <a href="<?= BASE_URL ?>sistema/modulos/gestor_docentes/dashboard.php" class="btn btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Gestor Docentes
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Tarjeta de Bitácoras -->
            <div class="col-md-4">
                <div class="card h-100 card-5">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <h5 class="card-title mb-3">Módulo de Bitácoras</h5>
                        <p class="card-text mb-4">Sistema de registro y seguimiento de bitácoras</p>
                        <a href="<?= BASE_URL ?>sistema/modulos/bitacora/dashboard_bitacoras.php" class="btn btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Acceder a Bitácoras
                        </a>
                    </div>
                </div>
            </div>

            <!-- Tarjeta de Secretaría -->
            <div class="col-md-4">
                <div class="card h-100 card-6">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h5 class="card-title mb-3">Secretaría</h5>
                        <p class="card-text mb-4">Sistema de gestión y seguimiento de procesos de admisión</p>
                        <a href="<?= BASE_URL ?>sistema/modulos/admisiones/dashboard.php" class="btn btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Gestionar Admisiones
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Tarjeta de Módulo Asistencia -->
            <div class="col-md-4">
                <div class="card h-100 card-7">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h5 class="card-title mb-3">Módulo de Asistencia</h5>
                        <p class="card-text mb-4">Sistema de seguimiento y control de asistencia</p>
                        <a href="<?= BASE_URL ?>sistema/modulos/asistencia/dashboard.php" class="btn btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Acceder a Asistencia
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- NUEVA TARJETA: Reportes de Justificaciones -->
            <div class="col-md-4">
                <div class="card h-100 card-8">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h5 class="card-title mb-3">Reportes de Justificaciones</h5>
                        <p class="card-text mb-4">Revisa todos los reportes de novedades y justificaciones enviados por los acudientes.</p>
                        <a href="<?= BASE_URL ?>sistema/modulos/asistencia/reportes_admin.php" class="btn btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Ver Reportes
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