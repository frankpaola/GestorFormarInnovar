<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php'; // Incluir el core de sedes
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// Obtener la sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);

// Obtener estudiantes con PIARs existentes (filtrado por sede)
$estudiantes_query = "
    SELECT DISTINCT e.documento, e.nombres, e.apellidos, e.sede 
    FROM estudiantes e
    JOIN piars p ON e.documento = p.estudiante_documento
";

$estudiantes_params = [];

// Aplicar filtro por sede - USUARIOS NORMALES solo ven su sede
if ($sede_usuario !== 'Todas') {
    $estudiantes_query .= " WHERE e.sede = ?";
    $estudiantes_params[] = $sede_usuario;
}

$estudiantes_query .= " ORDER BY e.nombres";

$estudiantes_stmt = $pdo->prepare($estudiantes_query);
$estudiantes_stmt->execute($estudiantes_params);
$estudiantes = $estudiantes_stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $documento = $_POST['documento'];
    $bimestre = $_POST['bimestre'];
    $año = $_POST['año'];
    
    try {
        // Verificar que el estudiante pertenece a la sede del usuario (si no es superusuario)
        if ($sede_usuario !== 'Todas') {
            $stmt = $pdo->prepare("SELECT sede FROM estudiantes WHERE documento = ?");
            $stmt->execute([$documento]);
            $estudiante_sede = $stmt->fetchColumn();
            
            if ($estudiante_sede !== $sede_usuario) {
                throw new Exception("No puede crear reuniones para estudiantes de otras sedes");
            }
        }
        
        // Obtener el PIAR correspondiente
        $stmtPiar = $pdo->prepare("
            SELECT id FROM piars 
            WHERE estudiante_documento = ? AND bimestre = ? AND año = ?
        ");
        $stmtPiar->execute([$documento, $bimestre, $año]);
        $piar = $stmtPiar->fetch();
        
        if (!$piar) {
            throw new Exception("No existe un PIAR para esta combinación");
        }
        
        // Verificar si ya existe una atención para este PIAR
        $stmtVerificar = $pdo->prepare("
            SELECT id FROM atenciones_padres 
            WHERE estudiante_documento = ? AND piar_id = ?
        ");
        $stmtVerificar->execute([$documento, $piar['id']]);
        
        if ($stmtVerificar->rowCount() > 0) {
            throw new Exception("Ya existe una reunión para este estudiante en el bimestre $bimestre del año $año");
        }
        
        // Crear la atención
        $stmt = $pdo->prepare("
            INSERT INTO atenciones_padres 
            (estudiante_documento, piar_id, fecha, hora, grado) 
            VALUES (?, ?, CURDATE(), CURTIME(), 'N/A')
        ");
        $stmt->execute([$documento, $piar['id']]);
        $atencionId = $pdo->lastInsertId();
        
        $_SESSION['mensaje'] = 'Acta creada correctamente';
        header("Location: " . BASE_URL . "sistema/modulos/piar/vista/atencion_padres_form.php?id=$atencionId");
        exit;
    } catch (PDOException $e) {
        // Capturar error de duplicado
        if ($e->errorInfo[1] == 1062) {
            $_SESSION['error'] = 'Error: Ya existe una reunión para este estudiante en el bimestre y año seleccionados';
        } else {
            $_SESSION['error'] = 'Error al crear la reunión: ' . $e->getMessage();
        }
        header('Location: crear.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
        header('Location: crear.php');
        exit;
    }
}

// Obtener años disponibles para filtro (con filtro de sede)
$años_query = "SELECT DISTINCT p.año FROM piars p JOIN estudiantes e ON p.estudiante_documento = e.documento";
$años_params = [];

if ($sede_usuario !== 'Todas') {
    $años_query .= " WHERE e.sede = ?";
    $años_params[] = $sede_usuario;
}

$años_query .= " ORDER BY p.año DESC";
$años_stmt = $pdo->prepare($años_query);
$años_stmt->execute($años_params);
$años = $años_stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Crear Nueva Reunión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        .sede-indicator {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .badge-sede {
            background-color: #e8f4fd;
            color: #0d6efd;
            font-size: 0.7rem;
            margin-left: 5px;
        }
        .student-option {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .student-info {
            flex-grow: 1;
        }
        .form-text {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Crear Nueva Reunión</h5>
                        <span class="sede-indicator">
                            <i class="bi bi-geo-alt me-1"></i><?= $sede_usuario ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <!-- Información de sede -->
                        <?php if ($sede_usuario !== 'Todas'): ?>
                        <div class="alert alert-info mb-4">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Filtrado por sede:</strong> Solo puede crear reuniones para estudiantes de 
                            <strong><?= $sede_usuario ?></strong>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning mb-4">
                            <i class="bi bi-building me-2"></i>
                            <strong>Vista completa:</strong> Puede crear reuniones para estudiantes de todas las sedes
                        </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger">
                                <?= $_SESSION['error'] ?>
                                <?php unset($_SESSION['error']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="formReunion">
                            <div class="mb-3">
                                <label for="documento" class="form-label">Estudiante*</label>
                                <select class="form-select" id="documento" name="documento" required>
                                    <option value="">Seleccionar estudiante...</option>
                                    <?php if (empty($estudiantes)): ?>
                                        <option value="" disabled>No hay estudiantes con PIARs registrados</option>
                                    <?php else: ?>
                                        <?php foreach ($estudiantes as $est): ?>
                                            <option value="<?= $est['documento'] ?>">
                                                <div class="student-option">
                                                    <div class="student-info">
                                                        <?= htmlspecialchars($est['nombres'] . ' ' . $est['apellidos']) ?>
                                                        (<?= $est['documento'] ?>)
                                                    </div>
                                                    <?php if ($sede_usuario === 'Todas'): ?>
                                                        <span class="badge badge-sede"><?= $est['sede'] ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <div class="form-text">
                                    <span>
                                        <?php if (empty($estudiantes)): ?>
                                            No hay estudiantes con PIARs registrados
                                        <?php else: ?>
                                            Mostrando <?= count($estudiantes) ?> estudiante(s) con PIARs
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="año" class="form-label">Año*</label>
                                    <select class="form-select" id="año" name="año" required>
                                        <option value="">Seleccionar año...</option>
                                        <?php foreach ($años as $a): ?>
                                            <option value="<?= $a['año'] ?>"><?= $a['año'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">
                                        <i class="bi bi-calendar"></i> Año académico del PIAR
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="bimestre" class="form-label">Bimestre*</label>
                                    <select class="form-select" id="bimestre" name="bimestre" required>
                                        <option value="">Seleccionar bimestre...</option>
                                        <option value="1">Bimestre 1</option>
                                        <option value="2">Bimestre 2</option>
                                        <option value="3">Bimestre 3</option>
                                        <option value="4">Bimestre 4</option>
                                    </select>
                                    <div class="form-text">
                                        <i class="bi bi-calendar-check"></i> Bimestre académico del PIAR
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Información adicional -->
                            <div class="alert alert-light border mt-3">
                                <h6><i class="bi bi-lightbulb me-2"></i>Información importante:</h6>
                                <ul class="mb-0 small">
                                    <li>Seleccione un estudiante que tenga PIARs registrados</li>
                                    <li>El año y bimestre deben coincidir con un PIAR existente</li>
                                    <?php if ($sede_usuario !== 'Todas'): ?>
                                    <li>Está creando reuniones para la sede: <strong><?= $sede_usuario ?></strong></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-3">
                                <a href="<?= BASE_URL ?>sistema/modulos/piar/atencion_padres/atencion_padres.php" class="btn btn-secondary me-2">
                                    <i class="bi bi-arrow-left"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-primary" 
                                        <?= empty($estudiantes) ? 'disabled' : '' ?>>
                                    <i class="bi bi-plus-circle"></i> Crear Acta
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Información sobre sedes -->
                <?php if ($sede_usuario === 'Todas'): ?>
                <div class="card mt-3 border-info">
                    <div class="card-body">
                        <h6><i class="bi bi-buildings me-2 text-info"></i>Gestión Multi-sede</h6>
                        <p class="small mb-0">
                            Como superusuario, puede crear reuniones para estudiantes de todas las sedes. 
                            Use los badges de color azul para identificar la sede de cada estudiante.
                        </p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        // Verificar disponibilidad al cambiar cualquier campo
        $('#documento, #año, #bimestre').change(function() {
            const documento = $('#documento').val();
            const bimestre = $('#bimestre').val();
            const año = $('#año').val();
            
            if (documento && bimestre && año) {
                $.ajax({
                    url: 'verificar_atencion.php',
                    method: 'POST',
                    data: {
                        documento: documento,
                        bimestre: bimestre,
                        año: año
                    },
                    success: function(response) {
                        if (response.existe_piar) {
                            if (response.existe_atencion) {
                                alert('¡Atención! Ya existe una reunión para este estudiante en el bimestre ' + 
                                      bimestre + ' del año ' + año);
                                $('button[type="submit"]').prop('disabled', true);
                            } else {
                                $('button[type="submit"]').prop('disabled', false);
                            }
                        } else {
                            alert('No existe un PIAR para esta combinación');
                            $('button[type="submit"]').prop('disabled', true);
                        }
                    },
                    error: function() {
                        alert('Error al verificar la disponibilidad');
                    }
                });
            }
        });
        
        // Mejorar la experiencia del select de estudiantes
        $('#documento').focus(function() {
            $(this).attr('size', 6);
        }).blur(function() {
            $(this).attr('size', 1);
        }).change(function() {
            $(this).attr('size', 1);
        });
        
        // Validación del formulario
        $('#formReunion').submit(function(e) {
            const documento = $('#documento').val();
            const bimestre = $('#bimestre').val();
            const año = $('#año').val();
            
            if (!documento || !bimestre || !año) {
                e.preventDefault();
                alert('Por favor, complete todos los campos obligatorios');
                return false;
            }
            
            if ($('button[type="submit"]').prop('disabled')) {
                e.preventDefault();
                alert('No se puede crear la reunión. Verifique los datos ingresados.');
                return false;
            }
        });
    });
    </script>
</body>
</html>