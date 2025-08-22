<?php
require_once '../../../../core/auth.php';
require_once '../../../../core/db.php';
verificarRol('superusuario');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Superusuario - PIAR App</title>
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
        }
        
        .btn-card:hover {
            background: linear-gradient(to right, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        
        .card-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }
        
        .card-1 {
            border-top-color: var(--primary-color);
        }
        
        .card-1 .card-icon {
            color: var(--primary-color);
        }
        
        .card-2 {
            border-top-color: var(--success-color);
        }
        
        .card-2 .card-icon {
            color: var(--success-color);
        }
        
        .card-3 {
            border-top-color: var(--warning-color);
        }
        
        .card-3 .card-icon {
            color: var(--warning-color);
        }
        
        .logout-btn {
            border-radius: 30px;
            padding: 5px 15px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container py-4">
        <div class="dashboard-header">
            <h2 class="mb-0"><i class="fas fa-tachometer-alt me-2 text-primary"></i> Panel de Superusuario</h2>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 card-1">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <h5 class="card-title mb-3">Gestión de Usuarios</h5>
                        <p class="card-text mb-4">Administra los usuarios y permisos del sistema</p>
                        <a href="../../../../roles/admin/gestion_usuarios/gestion_usuarios.php" class="btn btn-primary btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Acceder
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 card-2">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-clipboard-list"></i>
                        </div>
                        <h5 class="card-title mb-3">Gestión PIAR</h5>
                        <p class="card-text mb-4">Administra los planes individuales de ajustes razonables</p>
                        <a href="../../../../roles/admin/piar/piar.php" class="btn btn-primary btn-card">
                            <i class="fas fa-arrow-right me-1"></i> Acceder
                        </a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card h-100 card-3">
                    <div class="card-body text-center p-4">
                        <div class="card-icon">
                            <i class="fas fa-user-friends"></i>
                        </div>
                        <h5 class="card-title mb-3">Atención a Padres</h5>
                        <p class="card-text mb-4">Gestión de actas y citaciones con acudientes</p>
                        
                        <div class="dropdown">
                            <button class="btn btn-warning btn-card dropdown-toggle text-white" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown">
                                <i class="fas fa-arrow-right me-1"></i> Acceder
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton">
                                <li><a class="dropdown-item" href="../../citaciones_padres/citaciones_padres.php"><i class="fas fa-envelope me-2"></i>Citaciones</a></li>
                                <li><a class="dropdown-item" href="../../atencion_padres/atencion_padres.php"><i class="fas fa-file-alt me-2"></i>Actas</a></li>
                            </ul>
                        </div>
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