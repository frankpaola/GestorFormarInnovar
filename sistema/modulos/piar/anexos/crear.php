<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
require_once '../../../core/sedes.php'; // Incluir el core de sedes
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// Obtener la sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);

// Procesar formulario si se envió
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $documento = $_POST['documento'];
    $bimestre = $_POST['bimestre'];
    $anio = $_POST['anio'];
    
    // Validar si ya existe PIAR para este periodo
    $stmt = $pdo->prepare("SELECT id FROM piars WHERE estudiante_documento = ? AND bimestre = ? AND año = ?");
    $stmt->execute([$documento, $bimestre, $anio]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = "Ya existe un PIAR para este estudiante en el bimestre $bimestre del año $anio";
        header('Location: ../../../roles/admin/piar/piar.php');
        exit;
    }
    
    // Verificar que el estudiante pertenece a la sede del usuario (si no es superusuario)
    if ($sede_usuario !== 'Todas') {
        $stmt = $pdo->prepare("SELECT sede FROM estudiantes WHERE documento = ?");
        $stmt->execute([$documento]);
        $estudiante_sede = $stmt->fetchColumn();
        
        if ($estudiante_sede !== $sede_usuario) {
            $_SESSION['error'] = "No puede crear PIARs para estudiantes de otras sedes";
            header('Location: ../../../roles/admin/piar/piar.php');
            exit;
        }
    }
    
    // Crear nuevo PIAR
    try {
        $stmt = $pdo->prepare("INSERT INTO piars (estudiante_documento, bimestre, año, creado_por) VALUES (?, ?, ?, ?)");
        $stmt->execute([$documento, $bimestre, $anio, $_SESSION['usuario_id']]);
        $piarId = $pdo->lastInsertId();
        
        $_SESSION['mensaje'] = "PIAR creado correctamente";
        header("Location: editar.php?id=$piarId");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al crear el PIAR: " . $e->getMessage();
        header('Location: ../../../roles/admin/piar/piar.php');
        exit;
    }
}

// Obtener lista de estudiantes filtrada por sede
$estudiantes_query = "SELECT documento, nombres, apellidos, sede FROM estudiantes";
$estudiantes_params = [];

if ($sede_usuario !== 'Todas') {
    $estudiantes_query .= " WHERE sede = ?";
    $estudiantes_params[] = $sede_usuario;
}

$estudiantes_query .= " ORDER BY nombres";
$estudiantes_stmt = $pdo->prepare($estudiantes_query);
$estudiantes_stmt->execute($estudiantes_params);
$estudiantes = $estudiantes_stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Crear Nuevo PIAR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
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
        .student-sede {
            font-size: 0.8rem;
            opacity: 0.7;
        }
        .form-text {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>
<body>
    <?php include '../../../templates/navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Crear Nuevo PIAR</h5>
                        <span class="sede-indicator">
                            <i class="bi bi-geo-alt me-1"></i><?= $sede_usuario ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <!-- Información de sede -->
                        <?php if ($sede_usuario !== 'Todas'): ?>
                        <div class="alert alert-info mb-4">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Filtrado por sede:</strong> Solo puede crear PIARs para estudiantes de 
                            <strong><?= $sede_usuario ?></strong>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-warning mb-4">
                            <i class="bi bi-building me-2"></i>
                            <strong>Vista completa:</strong> Puede crear PIARs para estudiantes de todas las sedes
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="documento" class="form-label">Seleccionar Estudiante</label>
                                <select class="form-select" id="documento" name="documento" required>
                                    <option value="">Seleccionar estudiante...</option>
                                    <?php if (empty($estudiantes)): ?>
                                        <option value="" disabled>No hay estudiantes registrados</option>
                                    <?php else: ?>
                                        <?php foreach ($estudiantes as $estudiante): ?>
                                            <option value="<?= $estudiante['documento'] ?>">
                                                <div class="student-option">
                                                    <div class="student-info">
                                                        <?= htmlspecialchars($estudiante['nombres'] . ' ' . $estudiante['apellidos']) ?> 
                                                        (<?= $estudiante['documento'] ?>)
                                                    </div>
                                                    <?php if ($sede_usuario === 'Todas'): ?>
                                                        <span class="badge badge-sede"><?= $estudiante['sede'] ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <div class="form-text">
                                    <span>
                                        <?php if (empty($estudiantes)): ?>
                                            No hay estudiantes registrados. 
                                        <?php else: ?>
                                            Mostrando <?= count($estudiantes) ?> estudiante(s)
                                        <?php endif; ?>
                                    </span>
                                    <a href="../estudiantes/crear.php" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-person-plus"></i> Registrar nuevo estudiante
                                    </a>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="bimestre" class="form-label">Bimestre</label>
                                    <select class="form-select" id="bimestre" name="bimestre" required>
                                        <option value="1">Bimestre 1</option>
                                        <option value="2">Bimestre 2</option>
                                        <option value="3">Bimestre 3</option>
                                        <option value="4">Bimestre 4</option>
                                    </select>
                                    <div class="form-text">
                                        <i class="bi bi-calendar-check"></i> Periodo académico
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="anio" class="form-label">Año</label>
                                    <input type="number" class="form-control" id="anio" name="anio" 
                                           min="<?= date('Y')-1 ?>" max="<?= date('Y')+1 ?>" 
                                           value="<?= date('Y') ?>" required>
                                    <div class="form-text">
                                        <i class="bi bi-calendar"></i> Año académico
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Información adicional -->
                            <div class="alert alert-light border mb-4">
                                <h6><i class="bi bi-lightbulb me-2"></i>Información importante:</h6>
                                <ul class="mb-0 small">
                                    <li>Verifique que el estudiante y el periodo sean correctos antes de crear el PIAR</li>
                                    <li>No se puede crear más de un PIAR por estudiante en el mismo bimestre y año</li>
                                    <li>Después de crear el PIAR, será redirigido para completar la información</li>
                                    <?php if ($sede_usuario !== 'Todas'): ?>
                                    <li>Está creando PIARs para la sede: <strong><?= $sede_usuario ?></strong></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="../../../roles/admin/piar/piar.php" class="btn btn-secondary me-2">
                                    <i class="bi bi-arrow-left"></i> Cancelar
                                </a>
                                <button type="submit" class="btn btn-primary" 
                                        <?= empty($estudiantes) ? 'disabled' : '' ?>>
                                    <i class="bi bi-plus-circle"></i> Crear PIAR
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
                            Como superusuario, puede crear PIARs para estudiantes de todas las sedes. 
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
        // Mejorar la experiencia del select de estudiantes
        document.addEventListener('DOMContentLoaded', function() {
            const selectDocumento = document.getElementById('documento');
            
            // Agregar búsqueda mejorada
            selectDocumento.addEventListener('focus', function() {
                this.size = 6; // Mostrar más opciones al enfocar
            });
            
            selectDocumento.addEventListener('blur', function() {
                this.size = 1;
            });
            
            selectDocumento.addEventListener('change', function() {
                this.size = 1;
            });
            
            // Validación en tiempo real
            const form = document.querySelector('form');
            form.addEventListener('submit', function(e) {
                const documento = selectDocumento.value;
                const bimestre = document.getElementById('bimestre').value;
                const anio = document.getElementById('anio').value;
                
                if (!documento) {
                    e.preventDefault();
                    alert('Por favor, seleccione un estudiante');
                    selectDocumento.focus();
                }
            });
        });
    </script>
</body>
</html>