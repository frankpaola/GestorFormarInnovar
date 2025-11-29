<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';
verificarRol(['superusuario','coordinador','orientador','docente','rectoria','gerencia']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Obtener ciudades para el filtro - FILTRADO POR SEDE
function obtenerCiudades($sede_usuario) {
    global $pdo;
    try {
        if ($sede_usuario === 'Todas') {
            $stmt = $pdo->query("SELECT DISTINCT ciudad FROM gf_cursos ORDER BY ciudad");
        } else {
            $stmt = $pdo->prepare("SELECT DISTINCT ciudad FROM gf_cursos WHERE ciudad = ? ORDER BY ciudad");
            $stmt->execute([$sede_usuario]);
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error BD: " . $e->getMessage());
        return [];
    }
}

// Procesar formulario
$mensaje_exito = '';
$mensaje_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $estudiante_id = $_POST['estudiante_id'] ?? '';
    $curso_id = $_POST['curso'] ?? ''; // ← NUEVO: Obtener el curso seleccionado
    $semana = $_POST['semana'] ?? '';
    $año = $_POST['año'] ?? '2025';
    $observaciones = $_POST['observaciones'] ?? '';
    
    if (empty($estudiante_id) || empty($curso_id) || empty($semana) || empty($observaciones)) {
        $mensaje_error = "Todos los campos son obligatorios";
    } else {
        try {
            // Buscar inscripción existente
            $stmt = $pdo->prepare("SELECT i.id FROM gf_inscripciones i WHERE i.estudiante_id = ? AND i.curso_id = ? LIMIT 1");
            $stmt->execute([$estudiante_id, $curso_id]);
            $inscripcion = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // ← NUEVO: Si no existe la inscripción, CREARLA automáticamente
            if (!$inscripcion) {
                $stmt = $pdo->prepare("INSERT INTO gf_inscripciones (estudiante_id, curso_id, fecha_inscripcion, estado) VALUES (?, ?, CURDATE(), 'activo')");
                $stmt->execute([$estudiante_id, $curso_id]);
                $inscripcion_id = $pdo->lastInsertId();
                
                error_log("✅ Inscripción creada automáticamente: Estudiante $estudiante_id en Curso $curso_id");
            } else {
                $inscripcion_id = $inscripcion['id'];
            }
            
            // Verificar si ya existe bitácora
            $stmt = $pdo->prepare("SELECT id FROM gf_bitacoras WHERE inscripcion_id = ? AND semana = ? AND año = ?");
            $stmt->execute([$inscripcion_id, $semana, $año]);
            $existe = $stmt->fetch();
            
            if ($existe) {
                $mensaje_error = "Ya existe una bitácora para este estudiante en la semana $semana del $año";
            } else {
                $stmt = $pdo->prepare("INSERT INTO gf_bitacoras (inscripcion_id, profesor_id, semana, año, observaciones, fecha_revision) VALUES (?, ?, ?, ?, ?, CURDATE())");
                $stmt->execute([$inscripcion_id, $usuario_id, $semana, $año, $observaciones]);
                
                $mensaje_exito = "Bitácora registrada exitosamente para la semana $semana del $año";
                $_POST = array();
            }
            
        } catch (Exception $e) {
            $mensaje_error = "Error al registrar bitácora: " . $e->getMessage();
        }
    }
}

$ciudades = obtenerCiudades($sede_usuario);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Bitácoras - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .form-container {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }
        .filter-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-left: 4px solid #4361ee;
        }
        .student-info {
            background: #e8f5e8;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            border: none;
            padding: 10px 30px;
            font-weight: 600;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #3a0ca3, #4361ee);
            transform: translateY(-2px);
        }
        .form-control:disabled, .form-select:disabled {
            background-color: #e9ecef;
            opacity: 1;
        }
        .sede-info {
            background: #e3f2fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #2196f3;
        }
    </style>
</head>
<body>
    <?php 
    if ($rol == 'superusuario') {
        include TEMPLATES_DIR . 'navbars/navbar_admin.php';
    } else if ($rol == 'profesor') {
        include TEMPLATES_DIR . 'templates/navbar_profesor.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-primary mb-1"><i class="fas fa-clipboard-list me-2"></i>Registro de Bitácoras</h2>
                <?php if ($sede_usuario !== 'Todas'): ?>
                    <span class="badge bg-info">
                        <i class="fas fa-map-marker-alt me-1"></i>Sede: <?php echo $sede_usuario; ?>
                    </span>
                <?php endif; ?>
            </div>
            <a href="dashboard_bitacoras.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver al Dashboard
            </a>
        </div>

        <?php if ($mensaje_exito): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $mensaje_exito; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($mensaje_error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $mensaje_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form id="bitacoraForm" method="POST">
                <div id="studentInfo" class="student-info">
                    <h6 class="mb-2"><i class="fas fa-user-graduate me-2"></i>Estudiante seleccionado:</h6>
                    <p id="studentName" class="mb-0 fw-bold"></p>
                </div>

                <div class="filter-section">
                    <h5 class="mb-3 text-primary"><i class="fas fa-filter me-2"></i>Filtros de Búsqueda</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Sede/Ciudad</label>
                            <select class="form-select" id="ciudad" name="ciudad" required <?php echo ($sede_usuario !== 'Todas') ? 'disabled' : ''; ?>>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                    <option value="">Seleccionar sede...</option>
                                    <?php foreach ($ciudades as $ciudad): ?>
                                        <option value="<?php echo $ciudad['ciudad']; ?>"><?php echo $ciudad['ciudad']; ?></option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="<?php echo $sede_usuario; ?>"><?php echo $sede_usuario; ?></option>
                                <?php endif; ?>
                            </select>
                            <?php if ($sede_usuario !== 'Todas'): ?>
                                <div class="form-text">Sede asignada automáticamente</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Grado</label>
                            <select class="form-select" id="grado" name="grado" required disabled>
                                <option value="">Primero seleccione sede</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Curso</label>
                            <select class="form-select" id="curso" name="curso" required disabled>
                                <option value="">Primero seleccione grado</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Estudiante</label>
                            <select class="form-select" id="estudiante" name="estudiante_id" required disabled>
                                <option value="">Primero seleccione curso</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mt-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Semana</label>
                        <select class="form-select" name="semana" required>
                            <option value="">Seleccionar semana...</option>
                            <?php for ($i = 1; $i <= 40; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo (isset($_POST['semana']) && $_POST['semana'] == $i) ? 'selected' : ''; ?>>Semana <?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Año</label>
                        <input type="number" class="form-control" name="año" value="2025" readonly style="background-color: #e9ecef;">
                        <div class="form-text">Año académico 2025</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Observaciones de la semana</label>
                        <textarea class="form-control" name="observaciones" rows="6" placeholder="Describa el progreso, comportamiento, logros o áreas de mejora del estudiante durante esta semana..." required><?php echo isset($_POST['observaciones']) ? $_POST['observaciones'] : ''; ?></textarea>
                        <div class="form-text">Registro semanal del seguimiento académico y comportamental del estudiante.</div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i>Guardar Bitácora
                    </button>
                    <button type="reset" class="btn btn-outline-secondary btn-lg ms-2" onclick="limpiarFormulario()">
                        <i class="fas fa-undo me-2"></i>Limpiar Formulario
                    </button>
                </div>
            </form>
        </div>
    </div>

<!-- Modal de Confirmación -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title" id="confirmModalLabel">
                    <i class="fas fa-exclamation-triangle me-2"></i>Confirmar Registro de Bitácora
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Por favor verifique que toda la información es correcta antes de guardar.</strong>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">INFORMACIÓN DEL ESTUDIANTE</h6>
                        <table class="table table-sm">
                            <tr>
                                <td class="fw-bold" width="40%">Estudiante:</td>
                                <td id="confirmEstudiante">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Sede:</td>
                                <td id="confirmSede">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Grado:</td>
                                <td id="confirmGrado">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Curso:</td>
                                <td id="confirmCurso">-</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">INFORMACIÓN DE LA BITÁCORA</h6>
                        <table class="table table-sm">
                            <tr>
                                <td class="fw-bold" width="40%">Semana:</td>
                                <td id="confirmSemana">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Año:</td>
                                <td id="confirmAnio">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Fecha:</td>
                                <td id="confirmFecha">-</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="mt-3">
                    <h6 class="fw-bold text-primary">OBSERVACIONES A REGISTRAR:</h6>
                    <div class="border rounded p-3 bg-light">
                        <p id="confirmObservaciones" class="mb-0"></p>
                    </div>
                </div>
                
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-shield-alt me-2"></i>
                    <strong>Advertencia:</strong> Una vez guardada, esta bitácora no podrá ser modificada. Verifique que toda la información es correcta.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-edit me-1"></i> Corregir Información
                </button>
                <button type="button" class="btn btn-success" id="confirmSaveBtn">
                    <i class="fas fa-check-circle me-1"></i> Sí, Guardar Bitácora
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Variables globales para almacenar la información de confirmación
    let currentFormData = null;

    // Mostrar nombre del estudiante seleccionado
    document.getElementById('estudiante').addEventListener('change', function() {
        const studentName = this.options[this.selectedIndex].text;
        if (this.value) {
            document.getElementById('studentName').textContent = studentName;
            document.getElementById('studentInfo').style.display = 'block';
        } else {
            document.getElementById('studentInfo').style.display = 'none';
        }
    });

    // Interceptar el envío del formulario
    document.getElementById('bitacoraForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validar que todos los campos estén llenos
        const estudianteSelect = document.getElementById('estudiante');
        const semanaSelect = document.querySelector('select[name="semana"]');
        const observacionesTextarea = document.querySelector('textarea[name="observaciones"]');
        
        if (!estudianteSelect.value || !semanaSelect.value || !observacionesTextarea.value.trim()) {
            alert('❌ Por favor complete todos los campos obligatorios antes de continuar.');
            return;
        }
        
        // Recolectar información para la confirmación
        currentFormData = {
            estudiante: document.getElementById('estudiante').options[document.getElementById('estudiante').selectedIndex].text,
            sede: document.getElementById('ciudad').options[document.getElementById('ciudad').selectedIndex].text,
            grado: document.getElementById('grado').options[document.getElementById('grado').selectedIndex].text,
            curso: document.getElementById('curso').options[document.getElementById('curso').selectedIndex].text,
            semana: document.querySelector('select[name="semana"]').value,
            año: document.querySelector('input[name="año"]').value,
            observaciones: document.querySelector('textarea[name="observaciones"]').value
        };
        
        // Llenar el modal de confirmación
        document.getElementById('confirmEstudiante').textContent = currentFormData.estudiante;
        document.getElementById('confirmSede').textContent = currentFormData.sede;
        document.getElementById('confirmGrado').textContent = currentFormData.grado;
        document.getElementById('confirmCurso').textContent = currentFormData.curso;
        document.getElementById('confirmSemana').textContent = `Semana ${currentFormData.semana}`;
        document.getElementById('confirmAnio').textContent = currentFormData.año;
        document.getElementById('confirmFecha').textContent = new Date().toLocaleDateString('es-ES', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        document.getElementById('confirmObservaciones').textContent = currentFormData.observaciones;
        
        // Mostrar el modal
        const confirmModal = new bootstrap.Modal(document.getElementById('confirmModal'));
        confirmModal.show();
    });

    // Confirmar el guardado
    document.getElementById('confirmSaveBtn').addEventListener('click', function() {
        // Ocultar el modal
        const confirmModal = bootstrap.Modal.getInstance(document.getElementById('confirmModal'));
        confirmModal.hide();
        
        // Mostrar mensaje de procesamiento
        const submitBtn = document.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Guardando...';
        submitBtn.disabled = true;
        
        // Enviar el formulario después de un breve delay para que se cierre el modal
        setTimeout(() => {
            document.getElementById('bitacoraForm').removeEventListener('submit', arguments.callee);
            document.getElementById('bitacoraForm').submit();
        }, 500);
    });

    // Función para cargar grados
    function cargarGrados(ciudad) {
        const gradoSelect = document.getElementById('grado');
        const cursoSelect = document.getElementById('curso');
        const estudianteSelect = document.getElementById('estudiante');
        
        if (ciudad) {
            console.log("Cargando grados para:", ciudad);
            
            fetch(`ajax_bitacoras.php?action=grados&ciudad=${encodeURIComponent(ciudad)}`)
                .then(response => response.json())
                .then(data => {
                    console.log("Grados recibidos:", data);
                    gradoSelect.innerHTML = '<option value="">Seleccionar grado...</option>';
                    if (data && data.length > 0) {
                        data.forEach(grado => {
                            gradoSelect.innerHTML += `<option value="${grado.grado}">${grado.grado}</option>`;
                        });
                        gradoSelect.disabled = false;
                    } else {
                        gradoSelect.innerHTML = '<option value="">No hay grados disponibles</option>';
                        gradoSelect.disabled = false;
                    }
                    cursoSelect.disabled = true;
                    estudianteSelect.disabled = true;
                    cursoSelect.innerHTML = '<option value="">Primero seleccione grado</option>';
                    estudianteSelect.innerHTML = '<option value="">Primero seleccione curso</option>';
                    document.getElementById('studentInfo').style.display = 'none';
                })
                .catch(error => {
                    console.error('Error:', error);
                    gradoSelect.innerHTML = '<option value="">Error al cargar grados</option>';
                    gradoSelect.disabled = false;
                });
        } else {
            resetFiltros();
        }
    }

    // Event listener para cambio de ciudad
    document.getElementById('ciudad').addEventListener('change', function() {
        cargarGrados(this.value);
    });

    document.getElementById('grado').addEventListener('change', function() {
        const ciudad = document.getElementById('ciudad').value;
        const grado = this.value;
        const cursoSelect = document.getElementById('curso');
        const estudianteSelect = document.getElementById('estudiante');
        
        if (ciudad && grado) {
            console.log("Buscando cursos para:", ciudad, grado);
            
            fetch(`ajax_bitacoras.php?action=cursos&ciudad=${encodeURIComponent(ciudad)}&grado=${encodeURIComponent(grado)}`)
                .then(response => response.json())
                .then(data => {
                    console.log("Cursos recibidos:", data);
                    cursoSelect.innerHTML = '<option value="">Seleccionar curso...</option>';
                    if (data && data.length > 0) {
                        data.forEach(curso => {
                            cursoSelect.innerHTML += `<option value="${curso.id}">${curso.nombre}</option>`;
                        });
                        cursoSelect.disabled = false;
                    } else {
                        cursoSelect.innerHTML = '<option value="">No hay cursos disponibles</option>';
                        cursoSelect.disabled = false;
                    }
                    estudianteSelect.disabled = true;
                    estudianteSelect.innerHTML = '<option value="">Primero seleccione curso</option>';
                    document.getElementById('studentInfo').style.display = 'none';
                })
                .catch(error => {
                    console.error('Error:', error);
                    cursoSelect.innerHTML = '<option value="">Error al cargar cursos</option>';
                    cursoSelect.disabled = false;
                });
        }
    });

    document.getElementById('curso').addEventListener('change', function() {
        const cursoId = this.value;
        const estudianteSelect = document.getElementById('estudiante');
        
        if (cursoId) {
            console.log("Buscando estudiantes para curso:", cursoId);
            
            fetch(`ajax_bitacoras.php?action=estudiantes&curso_id=${cursoId}`)
                .then(response => response.json())
                .then(data => {
                    console.log("Estudiantes recibidos:", data);
                    estudianteSelect.innerHTML = '<option value="">Seleccionar estudiante...</option>';
                    if (data && data.length > 0) {
                        data.forEach(estudiante => {
                            estudianteSelect.innerHTML += `<option value="${estudiante.id}">${estudiante.nombre_completo}</option>`;
                        });
                        estudianteSelect.disabled = false;
                    } else {
                        estudianteSelect.innerHTML = '<option value="">No hay estudiantes en este curso</option>';
                        estudianteSelect.disabled = false;
                    }
                    document.getElementById('studentInfo').style.display = 'none';
                })
                .catch(error => {
                    console.error('Error:', error);
                    estudianteSelect.innerHTML = '<option value="">Error al cargar estudiantes</option>';
                    estudianteSelect.disabled = false;
                });
        }
    });

    function resetFiltros() {
        document.getElementById('grado').disabled = true;
        document.getElementById('curso').disabled = true;
        document.getElementById('estudiante').disabled = true;
        document.getElementById('grado').innerHTML = '<option value="">Primero seleccione sede</option>';
        document.getElementById('curso').innerHTML = '<option value="">Primero seleccione grado</option>';
        document.getElementById('estudiante').innerHTML = '<option value="">Primero seleccione curso</option>';
        document.getElementById('studentInfo').style.display = 'none';
    }

    function limpiarFormulario() {
        document.getElementById('ciudad').value = '';
        resetFiltros();
        document.getElementById('studentInfo').style.display = 'none';
    }

    // Cargar automáticamente cuando la página se carga
    document.addEventListener('DOMContentLoaded', function() {
        const ciudadSelect = document.getElementById('ciudad');
        const sedeUsuario = '<?php echo $sede_usuario; ?>';
        
        // Si hay una sede asignada y no es "Todas", cargar grados automáticamente
        if (sedeUsuario !== 'Todas' && ciudadSelect.value) {
            console.log("Cargando grados automáticamente para sede:", sedeUsuario);
            setTimeout(() => {
                cargarGrados(ciudadSelect.value);
            }, 500);
        }
    });
</script>
</body>
</html>