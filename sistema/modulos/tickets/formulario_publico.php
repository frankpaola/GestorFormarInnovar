<?php
session_start();
require_once '../../config/paths.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php'; // Asegúrate de incluir el core de sedes

// Obtener lista de usuarios con sede
$usuarios_destino = $pdo->query("
    SELECT id, nombre_completo, rol, sede 
    FROM usuarios 
    WHERE rol IN ('docente', 'director_grado', 'coordinador', 'orientador', 'rectoria')
    ORDER BY sede, nombre_completo
")->fetchAll();

// Agrupar usuarios por sede para el filtro JavaScript
$usuarios_por_sede = [];
foreach ($usuarios_destino as $usuario) {
    $usuarios_por_sede[$usuario['sede']][] = $usuario;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Generar código único
        $codigo_ticket = 'TKT-' . strtoupper(uniqid());
        
        // Determinar el estado inicial del ticket
        $estado_inicial = ($_POST['tipo'] === 'felicitacion') ? 'cerrado' : 'abierto';
        
        $stmt = $pdo->prepare("
            INSERT INTO tickets 
            (codigo_ticket, nombre_padre, email_padre, telefono_padre, 
             nombre_estudiante, grado_estudiante, usuario_destino_id, 
             tipo, mensaje, sede, estado)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $codigo_ticket,
            $_POST['nombre_padre'],
            $_POST['email_padre'],
            $_POST['telefono_padre'],
            $_POST['nombre_estudiante'],
            $_POST['grado_estudiante'],
            $_POST['usuario_destino'],
            $_POST['tipo'],
            $_POST['mensaje'],
            $_POST['sede'],
            $estado_inicial
        ]);
        
        $ticket_id = $pdo->lastInsertId();
        
        // Registrar en el historial si es felicitación - CORREGIDO
        if ($_POST['tipo'] === 'felicitacion') {
            // Usar NULL en lugar de 0 para usuario_id, o usar un usuario del sistema si existe
            $stmt_historial = $pdo->prepare("
                INSERT INTO ticket_historial (ticket_id, usuario_id, tipo_accion, descripcion)
                VALUES (?, NULL, 'creacion', 'Ticket de felicitación creado y cerrado automáticamente')
            ");
            $stmt_historial->execute([$ticket_id]);
        } else {
            // Para tickets normales, registrar la creación también
            $stmt_historial = $pdo->prepare("
                INSERT INTO ticket_historial (ticket_id, usuario_id, tipo_accion, descripcion)
                VALUES (?, NULL, 'creacion', 'Ticket creado por el remitente')
            ");
            $stmt_historial->execute([$ticket_id]);
        }
        
        $pdo->commit();
        
        // Ejecutar PHP para notificaciones
        $php_script = "C:\\xampp\\htdocs\\GestorFormarInnovar\\sistema\\modulos\\tickets\\notificar_ticket.php";

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $command = "php " . escapeshellarg($php_script) . " " . escapeshellarg($ticket_id) . " > NUL 2>&1";
            pclose(popen("start /B " . $command, "r"));
        } else {
            $command = "php " . escapeshellarg($php_script) . " " . escapeshellarg($ticket_id) . " > /dev/null 2>&1 &";
            shell_exec($command);
        }
        
        $_SESSION['ticket_creado'] = $codigo_ticket;
        $_SESSION['ticket_tipo'] = $_POST['tipo']; // Guardar el tipo para mostrar el mensaje correcto
        
        header('Location: formulario_publico.php?success=1');
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Error al crear el ticket: ' . $e->getMessage();
    }
}

$success = isset($_GET['success']);
$ticket_creado = $_SESSION['ticket_creado'] ?? '';
unset($_SESSION['ticket_creado']); // Limpiar después de usar
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contacto - Formar Innovar Colegio Campestre</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #9eb0ffff 0%, #d1a4ffff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 15px 0;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .card-header {
            background: linear-gradient(135deg, #2c64b8ff, #93a4d1ff);
            border-radius: 12px 12px 0 0 !important;
            padding: 20px 15px;
        }
        .logo-container {
            text-align: center;
            margin-bottom: 15px;
        }
        .logo {
            max-width: 150px;
            height: auto;
            margin-bottom: 12px;
        }
        .form-label {
            font-weight: 600;
            color: #2c5aa0;
            margin-bottom: 6px;
            font-size: 0.95rem;
        }
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #2c5aa0;
            box-shadow: 0 0 0 0.2rem rgba(44, 90, 160, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #2c5aa0, #1e3a8a);
            border: none;
            padding: 14px 25px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 1rem;
            width: 100%;
            max-width: 280px;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44, 90, 160, 0.3);
        }
        .btn-primary:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .loading-spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #2b2ec7ff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-right: 8px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Mejoras para móviles */
        @media (max-width: 768px) {
            body {
                padding: 10px 0;
                align-items: flex-start;
            }
            .card {
                border-radius: 10px;
            }
            .card-header {
                padding: 15px 10px;
            }
            .card-body {
                padding: 20px !important;
            }
            .logo {
                max-width: 120px;
            }
            h2 {
                font-size: 1.5rem;
            }
            .btn-primary {
                padding: 12px 20px;
                font-size: 0.95rem;
            }
            .form-control, .form-select {
                padding: 10px;
                font-size: 16px; /* Previene zoom en iOS */
            }
        }
        
        @media (max-width: 576px) {
            .logo {
                max-width: 100px;
            }
            h2 {
                font-size: 1.3rem;
            }
            .card-body {
                padding: 15px !important;
            }
            .form-label {
                font-size: 0.9rem;
            }
        }
        
        /* Mejora para inputs en iOS */
        input, select, textarea {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
        }
        
        /* Asegurar que los selects tengan flecha en móviles */
        .form-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="card">
                    <div class="card-header text-center text-white">
                        <div class="logo-container">
                            <img src="https://formarinnovarcolegio.com/wp-content/uploads/2021/08/Colegio-Campestre-pequeno.svg" 
                                 alt="Logo Colegio Formar Innovar" class="logo">
                            <h2 class="mb-0">Formar Innovar Colegio Campestre</h2>
                            <p class="mb-0">Sistema de Comunicación</p>
                        </div>
                    </div>
                    
                    <div class="card-body p-4 p-md-5">
<?php if ($success && $ticket_creado): ?>
    <?php
    $ticket_tipo = $_SESSION['ticket_tipo'] ?? '';
    $es_felicitacion = ($ticket_tipo === 'felicitacion');
    unset($_SESSION['ticket_tipo']);
    ?>
    
    <div class="alert alert-success text-center">
        <i class="fas fa-check-circle fa-2x mb-3"></i>
        <h4>
            <?= $es_felicitacion ? '¡Felicitación enviada!' : '¡Ticket creado exitosamente!'; ?>
        </h4>
        <p class="mb-1">Tu código de ticket es:</p>
        <h5 class="text-primary"><?= $ticket_creado ?></h5>
        <p class="mb-0 mt-2">
            <?= $es_felicitacion 
                ? '¡Gracias por tu felicitación! Ha sido registrada exitosamente.' 
                : 'Hemos enviado un correo de confirmación revisa tu buzón o spam.'; 
            ?>
        </p>
    </div>
    
    <div class="text-center mt-4">
        <a href="formulario_publico.php" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>
            <?= $es_felicitacion ? 'Enviar otro ticket' : 'Crear otro ticket' ?>
        </a>
    </div>
<?php else: ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?= $error ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="ticketForm" onsubmit="handleSubmit(event)">
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Sede *</label>
                                        <select class="form-select" name="sede" id="sedeSelect" required>
                                            <option value="">Seleccionar sede...</option>
                                            <option value="Fusagasugá">Fusagasugá</option>
                                            <option value="Girardot">Girardot</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Nombre del Acudiente *</label>
                                        <input type="text" class="form-control" name="nombre_padre" required 
                                               placeholder="Ingrese su nombre completo">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Email *</label>
                                        <input type="email" class="form-control" name="email_padre" required 
                                               placeholder="ejemplo@email.com">
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Teléfono/WhatsApp *</label>
                                        <input type="tel" class="form-control" name="telefono_padre" required 
                                               placeholder="+57 300 123 4567">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Tipo de Comunicación *</label>
                                        <select class="form-select" name="tipo" required>
                                            <option value="">Seleccionar...</option>
                                            <option value="sugerencia">Sugerencia</option>
                                            <option value="peticion">Petición</option>
                                            <option value="queja">Queja</option>
                                            <option value="reclamo">Reclamo</option>
                                            <option value="felicitacion">Felicitación</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Nombre del Estudiante *</label>
                                        <input type="text" class="form-control" name="nombre_estudiante" required 
                                               placeholder="Nombre completo del estudiante">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Grado *</label>
                                        <select class="form-select" name="grado_estudiante" required>
                                            <option value="">Seleccionar grado...</option>
                                            <option value="Jardin">Jardín</option>
                                            <option value="Transicion">Transición</option>
                                            <option value="Primero">Primero</option>
                                            <option value="Segundo">Segundo</option>
                                            <option value="Tercero">Tercero</option>
                                            <option value="Cuarto">Cuarto</option>  
                                            <option value="Quinto">Quinto</option>
                                            <option value="Sexto">Sexto</option>
                                            <option value="Séptimo">Septimo</option>
                                            <option value="Octavo">Octavo</option>
                                            <option value="Noveno">Noveno</option>  
                                            <option value="Décimo">Decimo</option>
                                            <option value="Once">Once</option>                                            
                                        </select>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Destinatario *</label>
                                        <select class="form-select" name="usuario_destino" id="usuarioDestinoSelect" required disabled>
                                            <option value="">Primero seleccione una sede...</option>
                                        </select>
                                        <small class="form-text text-muted">Seleccione una sede para ver los destinatarios disponibles</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">Mensaje *</label>
                                <textarea class="form-control" name="mensaje" rows="5" required 
                                          placeholder="Describa su solicitud de manera clara y detallada..."></textarea>
                            </div>
                            
                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                    <div class="loading-spinner" id="loadingSpinner"></div>
                                    <span id="submitText">
                                        <i class="fas fa-paper-plane me-2"></i>Enviar Ticket
                                    </span>
                                </button>
                            </div>
                        </form>
                        
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Datos de usuarios por sede (pasados desde PHP)
        const usuariosPorSede = <?php echo json_encode($usuarios_por_sede); ?>;
        
        // Elementos del DOM
        const sedeSelect = document.getElementById('sedeSelect');
        const usuarioDestinoSelect = document.getElementById('usuarioDestinoSelect');
        
        // Función para actualizar los destinatarios según la sede seleccionada
        function actualizarDestinatarios() {
            const sedeSeleccionada = sedeSelect.value;
            
            // Limpiar select de destinatarios
            usuarioDestinoSelect.innerHTML = '<option value="">Seleccionar destinatario...</option>';
            
            if (sedeSeleccionada && usuariosPorSede[sedeSeleccionada]) {
                // Habilitar el select
                usuarioDestinoSelect.disabled = false;
                
                // Agregar opciones para la sede seleccionada
                usuariosPorSede[sedeSeleccionada].forEach(usuario => {
                    const option = document.createElement('option');
                    option.value = usuario.id;
                    option.textContent = `${usuario.nombre_completo} (${usuario.rol.charAt(0).toUpperCase() + usuario.rol.slice(1)})`;
                    usuarioDestinoSelect.appendChild(option);
                });
            } else {
                // Deshabilitar si no hay sede seleccionada
                usuarioDestinoSelect.disabled = true;
                usuarioDestinoSelect.innerHTML = '<option value="">Primero seleccione una sede...</option>';
            }
        }
        
        // Event listener para cambios en la sede
        sedeSelect.addEventListener('change', actualizarDestinatarios);
        
        // Inicializar el estado del select de destinatarios
        actualizarDestinatarios();

        function handleSubmit(event) {
            event.preventDefault();
            
            // Validar que se haya seleccionado un destinatario
            if (usuarioDestinoSelect.disabled || !usuarioDestinoSelect.value) {
                alert('Por favor, seleccione una sede y un destinatario válido.');
                return;
            }
            
            const form = event.target;
            const submitBtn = document.getElementById('submitBtn');
            const loadingSpinner = document.getElementById('loadingSpinner');
            const submitText = document.getElementById('submitText');
            
            // Deshabilitar botón y mostrar loading
            submitBtn.disabled = true;
            loadingSpinner.style.display = 'inline-block';
            submitText.textContent = 'Enviando...';
            
            // Enviar formulario
            setTimeout(() => {
                form.submit();
            }, 100);
        }
        
        // Prevenir envío múltiple
        let formSubmitted = false;
        document.getElementById('ticketForm').addEventListener('submit', function(e) {
            if (formSubmitted) {
                e.preventDefault();
                return false;
            }
            formSubmitted = true;
        });
        
        // Mejorar experiencia en móviles
        document.addEventListener('DOMContentLoaded', function() {
            // Asegurar que los inputs no zoom en iOS
            if (/iPhone|iPad|iPod/i.test(navigator.userAgent)) {
                const viewport = document.querySelector('meta[name="viewport"]');
                if (viewport) {
                    viewport.setAttribute('content', 'width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0');
                }
            }
        });
    </script>
</body>
</html>