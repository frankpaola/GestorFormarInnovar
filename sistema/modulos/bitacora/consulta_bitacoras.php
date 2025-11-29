<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';
verificarRol(['superusuario','coordinador','orientador','docente','rectoria','gerencia']);

// PARA EL NAVBAR: usar la variable original
$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';

// PARA EL BOTÓN DE ELIMINAR: usar la variable correcta de auth.php
$rol_para_eliminar = isset($_SESSION['usuario_rol']) ? $_SESSION['usuario_rol'] : 'superusuario';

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

// Obtener bitácoras según filtros - CON FILTRO DE SEDE
function obtenerBitacoras($filtros = [], $sede_usuario) {
    global $pdo;
    
    $whereConditions = [];
    $params = [];
    
    $sql = "
        SELECT 
            b.id,
            b.semana,
            b.año,
            b.observaciones,
            b.fecha_revision,
            b.creado_en,
            e.nombre_completo as estudiante_nombre,
            c.nombre as curso_nombre,
            c.ciudad,
            c.grado
        FROM gf_bitacoras b
        JOIN gf_inscripciones i ON b.inscripcion_id = i.id
        JOIN gf_estudiantes e ON i.estudiante_id = e.id
        JOIN gf_cursos c ON i.curso_id = c.id
    ";
    
    // Aplicar filtro de sede automáticamente
    if ($sede_usuario !== 'Todas') {
        $whereConditions[] = "c.ciudad = ?";
        $params[] = $sede_usuario;
    }
    
    // Añadir filtros adicionales si existen
    if (!empty($filtros['ciudad'])) {
        $whereConditions[] = "c.ciudad = ?";
        $params[] = $filtros['ciudad'];
    }
    
    if (!empty($filtros['grado'])) {
        $whereConditions[] = "c.grado = ?";
        $params[] = $filtros['grado'];
    }
    
    if (!empty($filtros['curso_id'])) {
        $whereConditions[] = "c.id = ?";
        $params[] = $filtros['curso_id'];
    }
    
    if (!empty($filtros['estudiante_id'])) {
        $whereConditions[] = "e.id = ?";
        $params[] = $filtros['estudiante_id'];
    }
    
    if (!empty($filtros['semana'])) {
        $whereConditions[] = "b.semana = ?";
        $params[] = $filtros['semana'];
    }
    
    // Siempre filtrar por 2025
    $whereConditions[] = "b.año = ?";
    $params[] = '2025';
    
    // Añadir WHERE si hay condiciones
    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(" AND ", $whereConditions);
    }
    
    // Ordenar
    $sql .= " ORDER BY b.año DESC, b.semana DESC, b.creado_en DESC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error obteniendo bitácoras: " . $e->getMessage());
        return [];
    }
}

// Procesar filtros
$filtros = [
    'ciudad' => $_GET['ciudad'] ?? '',
    'grado' => $_GET['grado'] ?? '',
    'curso_id' => $_GET['curso_id'] ?? '',
    'estudiante_id' => $_GET['estudiante_id'] ?? '',
    'semana' => $_GET['semana'] ?? '',
    'año' => $_GET['año'] ?? '2025'
];

$bitacoras = obtenerBitacoras($filtros, $sede_usuario);
$ciudades = obtenerCiudades($sede_usuario);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulta de Bitácoras - Gestor Formar Innovar</title>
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
        .bitacora-card {
            border-left: 4px solid #4361ee;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        .bitacora-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .observaciones {
            background: #f8f9fa;
            border-radius: 5px;
            padding: 1rem;
            margin-top: 0.5rem;
        }
        .badge-semana {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
        }
        .btn-primary {
            background: linear-gradient(135deg, #4361ee, #3a0ca3);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #3a0ca3, #4361ee);
            transform: translateY(-1px);
        }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #dee2e6;
        }
        .sede-info {
            background: #e3f2fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #2196f3;
        }
        .admin-actions {
            border-top: 1px dashed #dc3545;
            padding-top: 1rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <?php 
    // NAVBAR ORIGINAL - SIN CAMBIOS
    if ($rol == 'superusuario') {
        include TEMPLATES_DIR . 'navbars/navbar_admin.php';
    } else if (in_array($rol, ['gerencia', 'rectoria'])) {
        include TEMPLATES_DIR . 'templates/navbar_administrativo.php';
    } else if ($rol == 'profesor') {
        include TEMPLATES_DIR . 'templates/navbar_profesor.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="text-primary mb-1"><i class="fas fa-search me-2"></i>Consulta de Bitácoras</h2>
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

        <div class="form-container">
            <form method="GET" id="filtroForm">
                <div class="filter-section">
                    <h5 class="mb-3 text-primary"><i class="fas fa-filter me-2"></i>Filtros de Búsqueda</h5>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Sede/Ciudad</label>
                            <select class="form-select" id="ciudad" name="ciudad" <?php echo ($sede_usuario !== 'Todas') ? 'disabled' : ''; ?>>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                    <option value="">Todas las sedes</option>
                                    <?php foreach ($ciudades as $ciudad): ?>
                                        <option value="<?php echo $ciudad['ciudad']; ?>" <?php echo ($filtros['ciudad'] == $ciudad['ciudad']) ? 'selected' : ''; ?>>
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
                            <select class="form-select" id="grado" name="grado" <?php echo empty($filtros['ciudad']) ? 'disabled' : ''; ?>>
                                <option value="">Todos los grados</option>
                                <?php if (!empty($filtros['ciudad'])): ?>
                                    <?php 
                                    $grados_stmt = $pdo->prepare("SELECT DISTINCT grado FROM gf_cursos WHERE ciudad = ? ORDER BY grado");
                                    $grados_stmt->execute([$filtros['ciudad']]);
                                    $grados = $grados_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($grados as $grado): ?>
                                        <option value="<?php echo $grado['grado']; ?>" <?php echo ($filtros['grado'] == $grado['grado']) ? 'selected' : ''; ?>>
                                            <?php echo $grado['grado']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Semana</label>
                            <select class="form-select" name="semana">
                                <option value="">Todas las semanas</option>
                                <?php for ($i = 1; $i <= 40; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($filtros['semana'] == $i) ? 'selected' : ''; ?>>
                                        Semana <?php echo $i; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Año</label>
                            <select class="form-select" name="año">
                                <option value="2025" <?php echo ($filtros['año'] == '2025') ? 'selected' : ''; ?>>2025</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Curso</label>
                            <select class="form-select" id="curso" name="curso_id" <?php echo (empty($filtros['ciudad']) || empty($filtros['grado'])) ? 'disabled' : ''; ?>>
                                <option value="">Todos los cursos</option>
                                <?php if (!empty($filtros['ciudad']) && !empty($filtros['grado'])): ?>
                                    <?php 
                                    $cursos_stmt = $pdo->prepare("SELECT id, nombre FROM gf_cursos WHERE ciudad = ? AND grado = ? ORDER BY nombre");
                                    $cursos_stmt->execute([$filtros['ciudad'], $filtros['grado']]);
                                    $cursos = $cursos_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($cursos as $curso): ?>
                                        <option value="<?php echo $curso['id']; ?>" <?php echo ($filtros['curso_id'] == $curso['id']) ? 'selected' : ''; ?>>
                                            <?php echo $curso['nombre']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Estudiante</label>
                            <select class="form-select" id="estudiante" name="estudiante_id" <?php echo empty($filtros['curso_id']) ? 'disabled' : ''; ?>>
                                <option value="">Todos los estudiantes</option>
                                <?php if (!empty($filtros['curso_id'])): ?>
                                    <?php 
                                    $estudiantes_stmt = $pdo->prepare("
                                        SELECT e.id, e.nombre_completo 
                                        FROM gf_estudiantes e
                                        JOIN gf_inscripciones i ON e.id = i.estudiante_id
                                        WHERE i.curso_id = ?
                                        ORDER BY e.nombre_completo
                                    ");
                                    $estudiantes_stmt->execute([$filtros['curso_id']]);
                                    $estudiantes = $estudiantes_stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($estudiantes as $est): ?>
                                        <option value="<?php echo $est['id']; ?>" <?php echo ($filtros['estudiante_id'] == $est['id']) ? 'selected' : ''; ?>>
                                            <?php echo $est['nombre_completo']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Buscar Bitácoras
                        </button>
                        <a href="consulta_bitacoras.php" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-undo me-2"></i>Limpiar Filtros
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="form-container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-primary mb-0">
                    <i class="fas fa-list me-2"></i>Resultados de la Búsqueda
                    <span class="badge bg-primary ms-2"><?php echo count($bitacoras); ?> registros</span>
                </h5>
            </div>

            <?php if (empty($bitacoras)): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h4>No se encontraron bitácoras</h4>
                    <p class="text-muted">No hay registros que coincidan con los filtros seleccionados.</p>
                </div>
            <?php else: ?>
                <?php foreach ($bitacoras as $bitacora): ?>
                    <div class="card bitacora-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="card-title mb-1">
                                        <i class="fas fa-user-graduate me-2 text-primary"></i>
                                        <?php echo htmlspecialchars($bitacora['estudiante_nombre']); ?>
                                    </h6>
                                    <p class="text-muted mb-1 small">
                                        <i class="fas fa-book me-1"></i><?php echo htmlspecialchars($bitacora['curso_nombre']); ?> | 
                                        <i class="fas fa-graduation-cap me-1"></i><?php echo htmlspecialchars($bitacora['grado']); ?> | 
                                        <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($bitacora['ciudad']); ?>
                                    </p>
                                </div>
                                <div class="text-end">
                                    <span class="badge badge-semana">Semana <?php echo $bitacora['semana']; ?></span>
                                    <span class="badge bg-secondary"><?php echo $bitacora['año']; ?></span>
                                    <br>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('d/m/Y', strtotime($bitacora['fecha_revision'])); ?>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="observaciones">
                                <strong class="text-primary">Observaciones:</strong>
                                <p class="mb-0 mt-1"><?php echo nl2br(htmlspecialchars($bitacora['observaciones'])); ?></p>
                            </div>
                            
<!-- BOTÓN DE ELIMINAR SOLO PARA SUPERUSUARIO -->
<?php if ($rol_para_eliminar === 'superusuario'): ?>
<div class="admin-actions">
    <form method="POST" action="eliminar_bitacora.php" class="d-inline" onsubmit="return confirmarEliminacion(this, event)">
        <input type="hidden" name="bitacora_id" value="<?php echo $bitacora['id']; ?>">
        <input type="hidden" name="redirect_url" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
        <button type="submit" class="btn btn-sm btn-outline-danger">
            <i class="fas fa-trash me-1"></i>Eliminar Bitácora
        </button>
    </form>
    <small class="text-muted ms-2">
        <i class="fas fa-shield-alt me-1"></i>Solo visible para administradores
    </small>
</div>
<?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de Confirmación para Eliminar - SOLO si es superusuario -->
    <?php if ($rol_para_eliminar === 'superusuario'): ?>
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="confirmDeleteModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirmar Eliminación
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-skull-crossbones me-2"></i>
                        <strong>¡ADVERTENCIA CRÍTICA!</strong>
                    </div>
                    
                    <p>¿Está seguro que desea <strong class="text-danger">ELIMINAR PERMANENTEMENTE</strong> esta bitácora?</p>
                    
                    <div class="border rounded p-3 bg-light">
                        <strong>Información a eliminar:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Registro de seguimiento del estudiante</li>
                            <li>Observaciones y comentarios</li>
                            <li>Fecha de revisión</li>
                        </ul>
                    </div>
                    
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-ban me-2"></i>
                        <strong>Esta acción NO se puede deshacer.</strong> Todos los datos serán eliminados permanentemente de la base de datos.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancelar
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                        <i class="fas fa-trash me-1"></i> Sí, Eliminar Permanentemente
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables para eliminación - SOLO si es superusuario
        <?php if ($rol_para_eliminar === 'superusuario'): ?>
        let deleteForm = null;

        // Función para confirmar eliminación
        function confirmarEliminacion(form, event) {
            event.preventDefault();
            deleteForm = form;
            
            // Mostrar modal de confirmación
            const confirmDeleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));
            confirmDeleteModal.show();
            
            return false; // Prevenir envío inmediato del formulario
        }

        // Confirmar eliminación
        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (deleteForm) {
                // Ocultar el modal
                const confirmDeleteModal = bootstrap.Modal.getInstance(document.getElementById('confirmDeleteModal'));
                confirmDeleteModal.hide();
                
                // Mostrar loading en el botón
                const deleteBtn = deleteForm.querySelector('button[type="submit"]');
                const originalHtml = deleteBtn.innerHTML;
                deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Eliminando...';
                deleteBtn.disabled = true;
                
                // Enviar el formulario después de un breve delay
                setTimeout(() => {
                    deleteForm.submit();
                }, 500);
            }
        });
        <?php endif; ?>

        document.getElementById('ciudad').addEventListener('change', function() {
            const ciudad = this.value;
            const gradoSelect = document.getElementById('grado');
            const cursoSelect = document.getElementById('curso');
            const estudianteSelect = document.getElementById('estudiante');
            
            if (ciudad) {
                fetch(`ajax_bitacoras.php?action=grados&ciudad=${encodeURIComponent(ciudad)}`)
                    .then(response => response.json())
                    .then(data => {
                        gradoSelect.innerHTML = '<option value="">Todos los grados</option>';
                        if (data && data.length > 0) {
                            data.forEach(grado => {
                                gradoSelect.innerHTML += `<option value="${grado.grado}">${grado.grado}</option>`;
                            });
                        }
                        gradoSelect.disabled = false;
                        
                        cursoSelect.disabled = true;
                        estudianteSelect.disabled = true;
                        cursoSelect.innerHTML = '<option value="">Todos los cursos</option>';
                        estudianteSelect.innerHTML = '<option value="">Todos los estudiantes</option>';
                    });
            } else {
                resetFiltros();
            }
        });

        document.getElementById('grado').addEventListener('change', function() {
            const ciudad = document.getElementById('ciudad').value;
            const grado = this.value;
            const cursoSelect = document.getElementById('curso');
            const estudianteSelect = document.getElementById('estudiante');
            
            if (ciudad && grado) {
                fetch(`ajax_bitacoras.php?action=cursos&ciudad=${encodeURIComponent(ciudad)}&grado=${encodeURIComponent(grado)}`)
                    .then(response => response.json())
                    .then(data => {
                        cursoSelect.innerHTML = '<option value="">Todos los cursos</option>';
                        if (data && data.length > 0) {
                            data.forEach(curso => {
                                cursoSelect.innerHTML += `<option value="${curso.id}">${curso.nombre}</option>`;
                            });
                        }
                        cursoSelect.disabled = false;
                        
                        estudianteSelect.disabled = true;
                        estudianteSelect.innerHTML = '<option value="">Todos los estudiantes</option>';
                    });
            }
        });

        document.getElementById('curso').addEventListener('change', function() {
            const cursoId = this.value;
            const estudianteSelect = document.getElementById('estudiante');
            
            if (cursoId) {
                fetch(`ajax_bitacoras.php?action=estudiantes&curso_id=${cursoId}`)
                    .then(response => response.json())
                    .then(data => {
                        estudianteSelect.innerHTML = '<option value="">Todos los estudiantes</option>';
                        if (data && data.length > 0) {
                            data.forEach(estudiante => {
                                estudianteSelect.innerHTML += `<option value="${estudiante.id}">${estudiante.nombre_completo}</option>`;
                            });
                        }
                        estudianteSelect.disabled = false;
                    });
            }
        });

        function resetFiltros() {
            document.getElementById('grado').disabled = true;
            document.getElementById('curso').disabled = true;
            document.getElementById('estudiante').disabled = true;
            document.getElementById('grado').innerHTML = '<option value="">Todos los grados</option>';
            document.getElementById('curso').innerHTML = '<option value="">Todos los cursos</option>';
            document.getElementById('estudiante').innerHTML = '<option value="">Todos los estudiantes</option>';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const ciudadSelect = document.getElementById('ciudad');
            const sedeUsuario = '<?php echo $sede_usuario; ?>';
            
            // Si hay una sede asignada y no es "Todas", cargar grados automáticamente
            if (sedeUsuario !== 'Todas' && ciudadSelect.value) {
                console.log("Cargando grados automáticamente para sede:", sedeUsuario);
                
                const ciudad = ciudadSelect.value;
                const gradoSelect = document.getElementById('grado');
                const cursoSelect = document.getElementById('curso');
                const estudianteSelect = document.getElementById('estudiante');
                
                fetch(`ajax_bitacoras.php?action=grados&ciudad=${encodeURIComponent(ciudad)}`)
                    .then(response => response.json())
                    .then(data => {
                        console.log("Grados recibidos automáticamente:", data);
                        gradoSelect.innerHTML = '<option value="">Todos los grados</option>';
                        if (data && data.length > 0) {
                            data.forEach(grado => {
                                gradoSelect.innerHTML += `<option value="${grado.grado}">${grado.grado}</option>`;
                            });
                        }
                        gradoSelect.disabled = false;
                        
                        cursoSelect.disabled = true;
                        estudianteSelect.disabled = true;
                        cursoSelect.innerHTML = '<option value="">Todos los cursos</option>';
                        estudianteSelect.innerHTML = '<option value="">Todos los estudiantes</option>';
                    })
                    .catch(error => {
                        console.error('Error cargando grados automáticamente:', error);
                        gradoSelect.innerHTML = '<option value="">Error al cargar grados</option>';
                        gradoSelect.disabled = false;
                    });
            }
        });
    </script>
</body>
</html>