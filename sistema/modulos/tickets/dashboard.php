<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Tickets - Gestor Formar Innovar</title>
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
        
        .card-2 {
            border-top-color: var(--info-color);
        }
        
        .card-2 .card-icon {
            color: var(--info-color);
        }
        
        .role-badge {
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        .logout-btn {
            border-radius: 30px;
            padding: 5px 15px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php 
    // Incluir navbar según el rol del usuario
    if ($rol == 'superusuario') {
        include TEMPLATES_DIR . 'navbars/navbar_admin.php';
    } else if (in_array($rol, ['gerencia', 'rectoria'])) {
        include TEMPLATES_DIR . 'templates/navbar_administrativo.php';
    } else if ($rol == 'coordinador') {
        include TEMPLATES_DIR . 'templates/navbar_coordinador.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container py-4">
        <div class="dashboard-header">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="mb-0"><i class="fas fa-ticket-alt me-2 text-primary"></i> Panel de Tickets</h2>
            </div>
        </div>
        
        <div class="row g-4">
              <!-- Tarjeta de Gestión de Tickets -->
            <div class="col-md-6">
                <div class="card h-100 card-1">
                    <div class="card-body text-center p-4 position-relative">
                        <div class="card-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h5 class="card-title mb-3">Gestión de Tickets</h5>
                        <p class="card-text mb-4">Administra todos los tickets del sistema: ver, editar, resolver incidencias.</p>
                        <a href="gestion_tickets.php" class="btn btn-success btn-card">
                            <i class="fas fa-cog me-1"></i> Gestionar Tickets
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Tarjeta de Reportes de Tickets -->
            <div class="col-md-6">
                <div class="card h-100 card-2">
                    <div class="card-body text-center p-4 position-relative">
                        <div class="card-icon">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <h5 class="card-title mb-3">Reportes de Tickets</h5>
                        <p class="card-text mb-4">Genera reportes detallados y visualiza estadísticas sobre el rendimiento del sistema de tickets.</p>
                        <a href="reportes_tickets.php" class="btn btn-info btn-card">
                            <i class="fas fa-chart-line me-1"></i> Ver Reportes
                        </a>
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