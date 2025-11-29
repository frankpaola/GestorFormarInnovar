<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

verificarRol(['secretaria']);

$paginaTitulo = "Dashboard - Secretaría";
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
        
        .card-6 {
            border-top-color: #9c27b0;
        }
        
        .card-6 .card-icon {
            color: #9c27b0;
        }
    </style>
</head>
<body>
    
    <div class="container py-4">
        <div class="dashboard-header">
            <h2 class="mb-0"><i class="fas fa-tachometer-alt me-2 text-primary"></i> Panel de Secretaría</h2>
            <p class="mb-0 mt-2">Bienvenida/o, <?= htmlspecialchars($_SESSION['usuario_nombre']) ?></p>
        </div>
        
        <div class="row g-4">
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