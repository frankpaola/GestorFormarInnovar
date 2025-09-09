<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// Obtener parámetros de filtro
$filtroDocumento = $_GET['documento'] ?? '';
$filtroBimestre = $_GET['bimestre'] ?? '';
$filtroAnio = $_GET['anio'] ?? '';

// Construir consulta SQL con JOIN a piars para obtener bimestre y año
$sql = "
    SELECT cp.id, e.documento, e.nombres, e.apellidos, 
           p.bimestre, p.año
    FROM citaciones_padres cp
    JOIN estudiantes e ON cp.estudiante_documento = e.documento
    JOIN piars p ON cp.piar_id = p.id
";

$where = [];
$params = [];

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

// Obtener lista de estudiantes para el filtro
$estudiantes = $pdo->query("SELECT documento, nombres, apellidos FROM estudiantes ORDER BY nombres")->fetchAll();

// Obtener años disponibles para el filtro
$anios = $pdo->query("SELECT DISTINCT año FROM piars ORDER BY año DESC")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Citaciones a Padres</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .table-responsive { overflow-x: auto; }
        .table { font-size: 0.9rem; }
        .table th { white-space: nowrap; }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Citaciones a Padres</h2>
            <a href="crear.php" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Nueva Citación
            </a>
        </div>
        
        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="mb-0">Filtros</h5>
            </div>
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-4">
                        <label for="documento" class="form-label">Estudiante</label>
                        <select class="form-select" id="documento" name="documento">
                            <option value="">Todos los estudiantes</option>
                            <?php foreach ($estudiantes as $est): ?>
                                <option value="<?= $est['documento'] ?>" <?= $filtroDocumento == $est['documento'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($est['nombres'] . ' ' . $est['apellidos']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="bimestre" class="form-label">Bimestre</label>
                        <select class="form-select" id="bimestre" name="bimestre">
                            <option value="">Todos</option>
                            <option value="1" <?= $filtroBimestre == '1' ? 'selected' : '' ?>>Bimestre 1</option>
                            <option value="2" <?= $filtroBimestre == '2' ? 'selected' : '' ?>>Bimestre 2</option>
                            <option value="3" <?= $filtroBimestre == '3' ? 'selected' : '' ?>>Bimestre 3</option>
                            <option value="4" <?= $filtroBimestre == '4' ? 'selected' : '' ?>>Bimestre 4</option>
                        </select>
                    </div>
                    <div class="col-md-3">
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
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <?php if ($filtroDocumento || $filtroBimestre || $filtroAnio): ?>
                            <a href="citaciones_padres.php" class="btn btn-outline-secondary ms-2">Limpiar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tabla de resultados -->
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Listado de Citaciones</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Nombre del Estudiante</th>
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
                            
                            if ($stmt->rowCount() === 0): ?>
                                <tr>
                                    <td colspan="5" class="text-center">No se encontraron citaciones</td>
                                </tr>
                            <?php endif;
                            
                            while ($citacion = $stmt->fetch()):
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($citacion['nombres'] . ' ' . $citacion['apellidos']) ?></td>
                                <td><?= $citacion['documento'] ?></td>
                                <td>Bimestre <?= $citacion['bimestre'] ?></td>
                                <td><?= $citacion['año'] ?></td>
                                <td>
                                    <a href="generar_pdf.php?id=<?= $citacion['id'] ?>" class="btn btn-sm btn-primary">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </a>
                                    <a href="<?= BASE_URL ?>sistema/modulos/piar/vista/citacion_padres_form.php?id=<?= $citacion['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                    <button onclick="confirmarEliminar(<?= $citacion['id'] ?>)" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i> Eliminar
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
    function confirmarEliminar(id) {
        if (confirm('¿Está seguro de eliminar esta citación?')) {
            window.location.href = `eliminar.php?id=${id}`;
        }
    }
    </script>
</body>
</html>