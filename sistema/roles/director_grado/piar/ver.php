<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol('director_grado');

// Obtener parámetros de filtro
$filtroEstudiante = $_GET['estudiante'] ?? '';
$filtroBimestre = $_GET['bimestre'] ?? '';
$filtroAnio = $_GET['anio'] ?? '';

// Construir consulta SQL con filtros
$sql = "
    SELECT p.id, p.bimestre, p.año, 
           e.documento, e.nombres, e.apellidos
    FROM piars p
    JOIN estudiantes e ON p.estudiante_documento = e.documento
";

$where = [];
$params = [];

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

// Obtener lista de estudiantes para el filtro
$estudiantes = $pdo->query("SELECT documento, nombres, apellidos FROM estudiantes ORDER BY nombres")->fetchAll();

// Obtener años disponibles para filtro
$anios = $pdo->query("SELECT DISTINCT año FROM piars ORDER BY año DESC")->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html>
<head>
    <title>PIAR - Director de Grado</title>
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
        .btn-anexo { min-width: 100px; }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_director_grado.php'; ?>
    
    <div class="container mt-4">
        <h2 class="mb-4">PIAR Asignados</h2>
        
        <!-- Filtros -->
        <div class="filter-section">
            <h5>Filtrar PIAR</h5>
            <form method="get" class="row g-3">
                <div class="col-md-4">
                    <label for="estudiante" class="form-label">Estudiante</label>
                    <select class="form-select" id="estudiante" name="estudiante">
                        <option value="">Todos los estudiantes</option>
                        <?php foreach ($estudiantes as $est): ?>
                            <option value="<?= $est['documento'] ?>" <?= $filtroEstudiante == $est['documento'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($est['nombres'] . ' ' . $est['apellidos']) ?> (<?= $est['documento'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="bimestre" class="form-label">Bimestre</label>
                    <select class="form-select" id="bimestre" name="bimestre">
                        <option value="">Todos los bimestres</option>
                        <option value="1" <?= $filtroBimestre == '1' ? 'selected' : '' ?>>Bimestre 1</option>
                        <option value="2" <?= $filtroBimestre == '2' ? 'selected' : '' ?>>Bimestre 2</option>
                        <option value="3" <?= $filtroBimestre == '3' ? 'selected' : '' ?>>Bimestre 3</option>
                        <option value="4" <?= $filtroBimestre == '4' ? 'selected' : '' ?>>Bimestre 4</option>
                    </select>
                </div>
                <div class="col-md-3">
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
                    <?php if ($filtroEstudiante || $filtroBimestre || $filtroAnio): ?>
                        <a href="?" class="btn btn-outline-secondary ms-2">Limpiar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Leyenda explicativa -->
        <div class="legend alert alert-info">
            <strong><i class="bi bi-info-circle"></i> Indicadores:</strong>
            <span class="badge bg-success me-2">Verde</span> Anexo disponible para edición
            <span class="badge bg-secondary me-2">Gris</span> Anexo no creado
        </div>
        
        <div class="card shadow">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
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
                                    <td colspan="5" class="text-center">No se encontraron PIAR con los filtros seleccionados</td>
                                </tr>
                            <?php endif;
                            
                            while ($piar = $stmt->fetch()):
                                // Verificar qué anexos existen (todos los anexos: 1, 2 y 3)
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
                                <td><?= $piar['documento'] ?></td>
                                <td>Bimestre <?= $piar['bimestre'] ?> - <?= $piar['año'] ?></td>
                                <td>
                                    <?php foreach (['anexo1', 'anexo2', 'anexo3'] as $anexo): ?>
                                        <?php $disponible = in_array($anexo, $anexos); ?>
                                        <span class="badge bg-<?= $disponible ? 'success' : 'secondary' ?> me-1" 
                                              title="<?= $disponible ? 'Anexo disponible para edición' : 'Anexo no creado' ?>">
                                            <?= strtoupper($anexo) ?>
                                            <?php if (!$disponible): ?>
                                                <i class="bi bi-lock-fill"></i>
                                            <?php endif; ?>
                                        </span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="/GestorFormarInnovar/sistema/modulos/piar/anexos/anexo1.php?id=<?= $piar['id'] ?>" 
                                           class="btn btn-sm btn-anexo btn-<?= in_array('anexo1', $anexos) ? 'primary' : 'outline-secondary disabled' ?>"
                                           <?= !in_array('anexo1', $anexos) ? 'aria-disabled="true"' : '' ?>>
                                            <i class="bi bi-pencil"></i> Anexo 1
                                        </a>
                                        <a href="/GestorFormarInnovar/sistema/modulos/piar/anexos/anexo2.php?id=<?= $piar['id'] ?>" 
                                           class="btn btn-sm btn-anexo btn-<?= in_array('anexo2', $anexos) ? 'primary' : 'outline-secondary disabled' ?>"
                                           <?= !in_array('anexo2', $anexos) ? 'aria-disabled="true"' : '' ?>>
                                            <i class="bi bi-pencil"></i> Anexo 2
                                        </a>
                                        <a href="/GestorFormarInnovar/sistema/modulos/piar/anexos/anexo3.php?id=<?= $piar['id'] ?>" 
                                           class="btn btn-sm btn-anexo btn-<?= in_array('anexo3', $anexos) ? 'primary' : 'outline-secondary disabled' ?>"
                                           <?= !in_array('anexo3', $anexos) ? 'aria-disabled="true"' : '' ?>>
                                            <i class="bi bi-pencil"></i> Anexo 3
                                        </a>
                                    </div>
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
</body>
</html>