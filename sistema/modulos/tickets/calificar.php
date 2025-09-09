<?php
// sistema/modulos/tickets/calificar.php
require_once '../../config/paths.php';
require_once '../../core/db.php';

// Verificar token
$token = $_GET['token'] ?? '';

if (empty($token)) {
    die("Token no válido");
}

// Inicializar variables
$ticket = null;
$error = '';
$mensaje_exito = '';

// Buscar ticket con el token
try {
    $stmt = $pdo->prepare("
        SELECT t.*, u.nombre_completo as destinatario
        FROM tickets t
        JOIN usuarios u ON t.usuario_destino_id = u.id
        WHERE t.token_calificacion = ? AND t.fecha_expiracion_calificacion > NOW()
    ");
    $stmt->execute([$token]);
    $ticket = $stmt->fetch();
} catch (PDOException $e) {
    die("Error en la consulta: " . $e->getMessage());
}

if (!$ticket) {
    die("Token inválido o expirado. Si desea calificar la atención, por favor contacte al colegio directamente.");
}

// Procesar calificación
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $calificacion = $_POST['calificacion'] ?? '';
    $comentario = $_POST['comentario'] ?? '';
    
    if (empty($calificacion)) {
        $error = "Debe seleccionar una calificación";
    } else {
        try {
            // Iniciar transacción
            $pdo->beginTransaction();
            
            // Actualizar ticket con la calificación
            $stmt = $pdo->prepare("
                UPDATE tickets 
                SET calificacion = ?, comentario_calificacion = ?, 
                    token_calificacion = NULL, fecha_expiracion_calificacion = NULL,
                    fecha_actualizacion = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$calificacion, $comentario, $ticket['id']]);
            
            // Registrar en el historial - CORRECCIÓN: usar NULL para usuario_id ya que es el padre quien califica
            $descripcion = "El padre calificó la atención como: " . obtenerTextoCalificacion($calificacion);
            if (!empty($comentario)) {
                $descripcion .= ". Comentario: " . $comentario;
            }
            
            $stmt_historial = $pdo->prepare("
                INSERT INTO ticket_historial (ticket_id, usuario_id, tipo_accion, descripcion)
                VALUES (?, NULL, 'calificacion', ?)
            ");
            $stmt_historial->execute([$ticket['id'], $descripcion]);
            
            // Confirmar transacción
            $pdo->commit();
            
            $mensaje_exito = "¡Gracias por calificar nuestra atención! Su opinión es muy importante para nosotros.";
        } catch (PDOException $e) {
            // Revertir transacción en caso de error
            $pdo->rollBack();
            $error = "Error al procesar la calificación: " . $e->getMessage();
        }
    }
}

// Funciones auxiliares
function obtenerTextoCalificacion($calificacion) {
    switch ($calificacion) {
        case 'excelente': return 'Excelente';
        case 'bueno': return 'Bueno';
        case 'malo': return 'Malo';
        default: return 'No calificado';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calificar Atención - Colegio Formar e Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .rating-option {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        .rating-option:hover {
            transform: scale(1.05);
        }
        .rating-option.selected {
            border-color: #0d6efd;
            background-color: #f8f9fa;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .header {
            background: linear-gradient(135deg, #2c5aa0 0%, #1e3a8a 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card">
                    <div class="card-header header">
                        <h3 class="text-center mb-0">Colegio Formar e Innovar</h3>
                        <p class="text-center mb-0">Sistema de Comunicación Institucional</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if (isset($mensaje_exito) && !empty($mensaje_exito)): ?>
                            <div class="alert alert-success text-center">
                                <i class="fas fa-check-circle fa-2x mb-3"></i>
                                <h4><?= htmlspecialchars($mensaje_exito) ?></h4>
                                <p class="mb-0">Puede cerrar esta ventana.</p>
                            </div>
                        <?php else: ?>
                            <?php if (isset($error) && !empty($error)): ?>
                                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                            <?php endif; ?>
                            
                            <h2 class="text-center mb-4">Calificar Atención Recibida</h2>
                            
                            <?php if ($ticket): ?>
                            <div class="alert alert-info">
                                <strong>Ticket #<?= htmlspecialchars($ticket['codigo_ticket']) ?></strong><br>
                                <strong>Asunto:</strong> <?= htmlspecialchars(ucfirst($ticket['tipo'])) ?><br>
                                <strong>Estudiante:</strong> <?= htmlspecialchars($ticket['nombre_estudiante']) ?> - <?= htmlspecialchars($ticket['grado_estudiante']) ?><br>
                                <strong>Destinatario:</strong> <?= htmlspecialchars($ticket['destinatario']) ?>
                            </div>
                            
                            <form method="POST">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">¿Cómo calificaría la atención recibida?</label>
                                    <div class="row mt-3">
                                        <div class="col-md-4 text-center">
                                            <div class="rating-option p-3 rounded border" data-value="excelente">
                                                <i class="fas fa-star fa-2x text-warning"></i>
                                                <div class="mt-2">
                                                    <span class="fw-bold">Excelente</span>
                                                </div>
                                                <div class="form-check mt-2">
                                                    <input class="form-check-input" type="radio" name="calificacion" value="excelente" id="calificacion_excelente" required>
                                                    <label class="form-check-label" for="calificacion_excelente">Seleccionar</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <div class="rating-option p-3 rounded border" data-value="bueno">
                                                <i class="fas fa-thumbs-up fa-2x text-primary"></i>
                                                <div class="mt-2">
                                                    <span class="fw-bold">Bueno</span>
                                                </div>
                                                <div class="form-check mt-2">
                                                    <input class="form-check-input" type="radio" name="calificacion" value="bueno" id="calificacion_bueno">
                                                    <label class="form-check-label" for="calificacion_bueno">Seleccionar</label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 text-center">
                                            <div class="rating-option p-3 rounded border" data-value="malo">
                                                <i class="fas fa-thumbs-down fa-2x text-danger"></i>
                                                <div class="mt-2">
                                                    <span class="fw-bold">Malo</span>
                                                </div>
                                                <div class="form-check mt-2">
                                                    <input class="form-check-input" type="radio" name="calificacion" value="malo" id="calificacion_malo">
                                                    <label class="form-check-label" for="calificacion_malo">Seleccionar</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">Comentario (opcional)</label>
                                    <textarea class="form-control" name="comentario" rows="3" 
                                        placeholder="¿Algún comentario sobre la atención recibida?"><?= isset($_POST['comentario']) ? htmlspecialchars($_POST['comentario']) : '' ?></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-star me-2"></i> Enviar Calificación
                                </button>
                            </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer text-center text-muted">
                        <small>© 2025 Colegio Formar e Innovar. Todos los derechos reservados.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mejorar la experiencia de usuario en la selección de calificación
        document.querySelectorAll('.rating-option').forEach(option => {
            option.addEventListener('click', function() {
                const value = this.getAttribute('data-value');
                document.getElementById('calificacion_' + value).checked = true;
                
                // Remover selección previa
                document.querySelectorAll('.rating-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                
                // Marcar como seleccionado
                this.classList.add('selected');
            });
        });

        // Marcar como seleccionada la opción que ya estaba seleccionada antes del envío del formulario
        <?php if (isset($_POST['calificacion'])): ?>
            document.querySelectorAll('.rating-option').forEach(option => {
                if (option.getAttribute('data-value') === '<?= $_POST['calificacion'] ?>') {
                    option.classList.add('selected');
                    document.getElementById('calificacion_<?= $_POST['calificacion'] ?>').checked = true;
                }
            });
        <?php endif; ?>
    </script>
</body>
</html>