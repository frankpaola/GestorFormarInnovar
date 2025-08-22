<?php
require_once 'sistema/core/db.php';
require_once 'sistema/core/auth.php';

if (estaAutenticado()) {
    redirigirSegunRol();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    if (autenticarUsuario($username, $password)) {
        redirigirSegunRol();
    } else {
        $error = "Credenciales incorrectas";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PIAR App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --azul-oscuro: #48abb3ff;
            --verde: #377c3aff;
            --naranja: #ff6d00;
            --morado: #603499ff;
            --accent-color: #ffab40;
        }
        
        body {
            background: linear-gradient(135deg, #eef4ffff 0%, #eefff0ff 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            animation: fadeIn 0.8s ease-in-out;
        }
        
        .login-card {
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            background: white;
            transition: all 0.3s ease;
        }
        
        @media (min-width: 768px) {
            .login-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            }
        }
        
        .card-header {
            background: linear-gradient(to right, var(--azul-oscuro), var(--morado));
            padding: 1.5rem;
            text-align: center;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #e0e0e0;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--naranja);
            box-shadow: 0 0 0 0.25rem rgba(255, 109, 0, 0.2);
        }
        
        .btn-login {
            background: linear-gradient(to right, var(--verde), #4caf50);
            border: none;
            border-radius: 8px;
            padding: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            background: linear-gradient(to right, #1b5e20, var(--verde));
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .input-icon {
            position: relative;
        }
        
        .input-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--morado);
        }
        
        .input-icon input {
            padding-left: 40px;
        }
        
        .logo-colegio {
            max-height: 80px;
            max-width: 100%;
            margin-bottom: 1rem;
            object-fit: contain;
        }
        
        .footer-text {
            text-align: center;
            margin-top: 1.5rem;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .alert-danger {
            background-color: #ffebee;
            border-color: #ef9a9a;
            color: #c62828;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Ajustes para móviles */
        @media (max-width: 576px) {
            .card-body {
                padding: 1.5rem;
            }
            
            .card-header {
                padding: 1rem;
            }
            
            .logo-colegio {
                height: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card login-card animate__animated animate__fadeInUp">
            <div class="card-header">
                <img src="assets/img/logo_colegio.png" alt="Logo del Colegio" class="logo-colegio">
                <h3 class="mb-0 text-white">Acceso al Gestor Formar Innovar</h3>
                <p class="text-white-50 mb-0">Ingreso exclusivo para personal autorizado</p>
            </div>
            <div class="card-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger animate__animated animate__shakeX">
                        <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-4 input-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Usuario" required>
                    </div>
                    <div class="mb-4 input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Contraseña" required>
                    </div>
                    <button type="submit" class="btn btn-login w-100 mb-3 text-white">
                        <i class="fas fa-sign-in-alt me-2"></i>Ingresar
                    </button>
                </form>
                
                <div class="footer-text">
                    <p class="mb-0">© <?= date('Y') ?> Todos los derechos reservados.</p>
                    <p class="small">Sistema PIAR v1.0</p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Efecto de hover mejorado para los inputs
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.querySelector('i').style.color = 'var(--naranja)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.querySelector('i').style.color = 'var(--morado)';
            });
        });
    </script>
</body>
</html>