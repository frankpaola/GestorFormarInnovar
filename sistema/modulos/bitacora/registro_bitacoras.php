<?php
// registro_bitacoras.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';
verificarRol(['superusuario','coordinador','orientador','docente','rectoria','gerencia','director_grado']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Configuración de subida de imágenes
$directorio_imagenes = '../../uploads/bitacoras/';
$max_tamano = 5 * 1024 * 1024; // 5MB
$extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif'];

// Crear directorio si no existe
if (!file_exists($directorio_imagenes)) {
    mkdir($directorio_imagenes, 0755, true);
}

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
    // Obtener datos del formulario
    $estudiantes_ids = $_POST['estudiantes_ids'] ?? [];
    $curso_id = $_POST['curso'] ?? '';
    $es_opcion_otro = ($curso_id === 'otro');
    $otra_asignatura = $_POST['otra_asignatura'] ?? '';
    $semana = $_POST['semana'] ?? '';
    $año = $_POST['año'] ?? '2025';
    $observaciones = $_POST['observaciones'] ?? '';
    $ciudad_filtro = $_POST['ciudad'] ?? $sede_usuario;
    $grado_filtro = $_POST['grado'] ?? '';

    // Validaciones
    if (empty($estudiantes_ids) || empty($semana) || empty($observaciones)) {
        $mensaje_error = "Estudiantes, semana y observaciones son obligatorios";
    } elseif ($es_opcion_otro && empty($otra_asignatura)) {
        $mensaje_error = "Debe especificar la asignatura cuando selecciona 'Otro'";
    } elseif (!$es_opcion_otro && empty($curso_id)) {
        $mensaje_error = "Debe seleccionar una asignatura";
    } else {
        try {
            // Procesar imagen si se subió
            $imagen_nombre = null;
            $imagen_tipo = null;
            $imagen_size = null;
            
            if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
                $archivo_temporal = $_FILES['imagen']['tmp_name'];
                $archivo_nombre = $_FILES['imagen']['name'];
                $archivo_tipo = $_FILES['imagen']['type'];
                $archivo_size = $_FILES['imagen']['size'];
                
                // Validar tamaño
                if ($archivo_size > $max_tamano) {
                    $mensaje_error = "La imagen es demasiado grande (máximo 5MB)";
                    throw new Exception($mensaje_error);
                }
                
                // Validar extensión
                $extension = strtolower(pathinfo($archivo_nombre, PATHINFO_EXTENSION));
                if (!in_array($extension, $extensiones_permitidas)) {
                    $mensaje_error = "Solo se permiten imágenes JPG, PNG o GIF";
                    throw new Exception($mensaje_error);
                }
                
                // Generar nombre único
                $imagen_nombre = uniqid('bitacora_', true) . '.' . $extension;
                $imagen_tipo = $archivo_tipo;
                $imagen_size = $archivo_size;
                
                // Mover archivo
                if (!move_uploaded_file($archivo_temporal, $directorio_imagenes . $imagen_nombre)) {
                    $mensaje_error = "Error al subir la imagen";
                    throw new Exception($mensaje_error);
                }
            }
            
            // Iniciar transacción
            $pdo->beginTransaction();
            
            // 1. Determinar curso real a usar
            $curso_id_actual = $curso_id;
            $nombre_curso_especial = '';
            
            if ($es_opcion_otro) {
                // Para cursos "Especiales", NO los guardamos en gf_cursos
                // En su lugar, usamos un curso especial predefinido o lo manejamos diferente
                $nombre_curso_especial = $otra_asignatura;
                
                // Buscar el curso especial "OTROS" o crear uno si no existe
                $stmt = $pdo->prepare("
                    SELECT id FROM gf_cursos 
                    WHERE nombre = 'OTROS' AND ciudad = ? 
                    AND categoria_nombre = 'Especial'
                    LIMIT 1
                ");
                $stmt->execute([$ciudad_filtro]);
                $curso_especial = $stmt->fetch();
                
                if (!$curso_especial) {
                    // Crear un solo curso especial para todos los "otros"
                    $stmt = $pdo->prepare("
                        INSERT INTO gf_cursos (nombre, ciudad, grado, categoria_nombre, moodle_id)
                        VALUES ('OTROS', ?, 'General', 'Especial', -1)
                    ");
                    $stmt->execute([$ciudad_filtro]);
                    $curso_id_actual = $pdo->lastInsertId();
                } else {
                    $curso_id_actual = $curso_especial['id'];
                }
            }
            
            // 2. Verificar que no haya bitácora duplicada para cada estudiante en la misma semana
            $es_multiple = (count($estudiantes_ids) > 1) ? 1 : 0;
            
            // Para cada estudiante, verificar duplicados
            foreach ($estudiantes_ids as $estudiante_id) {
                // Buscar inscripción para este estudiante y curso
                $stmt = $pdo->prepare("
                    SELECT i.id FROM gf_inscripciones i
                    WHERE i.estudiante_id = ? AND i.curso_id = ? 
                    LIMIT 1
                ");
                $stmt->execute([$estudiante_id, $curso_id_actual]);
                $inscripcion = $stmt->fetch();
                
                if ($inscripcion) {
                    // Verificar si ya existe bitácora para esta inscripción en esta semana
                    $stmt = $pdo->prepare("
                        SELECT b.id FROM gf_bitacoras b
                        WHERE b.inscripcion_id = ? 
                        AND b.semana = ? 
                        AND b.año = ?
                        LIMIT 1
                    ");
                    $stmt->execute([
                        $inscripcion['id'], 
                        $semana, 
                        $año
                    ]);
                    
                    if ($stmt->fetch()) {
                        throw new Exception("El estudiante ya tiene una bitácora registrada para esta semana.");
                    }
                }
            }
            
// 3. CREAR UNA SOLA BITÁCORA PARA TODOS LOS ESTUDIANTES
// Usar el primer estudiante como referencia principal
$estudiante_principal_id = $estudiantes_ids[0];
$es_multiple = (count($estudiantes_ids) > 1) ? 1 : 0;

// Buscar o crear inscripción para el estudiante principal
$stmt = $pdo->prepare("
    SELECT id FROM gf_inscripciones 
    WHERE estudiante_id = ? AND curso_id = ? 
    LIMIT 1
");
$stmt->execute([$estudiante_principal_id, $curso_id_actual]);
$inscripcion = $stmt->fetch();

if (!$inscripcion) {
    $stmt = $pdo->prepare("
        INSERT INTO gf_inscripciones (estudiante_id, curso_id, fecha_inscripcion) 
        VALUES (?, ?, CURDATE())
    ");
    $stmt->execute([$estudiante_principal_id, $curso_id_actual]);
    $inscripcion_id = $pdo->lastInsertId();
} else {
    $inscripcion_id = $inscripcion['id'];
}

// 4. CREAR UNA SOLA BITÁCORA
$stmt = $pdo->prepare("
    INSERT INTO gf_bitacoras 
    (inscripcion_id, profesor_id, semana, año, observaciones, 
     fecha_revision, es_otra_asignatura, otra_asignatura,
     imagen_nombre, imagen_tipo, imagen_size, es_multiple) 
    VALUES (?, ?, ?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    $inscripcion_id, 
    $usuario_id, 
    $semana, 
    $año, 
    $observaciones,
    $es_opcion_otro ? 1 : 0,
    $es_opcion_otro ? $nombre_curso_especial : '', 
    $imagen_nombre,
    $imagen_tipo,
    $imagen_size,
    $es_multiple
]);

$bitacora_id = $pdo->lastInsertId();

// 5. RELACIONAR TODOS LOS ESTUDIANTES CON ESTA BITÁCORA ÚNICA
foreach ($estudiantes_ids as $estudiante_id) {
    $stmt = $pdo->prepare("
        INSERT INTO gf_bitacoras_estudiantes (bitacora_id, estudiante_id)
        VALUES (?, ?)
    ");
    $stmt->execute([$bitacora_id, $estudiante_id]);
}
            
            // 4. Confirmar transacción
            $pdo->commit();
            
$num_estudiantes = count($estudiantes_ids);
$mensaje_exito = "Bitácora registrada exitosamente para $num_estudiantes estudiante(s) en la semana $semana del $año";
            
            // Limpiar formulario
            $_POST = array();
            $_FILES = array();
            
        } catch (Exception $e) {
            // Si hay error, revertir transacción si está activa
            try {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            } catch (Exception $rollback_error) {
                error_log("Error en rollback: " . $rollback_error->getMessage());
            }
            
            // Eliminar imagen si se subió pero hubo error
            if ($imagen_nombre && file_exists($directorio_imagenes . $imagen_nombre)) {
                unlink($directorio_imagenes . $imagen_nombre);
            }
            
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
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
        .students-info {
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
        .select2-container--bootstrap-5 .select2-selection--multiple {
            min-height: 42px;
        }
        .imagen-preview {
            max-width: 200px;
            max-height: 200px;
            border: 2px dashed #ccc;
            border-radius: 8px;
            padding: 5px;
            display: none;
        }
        .warning-note {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 10px;
            margin-top: 10px;
            font-size: 0.9em;
        }
        .otro-asignatura {
            margin-top: 10px;
            display: none;
        }
        .sp-periodo {
            background-color: #e8f4f8;
            color: #0c5460;
            font-weight: bold;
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
                <h2 class="text-primary mb-1">Registro de Bitácoras</h2>
                <?php if ($sede_usuario !== 'Todas'): ?>
                    <span class="badge bg-info">
                        Sede: <?php echo $sede_usuario; ?>
                    </span>
                <?php endif; ?>
            </div>
            <a href="dashboard_bitacoras.php" class="btn btn-outline-secondary">
                Volver al Dashboard
            </a>
        </div>

        <?php if ($mensaje_exito): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $mensaje_exito; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($mensaje_error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $mensaje_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form id="bitacoraForm" method="POST" enctype="multipart/form-data">
                <div id="studentsInfo" class="students-info">
                    <h6 class="mb-2">Estudiantes seleccionados:</h6>
                    <div id="selectedStudentsList" class="mb-0 fw-bold"></div>
                </div>

                <div class="filter-section">
                    <h5 class="mb-3 text-primary">Filtros de Búsqueda</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Sede/Ciudad</label>
                            <select class="form-select" id="ciudad" name="ciudad" required <?php echo ($sede_usuario !== 'Todas') ? 'disabled' : ''; ?>>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                    <option value="">Seleccionar sede...</option>
                                    <?php foreach ($ciudades as $ciudad): ?>
                                        <option value="<?php echo $ciudad['ciudad']; ?>" <?php echo isset($_POST['ciudad']) && $_POST['ciudad'] == $ciudad['ciudad'] ? 'selected' : ''; ?>>
                                            <?php echo $ciudad['ciudad']; ?>
                                        </option>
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
                            <label class="form-label fw-bold">Asignatura</label>
                            <div>
                                <select class="form-select" id="curso" name="curso" disabled>
                                    <option value="">Seleccionar asignatura...</option>
                                    <option value="otro" <?php echo isset($_POST['es_opcion_otro']) ? 'selected' : ''; ?>>Otro (Especificar)</option>
                                </select>
                                <div id="otroAsignatura" class="otro-asignatura">
                                    <label class="form-label fw-bold mt-2">Especificar</label>
                                    <input type="text" class="form-control" id="otra_asignatura" name="otra_asignatura" 
                                           placeholder="Ej: Recreo, Actividad Especial, etc." value="<?php echo isset($_POST['otra_asignatura']) ? htmlspecialchars($_POST['otra_asignatura']) : ''; ?>">
                                    <div class="form-text">Nota: Esto se guardará como actividad especial, no como asignatura regular.</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Estudiantes (puede seleccionar varios)</label>
                            <select class="form-select" id="estudiantes" name="estudiantes_ids[]" multiple="multiple" required disabled>
                                <option value="">Primero seleccione curso</option>
                            </select>
                            <div class="form-text">Ctrl+clic para seleccionar múltiples estudiantes</div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mt-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Semana</label>
                        <select class="form-select" id="semana" name="semana" required>
                            <option value="">Seleccionar semana...</option>
                            <?php
                            // Generar semanas con los periodos especiales
                            for ($i = 1; $i <= 40; $i++):
                                // Agregar periodos especiales
                                if ($i == 8) {
                                    echo '<option value="sp1" class="sp-periodo"' . (isset($_POST['semana']) && $_POST['semana'] == 'sp1' ? ' selected' : '') . '>SP Primer Periodo</option>';
                                } elseif ($i == 16) {
                                    echo '<option value="sp2" class="sp-periodo"' . (isset($_POST['semana']) && $_POST['semana'] == 'sp2' ? ' selected' : '') . '>SP Segundo Periodo</option>';
                                } elseif ($i == 24) {
                                    echo '<option value="sp3" class="sp-periodo"' . (isset($_POST['semana']) && $_POST['semana'] == 'sp3' ? ' selected' : '') . '>SP Tercer Periodo</option>';
                                } elseif ($i == 32) {
                                    echo '<option value="sp4" class="sp-periodo"' . (isset($_POST['semana']) && $_POST['semana'] == 'sp4' ? ' selected' : '') . '>SP Cuarto Periodo</option>';
                                }
                            ?>
                                <option value="<?php echo $i; ?>" <?php echo (isset($_POST['semana']) && $_POST['semana'] == $i) ? 'selected' : ''; ?>>
                                    Semana <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Año</label>
                        <input type="number" class="form-control" name="año" value="2025" readonly style="background-color: #e9ecef;">
                        <div class="form-text">Año académico 2025</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Imagen (Opcional)</label>
                        <input type="file" class="form-control" id="imagen" name="imagen" accept="image/*">
                        <div class="warning-note">
                            El material aquí subido no debe ser sensible y el uso de este material es para uso institucional interno, no se puede divulgar este material fotográfico.
                        </div>
                        <img id="imagenPreview" class="imagen-preview mt-2" src="#" alt="Vista previa">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-bold">Observaciones de la semana</label>
                        <textarea class="form-control" name="observaciones" rows="6" placeholder="Describa el progreso, comportamiento, logros o áreas de mejora del estudiante durante esta semana..." required><?php echo isset($_POST['observaciones']) ? htmlspecialchars($_POST['observaciones']) : ''; ?></textarea>
                        <div class="form-text">Registro semanal del seguimiento académico y comportamental del estudiante.</div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-primary btn-lg">
                        Guardar Bitácora
                    </button>
                    <button type="reset" class="btn btn-outline-secondary btn-lg ms-2" onclick="limpiarFormulario()">
                        Limpiar Formulario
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
                    Confirmar Registro de Bitácora
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <strong>Por favor verifique que toda la información es correcta antes de guardar.</strong>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">INFORMACIÓN DE LOS ESTUDIANTES</h6>
                        <table class="table table-sm">
                            <tr>
                                <td class="fw-bold" width="40%">Estudiantes:</td>
                                <td id="confirmEstudiantes">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Cantidad:</td>
                                <td id="confirmCantidad">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Sede:</td>
                                <td id="confirmSede">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Grado:</td>
                                <td id="confirmGrado">-</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">INFORMACIÓN DE LA BITÁCORA</h6>
                        <table class="table table-sm">
                            <tr>
                                <td class="fw-bold" width="40%">Asignatura:</td>
                                <td id="confirmAsignatura">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Semana:</td>
                                <td id="confirmSemana">-</td>
                            </tr>
                            <tr>
                                <td class="fw-bold">Año:</td>
                                <td id="confirmAnio">-</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <div class="mt-3" id="confirmImagenContainer" style="display: none;">
                    <h6 class="fw-bold text-primary">IMAGEN A SUBIR:</h6>
                    <img id="confirmImagen" class="img-thumbnail" style="max-height: 150px;">
                </div>
                
                <div class="mt-3">
                    <h6 class="fw-bold text-primary">OBSERVACIONES A REGISTRAR:</h6>
                    <div class="border rounded p-3 bg-light">
                        <p id="confirmObservaciones" class="mb-0"></p>
                    </div>
                </div>
                
                <div class="alert alert-warning mt-3">
                    <strong>Advertencia:</strong> Una vez guardada, esta bitácora no podrá ser modificada. Verifique que toda la información es correcta.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Corregir Información
                </button>
                <button type="button" class="btn btn-success" id="confirmSaveBtn">
                    Sí, Guardar Bitácora
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Inicializar Select2
    $(document).ready(function() {
        $('#estudiantes').select2({
            theme: 'bootstrap-5',
            placeholder: 'Seleccionar estudiantes...',
            allowClear: true
        });
        
        // Si ya hay estudiantes seleccionados (después de error), mostrarlos
        <?php if (isset($_POST['estudiantes_ids']) && !empty($_POST['estudiantes_ids'])): ?>
            $('#estudiantes').val(<?php echo json_encode($_POST['estudiantes_ids']); ?>).trigger('change');
            actualizarEstudiantesSeleccionados();
        <?php endif; ?>
    });

    // Variables globales
    let currentFormData = null;

    // Mostrar estudiantes seleccionados
    function actualizarEstudiantesSeleccionados() {
        const selectedStudents = $('#estudiantes').select2('data');
        const studentsInfo = $('#studentsInfo');
        const studentsList = $('#selectedStudentsList');
        
        if (selectedStudents.length > 0) {
            let html = '<ul class="mb-0">';
            selectedStudents.forEach(student => {
                html += `<li>${student.text}</li>`;
            });
            html += '</ul>';
            
            studentsList.html(html);
            studentsInfo.show();
        } else {
            studentsInfo.hide();
        }
    }

    $('#estudiantes').on('change', actualizarEstudiantesSeleccionados);

    // Manejar cambio en el select de asignatura
    document.getElementById('curso').addEventListener('change', function() {
        const otroAsignaturaDiv = document.getElementById('otroAsignatura');
        const otraAsignaturaInput = document.getElementById('otra_asignatura');
        
        if (this.value === 'otro') {
            otroAsignaturaDiv.style.display = 'block';
            otraAsignaturaInput.required = true;
        } else {
            otroAsignaturaDiv.style.display = 'none';
            otraAsignaturaInput.required = false;
        }
    });

    // Si ya se seleccionó "Otro" antes, mostrarlo
    <?php if (isset($_POST['curso']) && $_POST['curso'] === 'otro'): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const otroAsignaturaDiv = document.getElementById('otroAsignatura');
            if (otroAsignaturaDiv) {
                otroAsignaturaDiv.style.display = 'block';
            }
        });
    <?php endif; ?>

    // Vista previa de imagen
    document.getElementById('imagen').addEventListener('change', function(e) {
        const preview = document.getElementById('imagenPreview');
        const file = e.target.files[0];
        
        if (file) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
            
            reader.readAsDataURL(file);
        } else {
            preview.style.display = 'none';
        }
    });

    // Interceptar el envío del formulario
    document.getElementById('bitacoraForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validar que todos los campos estén llenos
        const estudiantesSelect = document.getElementById('estudiantes');
        const semanaSelect = document.getElementById('semana');
        const observacionesTextarea = document.querySelector('textarea[name="observaciones"]');
        const cursoSelect = document.getElementById('curso');
        const otraAsignaturaInput = document.getElementById('otra_asignatura');
        
        // Validar estudiantes
        const selectedEstudiantes = $('#estudiantes').val();
        if (!selectedEstudiantes || selectedEstudiantes.length === 0) {
            alert('Por favor seleccione al menos un estudiante.');
            return;
        }
        
        // Validar semana
        if (!semanaSelect.value) {
            alert('Por favor seleccione una semana.');
            return;
        }
        
        // Validar observaciones
        if (!observacionesTextarea.value.trim()) {
            alert('Por favor ingrese las observaciones.');
            return;
        }
        
        // Validar asignatura
        if (cursoSelect.value === 'otro' && !otraAsignaturaInput.value.trim()) {
            alert('Por favor especifique la asignatura.');
            return;
        } else if (cursoSelect.value === '' || (cursoSelect.value !== 'otro' && cursoSelect.value === '')) {
            alert('Por favor seleccione una asignatura.');
            return;
        }
        
        // Recolectar información para la confirmación
        const selectedOptions = $('#estudiantes').select2('data');
        const estudiantesNombres = selectedOptions.map(est => est.text).join(', ');
        
        currentFormData = {
            estudiantes: estudiantesNombres,
            cantidad: selectedOptions.length,
            sede: document.getElementById('ciudad').options[document.getElementById('ciudad').selectedIndex].text,
            grado: document.getElementById('grado').options[document.getElementById('grado').selectedIndex].text,
            asignatura: cursoSelect.value === 'otro' ? 'Otro: ' + otraAsignaturaInput.value : 
                        document.getElementById('curso').options[document.getElementById('curso').selectedIndex].text,
            semana: semanaSelect.options[semanaSelect.selectedIndex].text,
            año: document.querySelector('input[name="año"]').value,
            observaciones: observacionesTextarea.value,
            imagen: document.getElementById('imagen').files[0]
        };
        
        // Llenar el modal de confirmación
        document.getElementById('confirmEstudiantes').textContent = currentFormData.estudiantes;
        document.getElementById('confirmCantidad').textContent = currentFormData.cantidad;
        document.getElementById('confirmSede').textContent = currentFormData.sede;
        document.getElementById('confirmGrado').textContent = currentFormData.grado;
        document.getElementById('confirmAsignatura').textContent = currentFormData.asignatura;
        document.getElementById('confirmSemana').textContent = currentFormData.semana;
        document.getElementById('confirmAnio').textContent = currentFormData.año;
        document.getElementById('confirmObservaciones').textContent = currentFormData.observaciones;
        
        // Mostrar imagen si hay una
        const imagenPreview = document.getElementById('imagenPreview');
        const confirmImagenContainer = document.getElementById('confirmImagenContainer');
        const confirmImagen = document.getElementById('confirmImagen');
        
        if (imagenPreview.style.display !== 'none') {
            confirmImagen.src = imagenPreview.src;
            confirmImagenContainer.style.display = 'block';
        } else {
            confirmImagenContainer.style.display = 'none';
        }
        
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
        submitBtn.innerHTML = 'Guardando...';
        submitBtn.disabled = true;
        
        // Enviar el formulario después de un breve delay
        setTimeout(() => {
            document.getElementById('bitacoraForm').submit();
        }, 500);
    });

    // Función para cargar grados
    function cargarGrados(ciudad) {
        const gradoSelect = document.getElementById('grado');
        const cursoSelect = document.getElementById('curso');
        const estudiantesSelect = document.getElementById('estudiantes');
        
        if (ciudad) {
            fetch(`ajax_bitacoras.php?action=grados&ciudad=${encodeURIComponent(ciudad)}`)
                .then(response => response.json())
                .then(data => {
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
                    estudiantesSelect.disabled = true;
                    cursoSelect.innerHTML = '<option value="">Seleccionar asignatura...</option><option value="otro">Otro (Especificar)</option>';
                    document.getElementById('otroAsignatura').style.display = 'none';
                    $('#estudiantes').val(null).trigger('change');
                    $('#estudiantes').prop('disabled', true);
                    document.getElementById('studentsInfo').style.display = 'none';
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
        const estudiantesSelect = document.getElementById('estudiantes');
        
        if (ciudad && grado) {
            fetch(`ajax_bitacoras.php?action=cursos&ciudad=${encodeURIComponent(ciudad)}&grado=${encodeURIComponent(grado)}`)
                .then(response => response.json())
                .then(data => {
                    cursoSelect.innerHTML = '<option value="">Seleccionar asignatura...</option>';
                    if (data && data.length > 0) {
                        data.forEach(curso => {
                            cursoSelect.innerHTML += `<option value="${curso.id}">${curso.nombre}</option>`;
                        });
                    }
                    // Siempre agregar la opción "Otro"
                    cursoSelect.innerHTML += '<option value="otro">Otro (Especificar)</option>';
                    cursoSelect.disabled = false;
                    
                    estudiantesSelect.disabled = true;
                    $('#estudiantes').val(null).trigger('change');
                    $('#estudiantes').prop('disabled', true);
                    document.getElementById('studentsInfo').style.display = 'none';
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
        const estudiantesSelect = document.getElementById('estudiantes');
        const ciudad = document.getElementById('ciudad').value;
        const grado = document.getElementById('grado').value;
        
        // Si es "otro", cargar todos los estudiantes del grado
        if (cursoId === 'otro') {
            if (ciudad && grado) {
                fetch(`ajax_bitacoras.php?action=todos_estudiantes&ciudad=${encodeURIComponent(ciudad)}&grado=${encodeURIComponent(grado)}`)
                    .then(response => response.json())
                    .then(data => {
                        $('#estudiantes').empty();
                        if (data && data.length > 0) {
                            data.forEach(estudiante => {
                                const option = new Option(estudiante.nombre_completo, estudiante.id, false, false);
                                $('#estudiantes').append(option);
                            });
                        } else {
                            $('#estudiantes').append(new Option('No hay estudiantes disponibles', ''));
                        }
                        $('#estudiantes').val(null).trigger('change');
                        $('#estudiantes').prop('disabled', false);
                        document.getElementById('studentsInfo').style.display = 'none';
                    });
            }
            return;
        }
        
        // Si es un curso normal, cargar estudiantes de ese curso
        if (cursoId && cursoId !== 'otro') {
            fetch(`ajax_bitacoras.php?action=estudiantes&curso_id=${cursoId}`)
                .then(response => response.json())
                .then(data => {
                    $('#estudiantes').empty();
                    if (data && data.length > 0) {
                        data.forEach(estudiante => {
                            const option = new Option(estudiante.nombre_completo, estudiante.id, false, false);
                            $('#estudiantes').append(option);
                        });
                    } else {
                        $('#estudiantes').append(new Option('No hay estudiantes en este curso', ''));
                    }
                    $('#estudiantes').val(null).trigger('change');
                    $('#estudiantes').prop('disabled', false);
                    document.getElementById('studentsInfo').style.display = 'none';
                })
                .catch(error => {
                    console.error('Error:', error);
                    $('#estudiantes').html('<option value="">Error al cargar estudiantes</option>');
                    $('#estudiantes').prop('disabled', false);
                });
        }
    });

    function resetFiltros() {
        document.getElementById('grado').disabled = true;
        document.getElementById('curso').disabled = true;
        document.getElementById('estudiantes').disabled = true;
        document.getElementById('grado').innerHTML = '<option value="">Primero seleccione sede</option>';
        document.getElementById('curso').innerHTML = '<option value="">Seleccionar asignatura...</option><option value="otro">Otro (Especificar)</option>';
        document.getElementById('otroAsignatura').style.display = 'none';
        $('#estudiantes').html('<option value="">Primero seleccione curso</option>');
        $('#estudiantes').val(null).trigger('change');
        document.getElementById('studentsInfo').style.display = 'none';
    }

    function limpiarFormulario() {
        document.getElementById('ciudad').value = '';
        resetFiltros();
        document.getElementById('studentsInfo').style.display = 'none';
        document.getElementById('imagenPreview').style.display = 'none';
        document.getElementById('imagen').value = '';
    }

    // Cargar automáticamente cuando la página se carga
    document.addEventListener('DOMContentLoaded', function() {
        const ciudadSelect = document.getElementById('ciudad');
        const sedeUsuario = '<?php echo $sede_usuario; ?>';
        
        // Si hay una sede asignada y no es "Todas", cargar grados automáticamente
        if (sedeUsuario !== 'Todas' && ciudadSelect.value) {
            setTimeout(() => {
                cargarGrados(ciudadSelect.value);
            }, 500);
        }
        
        // Si ya hay datos en el formulario (después de error), cargar los filtros
        <?php if (isset($_POST['ciudad']) && !empty($_POST['ciudad'])): ?>
            cargarGrados('<?php echo $_POST['ciudad']; ?>');
        <?php endif; ?>
        
        <?php if (isset($_POST['grado']) && !empty($_POST['grado'])): ?>
            setTimeout(() => {
                document.getElementById('grado').value = '<?php echo $_POST['grado']; ?>';
                const ciudad = document.getElementById('ciudad').value;
                const grado = '<?php echo $_POST['grado']; ?>';
                const cursoSelect = document.getElementById('curso');
                
                if (ciudad && grado) {
                    fetch(`ajax_bitacoras.php?action=cursos&ciudad=${encodeURIComponent(ciudad)}&grado=${encodeURIComponent(grado)}`)
                        .then(response => response.json())
                        .then(data => {
                            cursoSelect.innerHTML = '<option value="">Seleccionar asignatura...</option>';
                            if (data && data.length > 0) {
                                data.forEach(curso => {
                                    const selected = ('<?php echo $_POST['curso'] ?? ''; ?>' == curso.id) ? 'selected' : '';
                                    cursoSelect.innerHTML += `<option value="${curso.id}" ${selected}>${curso.nombre}</option>`;
                                });
                            }
                            cursoSelect.innerHTML += '<option value="otro" <?php echo isset($_POST['es_opcion_otro']) ? 'selected' : ''; ?>>Otro (Especificar)</option>';
                            cursoSelect.disabled = false;
                            
                            // Si ya se seleccionó un curso, cargar estudiantes
                            <?php if (isset($_POST['curso']) && $_POST['curso'] != 'otro'): ?>
                                setTimeout(() => {
                                    document.getElementById('curso').value = '<?php echo $_POST['curso']; ?>';
                                    document.getElementById('curso').dispatchEvent(new Event('change'));
                                }, 100);
                            <?php elseif (isset($_POST['es_opcion_otro'])): ?>
                                setTimeout(() => {
                                    document.getElementById('curso').value = 'otro';
                                    document.getElementById('curso').dispatchEvent(new Event('change'));
                                }, 100);
                            <?php endif; ?>
                        });
                }
            }, 600);
        <?php endif; ?>
    });
</script>
</body>
</html>