<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
require_once '../../../core/sedes.php'; // Incluir el core de sedes
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// Obtener la sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);

// Procesar eliminación de estudiante
if (isset($_GET['eliminar_estudiante'])) {
    $documento = $_GET['eliminar_estudiante'];
    
    try {
        $pdo->beginTransaction();
        
        // Eliminar en cascada
        $pdo->exec("DELETE FROM piar_anexo1 WHERE piar_id IN (SELECT id FROM piars WHERE estudiante_documento = '$documento')");
        $pdo->exec("DELETE FROM piar_anexo2 WHERE piar_id IN (SELECT id FROM piars WHERE estudiante_documento = '$documento')");
        $pdo->exec("DELETE FROM piar_anexo3 WHERE piar_id IN (SELECT id FROM piars WHERE estudiante_documento = '$documento')");
        $pdo->exec("DELETE FROM piars WHERE estudiante_documento = '$documento'");
        $pdo->exec("DELETE FROM estudiantes WHERE documento = '$documento'");
        
        $pdo->commit();
        $_SESSION['success'] = "Estudiante eliminado correctamente";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error al eliminar: " . $e->getMessage();
    }
    header('Location: piar.php');
    exit;
}

// Obtener parámetros de filtro
$filtroEstudiante = $_GET['estudiante'] ?? '';
$filtroBimestre = $_GET['bimestre'] ?? '';
$filtroAnio = $_GET['anio'] ?? '';
$filtroSede = $_GET['sede'] ?? ''; // Nuevo filtro por sede

// Construir consulta SQL con filtros
$sql = "
    SELECT p.id, p.bimestre, p.año, 
           e.documento, e.nombres, e.apellidos, e.sede
    FROM piars p
    JOIN estudiantes e ON p.estudiante_documento = e.documento
";

$where = [];
$params = [];

// Aplicar filtro por sede - USUARIOS NORMALES solo ven su sede
if ($sede_usuario !== 'Todas') {
    $where[] = "e.sede = ?";
    $params[] = $sede_usuario;
} else {
    // Superusuario: puede filtrar por sede si lo desea
    if (!empty($filtroSede)) {
        $where[] = "e.sede = ?";
        $params[] = $filtroSede;
    }
}

if ($filtroEstudiante) {
    $where[] = "e.documento = ?";
    $params[] = $filtroEstudiante;
}

if ($filtroBimestre) {
    $where[] = "p.bimestre = ?";
    $params[] = $filtroBimestre;
}

if ($filtroAnio) {
    $where[] = "p.año = ?";
    $params[] = $filtroAnio;
}

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY p.año DESC, p.bimestre DESC";

// Obtener lista de estudiantes para el filtro (con filtro de sede)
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

// Obtener años disponibles para filtro (con filtro de sede)
$anios_query = "SELECT DISTINCT p.año FROM piars p JOIN estudiantes e ON p.estudiante_documento = e.documento";
$anios_params = [];

if ($sede_usuario !== 'Todas') {
    $anios_query .= " WHERE e.sede = ?";
    $anios_params[] = $sede_usuario;
}

$anios_query .= " ORDER BY p.año DESC";
$anios_stmt = $pdo->prepare($anios_query);
$anios_stmt->execute($anios_params);
$anios = $anios_stmt->fetchAll(PDO::FETCH_COLUMN);

// Obtener sedes disponibles para el filtro (solo para superusuarios)
$sedes_disponibles = [];
if ($sede_usuario === 'Todas') {
    $sedes_query = "SELECT DISTINCT sede FROM estudiantes WHERE sede IS NOT NULL ORDER BY sede";
    $sedes_disponibles = $pdo->query($sedes_query)->fetchAll(PDO::FETCH_COLUMN);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Gestión PIAR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .filter-card { margin-bottom: 20px; }
        .filter-section {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .legend { 
            font-size: 0.9rem;
            padding: 8px;
            background-color: #f8f9fa;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .badge-secondary { background-color: #6c757d; }
        .dropdown-estudiantes { max-height: 300px; overflow-y: auto; }
        .badge-disabled { opacity: 0.5; }
        .badge-sede {
            background-color: #e8f4fd;
            color: #0d6efd;
            font-size: 0.7rem;
            margin-left: 5px;
        }
        .sede-indicator {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <!-- Mensajes -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>Gestión de PIAR</h2>
                <small class="text-muted">
                    <i class="bi bi-geo-alt me-1"></i>Sede: <?= $sede_usuario ?>
                </small>
            </div>
            <div class="d-flex align-items-center">
                <?php if ($sede_usuario === 'Todas'): ?>
                <span class="sede-indicator me-3">
                    <i class="bi bi-building me-1"></i>Vista: <?= $filtroSede ? $filtroSede : 'Todas las sedes' ?>
                </span>
                <?php endif; ?>
                <div class="dropdown">
                    <button class="btn btn-primary dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown">
                        <i class="bi bi-gear"></i> Acciones
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="../../../modulos/piar/anexos/crear.php"><i class="bi bi-plus-lg"></i> Nuevo PIAR</a></li>
                        <li><a class="dropdown-item" href="../../../modulos/piar/estudiantes/crear.php"><i class="bi bi-person-plus"></i> Nuevo Estudiante</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#eliminarEstudianteModal">
                                <i class="bi bi-trash text-danger"></i> Eliminar Estudiante
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Modal para eliminar estudiante -->
        <div class="modal fade" id="eliminarEstudianteModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Eliminar Estudiante</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <?php if (empty($estudiantes)): ?>
                            <p class="text-muted">No hay estudiantes registrados.</p>
                        <?php else: ?>
                            <div class="dropdown-estudiantes">
                                <?php foreach ($estudiantes as $est): ?>
                                    <div class="d-flex justify-content-between align-items-center p-2 border-bottom">
                                        <div>
                                            <?= htmlspecialchars($est['nombres'] . ' ' . $est['apellidos']) ?>
                                            <small class="text-muted d-block"><?= $est['documento'] ?></small>
                                            <?php if ($sede_usuario === 'Todas'): ?>
                                                <span class="badge badge-sede"><?= $est['sede'] ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <button onclick="confirmarEliminarEstudiante('<?= $est['documento'] ?>')" 
                                                class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="filter-section">
            <h5>Filtrar PIAR</h5>
            <form method="get" class="row g-3">
                <?php if ($sede_usuario === 'Todas'): ?>
                <div class="col-md-3">
                    <label for="sede" class="form-label">Sede</label>
                    <select class="form-select" id="sede" name="sede">
                        <option value="">Todas las sedes</option>
                        <?php foreach ($sedes_disponibles as $sede): ?>
                            <option value="<?= $sede ?>" <?= $filtroSede == $sede ? 'selected' : '' ?>>
                                <?= $sede ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="col-md-3">
                    <label for="estudiante" class="form-label">Estudiante</label>
                    <select class="form-select" id="estudiante" name="estudiante">
                        <option value="">Todos los estudiantes</option>
                        <?php foreach ($estudiantes as $est): ?>
                            <option value="<?= $est['documento'] ?>" <?= $filtroEstudiante == $est['documento'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($est['nombres'] . ' ' . $est['apellidos']) ?> (<?= $est['documento'] ?>)
                                <?php if ($sede_usuario === 'Todas'): ?>
                                    - <?= $est['sede'] ?>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="bimestre" class="form-label">Bimestre</label>
                    <select class="form-select" id="bimestre" name="bimestre">
                        <option value="">Todos los bimestres</option>
                        <option value="1" <?= $filtroBimestre == '1' ? 'selected' : '' ?>>Bimestre 1</option>
                        <option value="2" <?= $filtroBimestre == '2' ? 'selected' : '' ?>>Bimestre 2</option>
                        <option value="3" <?= $filtroBimestre == '3' ? 'selected' : '' ?>>Bimestre 3</option>
                        <option value="4" <?= $filtroBimestre == '4' ? 'selected' : '' ?>>Bimestre 4</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="anio" class="form-label">Año</label>
                    <select class="form-select" id="anio" name="anio">
                        <option value="">Todos los años</option>
                        <?php foreach ($anios as $anio): ?>
                            <option value="<?= $anio ?>" <?= $filtroAnio == $anio ? 'selected' : '' ?>><?= $anio ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">Filtrar</button>
                    <?php if ($filtroEstudiante || $filtroBimestre || $filtroAnio || $filtroSede): ?>
                        <a href="piar.php" class="btn btn-outline-secondary ms-2">Limpiar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="legend alert alert-info">
            <strong><i class="bi bi-info-circle"></i> Indicadores:</strong>
            <span class="badge bg-success me-2">Verde</span> Anexo existente
            <span class="badge bg-primary me-2">Azul</span> Anexo no creado
            <?php if ($sede_usuario === 'Todas'): ?>
                <span class="badge badge-sede me-2">Sede</span> Indicador de sede
            <?php endif; ?>
        </div>
        
        <!-- Lista de PIARs -->
        <div class="card shadow">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Listado de PIAR</h5>
                <span class="badge bg-light text-dark">
                    <i class="bi bi-list-check me-1"></i> 
                    <?php
                    $stmt_count = $pdo->prepare($sql);
                    $stmt_count->execute($params);
                    $total = $stmt_count->rowCount();
                    echo $total . ' registro' . ($total !== 1 ? 's' : '');
                    ?>
                </span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                <th>Sede</th>
                                <?php endif; ?>
                                <th>Documento</th>
                                <th>Periodo</th>
                                <th>Anexos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute($params);
                            
                            if ($stmt->rowCount() === 0): ?>
                                <tr>
                                    <td colspan="<?= $sede_usuario === 'Todas' ? '6' : '5' ?>" class="text-center">
                                        No se encontraron PIAR con los filtros seleccionados
                                    </td>
                                </tr>
                            <?php endif;
                            
                            while ($piar = $stmt->fetch()):
                                // Verificar qué anexos existen
                                $anexos = [];
                                $tablasAnexos = ['piar_anexo1', 'piar_anexo2', 'piar_anexo3'];
                                foreach ($tablasAnexos as $tabla) {
                                    try {
                                        $stmtAnexo = $pdo->prepare("SELECT 1 FROM $tabla WHERE piar_id = ? LIMIT 1");
                                        $stmtAnexo->execute([$piar['id']]);
                                        if ($stmtAnexo->fetch()) {
                                            $anexos[] = str_replace('piar_', '', $tabla);
                                        }
                                    } catch (PDOException $e) {
                                        // Ignora errores de tablas que no existan
                                    }
                                }
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($piar['nombres'] . ' ' . $piar['apellidos']) ?></td>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                <td>
                                    <span class="badge badge-sede"><?= $piar['sede'] ?></span>
                                </td>
                                <?php endif; ?>
                                <td><?= $piar['documento'] ?></td>
                                <td>Bimestre <?= $piar['bimestre'] ?> - <?= $piar['año'] ?></td>
                                <td>
                                    <?php 
                                    // Mostrar anexos según bimestre
                                    $mostrarAnexos = $piar['bimestre'] == 1 ? 
                                        ['anexo1', 'anexo2', 'anexo3'] : 
                                        ['anexo2', 'anexo3'];
                                    
                                    foreach ($mostrarAnexos as $anexo): 
                                        $existe = in_array($anexo, $anexos);
                                        $disabled = ($piar['bimestre'] != 1 && $anexo == 'anexo1');
                                    ?>
                                        <span class="badge bg-<?= $existe ? 'success' : ($disabled ? 'secondary badge-disabled' : 'primary') ?> me-1">
                                            <?= strtoupper($anexo) ?>
                                            <?php if ($disabled): ?>
                                                <i class="bi bi-lock" title="No disponible para este bimestre"></i>
                                            <?php endif; ?>
                                        </span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <a href="../../../modulos/piar/anexos/editar.php?id=<?= $piar['id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="bi bi-pencil"></i> Editar
                                    </a>
                                    <button onclick="confirmarEliminarPIAR(<?= $piar['id'] ?>)" class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i> Eliminar
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function confirmarEliminarPIAR(id) {
        if (confirm('¿Está seguro de eliminar este PIAR y todos sus anexos?')) {
            window.location.href = `../../../modulos/piar/anexos/eliminar.php?id=${id}`;
        }
    }
    
    function confirmarEliminarEstudiante(documento) {
        if (confirm('¿Está seguro de eliminar este estudiante, todos sus PIARs y anexos?\n\n¡Esta acción no se puede deshacer!')) {
            window.location.href = `piar.php?eliminar_estudiante=${documento}`;
        }
    }
    </script>
</body>
</html>