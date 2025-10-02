<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php'; // Incluir el core de sedes
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// Obtener la sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);

// Obtener parámetros de filtro
$filtroDocumento = $_GET['documento'] ?? '';
$filtroBimestre = $_GET['bimestre'] ?? '';
$filtroAnio = $_GET['anio'] ?? '';
$filtroSede = $_GET['sede'] ?? ''; // Nuevo filtro por sede

// Construir consulta SQL con JOIN a piars para obtener bimestre y año
$sql = "
    SELECT ap.id, e.documento, e.nombres, e.apellidos, e.sede,
           p.bimestre, p.año
    FROM atenciones_padres ap
    JOIN estudiantes e ON ap.estudiante_documento = e.documento
    JOIN piars p ON ap.piar_id = p.id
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

if ($filtroDocumento) {
    $where[] = "e.documento = ?";
    $params[] = $filtroDocumento;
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

$sql .= " ORDER BY p.año DESC, p.bimestre DESC, e.nombres ASC";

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

// Obtener años disponibles para el filtro (con filtro de sede)
$anios_query = "SELECT DISTINCT p.año FROM piars p JOIN estudiantes e ON p.estudiante_documento = e.documento";
$anios_params = [];

if ($sede_usuario !== 'Todas') {
    $anios_query .= " WHERE e.sede = ?";
    $anios_params[] = $sede_usuario;
}

$anios_query .= " ORDER BY p.año DESC";
$anios_stmt = $pdo->prepare($anios_query);
$anios_stmt->execute($anios_params);
$anios = $anios_stmt->fetchAll();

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
    <title>Atención a Padres</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .table-responsive { overflow-x: auto; }
        .table { font-size: 0.9rem; }
        .table th { white-space: nowrap; }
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
        .filter-badge {
            background-color: #e9ecef;
            color: #495057;
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.8rem;
            margin-right: 0.5rem;
        }
        .student-info {
            display: flex;
            align-items: center;
        }
        .student-info i {
            margin-right: 8px;
            color: #4361ee;
        }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>Actas de Atención a Padres</h2>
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
                <a href="crear.php" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Nueva Acta
                </a>
            </div>
        </div>
        
        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Filtros</h5>
                <span class="badge bg-primary">
                    <?php
                    $stmt_count = $pdo->prepare($sql);
                    $stmt_count->execute($params);
                    $total = $stmt_count->rowCount();
                    echo $total . ' acta' . ($total !== 1 ? 's' : '');
                    ?>
                </span>
            </div>
            <div class="card-body">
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
                        <label for="documento" class="form-label">Estudiante</label>
                        <select class="form-select" id="documento" name="documento">
                            <option value="">Todos los estudiantes</option>
                            <?php foreach ($estudiantes as $est): ?>
                                <option value="<?= $est['documento'] ?>" <?= $filtroDocumento == $est['documento'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($est['nombres'] . ' ' . $est['apellidos']) ?>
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
                            <option value="">Todos</option>
                            <option value="1" <?= $filtroBimestre == '1' ? 'selected' : '' ?>>Bimestre 1</option>
                            <option value="2" <?= $filtroBimestre == '2' ? 'selected' : '' ?>>Bimestre 2</option>
                            <option value="3" <?= $filtroBimestre == '3' ? 'selected' : '' ?>>Bimestre 3</option>
                            <option value="4" <?= $filtroBimestre == '4' ? 'selected' : '' ?>>Bimestre 4</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="anio" class="form-label">Año</label>
                        <select class="form-select" id="anio" name="anio">
                            <option value="">Todos</option>
                            <?php foreach ($anios as $anio): ?>
                                <option value="<?= $anio['año'] ?>" <?= $filtroAnio == $anio['año'] ? 'selected' : '' ?>>
                                    <?= $anio['año'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">Filtrar</button>
                        <?php if ($filtroDocumento || $filtroBimestre || $filtroAnio || $filtroSede): ?>
                            <a href="atencion_padres.php" class="btn btn-outline-secondary">Limpiar</a>
                        <?php endif; ?>
                    </div>
                </form>
                
                <!-- Mostrar filtros activos -->
                <?php if ($filtroDocumento || $filtroBimestre || $filtroAnio || $filtroSede): ?>
                <div class="mt-3">
                    <small class="text-muted">Filtros activos:</small>
                    <?php if ($filtroSede): ?>
                        <span class="filter-badge">Sede: <?= $filtroSede ?></span>
                    <?php endif; ?>
                    <?php if ($filtroDocumento): 
                        $estudiante_seleccionado = array_filter($estudiantes, function($est) use ($filtroDocumento) {
                            return $est['documento'] == $filtroDocumento;
                        });
                        $estudiante = reset($estudiante_seleccionado);
                    ?>
                        <span class="filter-badge">Estudiante: <?= $estudiante['nombres'] . ' ' . $estudiante['apellidos'] ?></span>
                    <?php endif; ?>
                    <?php if ($filtroBimestre): ?>
                        <span class="filter-badge">Bimestre: <?= $filtroBimestre ?></span>
                    <?php endif; ?>
                    <?php if ($filtroAnio): ?>
                        <span class="filter-badge">Año: <?= $filtroAnio ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Tabla de resultados -->
        <div class="card shadow">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Listado de Actas de Atención a Padres</h5>
                <span class="badge bg-light text-dark">
                    <i class="bi bi-list me-1"></i> <?= $total ?> resultados
                </span>
            </div>
            <div class="card-body">
                <?php if ($total === 0): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox fa-3x text-muted mb-3"></i>
                    <h5>No se encontraron actas</h5>
                    <p class="text-muted">
                        <?php if ($filtroDocumento || $filtroBimestre || $filtroAnio || $filtroSede): ?>
                            Intenta ajustar los filtros de búsqueda
                        <?php else: ?>
                            No hay actas registradas <?= $sede_usuario !== 'Todas' ? 'para la sede ' . $sede_usuario : '' ?>
                        <?php endif; ?>
                    </p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Nombre del Estudiante</th>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                <th>Sede</th>
                                <?php endif; ?>
                                <th>Documento</th>
                                <th>Bimestre</th>
                                <th>Año</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute($params);
                            
                            while ($atencion = $stmt->fetch()):
                            ?>
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <i class="bi bi-person-circle"></i>
                                        <?= htmlspecialchars($atencion['nombres'] . ' ' . $atencion['apellidos']) ?>
                                    </div>
                                </td>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                <td>
                                    <span class="badge badge-sede"><?= $atencion['sede'] ?></span>
                                </td>
                                <?php endif; ?>
                                <td><?= $atencion['documento'] ?></td>
                                <td>
                                    <span class="badge bg-info">Bimestre <?= $atencion['bimestre'] ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary"><?= $atencion['año'] ?></span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="generar_pdf_padres.php?id=<?= $atencion['id'] ?>" class="btn btn-primary" title="Generar PDF">
                                            <i class="bi bi-file-earmark-pdf"></i> PDF
                                        </a>
                                        <a href="<?= BASE_URL ?>sistema/modulos/piar/vista/atencion_padres_form.php?id=<?= $atencion['id'] ?>" class="btn btn-warning" title="Editar acta">
                                            <i class="bi bi-pencil"></i> Editar
                                        </a>
                                        <button onclick="confirmarEliminar(<?= $atencion['id'] ?>)" class="btn btn-danger" title="Eliminar acta">
                                            <i class="bi bi-trash"></i> Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function confirmarEliminar(id) {
        if (confirm('¿Está seguro de eliminar esta acta de atención a padres?')) {
            window.location.href = `eliminar.php?id=${id}`;
        }
    }
    
    // Mejorar la experiencia de usuario
    document.addEventListener('DOMContentLoaded', function() {
        // Agregar tooltips a los botones
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
    </script>
</body>
</html>