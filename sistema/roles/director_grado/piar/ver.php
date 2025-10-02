<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
require_once '../../../core/sedes.php'; // Incluir el core de sedes
verificarRol('director_grado');

// Obtener la sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);

// Obtener parámetros de filtro
$filtroEstudiante = $_GET['estudiante'] ?? '';
$filtroBimestre = $_GET['bimestre'] ?? '';
$filtroAnio = $_GET['anio'] ?? '';

// Construir consulta SQL con filtros
$sql = "
    SELECT p.id, p.bimestre, p.año, 
           e.documento, e.nombres, e.apellidos, e.sede
    FROM piars p
    JOIN estudiantes e ON p.estudiante_documento = e.documento
";

$where = [];
$params = [];

// Aplicar filtro automático por sede - Directores solo ven estudiantes de su sede
$where[] = "e.sede = ?";
$params[] = $sede_usuario;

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

// Obtener lista de estudiantes para el filtro (solo de la sede del director)
$estudiantes_query = "SELECT documento, nombres, apellidos, sede FROM estudiantes WHERE sede = ? ORDER BY nombres";
$estudiantes_stmt = $pdo->prepare($estudiantes_query);
$estudiantes_stmt->execute([$sede_usuario]);
$estudiantes = $estudiantes_stmt->fetchAll();

// Obtener años disponibles para filtro (solo de la sede del director)
$anios_query = "SELECT DISTINCT p.año FROM piars p 
                JOIN estudiantes e ON p.estudiante_documento = e.documento 
                WHERE e.sede = ? 
                ORDER BY p.año DESC";
$anios_stmt = $pdo->prepare($anios_query);
$anios_stmt->execute([$sede_usuario]);
$anios = $anios_stmt->fetchAll(PDO::FETCH_COLUMN);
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
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_director_grado.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>PIAR Asignados</h2>
                <small class="text-muted">
                    <i class="bi bi-geo-alt me-1"></i>Sede: <?= $sede_usuario ?>
                </small>
            </div>
            <span class="sede-indicator">
                <i class="bi bi-building me-1"></i><?= $sede_usuario ?>
            </span>
        </div>
        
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
            <span class="badge badge-sede me-2">Sede</span> Filtrado automático por sede
        </div>
        
        <div class="card shadow">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Listado de PIAR - <?= $sede_usuario ?></h5>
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
                                    <td colspan="5" class="text-center">
                                        <?php if ($filtroEstudiante || $filtroBimestre || $filtroAnio): ?>
                                            No se encontraron PIAR con los filtros seleccionados
                                        <?php else: ?>
                                            No hay PIAR registrados para la sede <?= $sede_usuario ?>
                                        <?php endif; ?>
                                    </td>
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
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-person-circle me-2 text-primary"></i>
                                        <div>
                                            <?= htmlspecialchars($piar['nombres'] . ' ' . $piar['apellidos']) ?>
                                            <br>
                                            <small class="text-muted">Sede: <?= $piar['sede'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $piar['documento'] ?></td>
                                <td>
                                    <span class="badge bg-info text-dark">
                                        Bimestre <?= $piar['bimestre'] ?> - <?= $piar['año'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php foreach (['anexo1', 'anexo2', 'anexo3'] as $anexo): ?>
                                        <?php 
                                        $disponible = in_array($anexo, $anexos);
                                        // Verificar disponibilidad según bimestre
                                        $mostrar = true;
                                        $disabled = false;
                                        $tooltip = $disponible ? 'Anexo disponible para edición' : 'Anexo no creado';
                                        
                                        if ($piar['bimestre'] != 1 && $anexo == 'anexo1') {
                                            $mostrar = false;
                                        }
                                        
                                        if (!$disponible && $anexo == 'anexo1' && $piar['bimestre'] == 1) {
                                            $tooltip = 'Anexo 1 no creado (solo disponible en primer bimestre)';
                                        }
                                        ?>
                                        
                                        <?php if ($mostrar): ?>
                                            <span class="badge bg-<?= $disponible ? 'success' : 'secondary' ?> me-1" 
                                                  title="<?= $tooltip ?>">
                                                <?= strtoupper($anexo) ?>
                                                <?php if (!$disponible): ?>
                                                    <i class="bi bi-lock-fill"></i>
                                                <?php endif; ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <!-- Anexo 1 - Solo disponible en bimestre 1 -->
                                        <?php if ($piar['bimestre'] == 1): ?>
                                            <a href="/GestorFormarInnovar/sistema/modulos/piar/anexos/anexo1.php?id=<?= $piar['id'] ?>" 
                                               class="btn btn-sm btn-anexo btn-<?= in_array('anexo1', $anexos) ? 'primary' : 'outline-secondary' ?>"
                                               title="<?= in_array('anexo1', $anexos) ? 'Editar Anexo 1' : 'Anexo 1 no disponible' ?>">
                                                <i class="bi bi-pencil"></i> Anexo 1
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-anexo btn-outline-secondary disabled"
                                                    title="Anexo 1 solo disponible en primer bimestre">
                                                <i class="bi bi-lock"></i> Anexo 1
                                            </button>
                                        <?php endif; ?>
                                        
                                        <!-- Anexo 2 - Disponible en todos los bimestres -->
                                        <a href="/GestorFormarInnovar/sistema/modulos/piar/anexos/anexo2.php?id=<?= $piar['id'] ?>" 
                                           class="btn btn-sm btn-anexo btn-<?= in_array('anexo2', $anexos) ? 'primary' : 'outline-secondary' ?>"
                                           title="<?= in_array('anexo2', $anexos) ? 'Editar Anexo 2' : 'Anexo 2 no disponible' ?>">
                                            <i class="bi bi-pencil"></i> Anexo 2
                                        </a>
                                        
                                        <!-- Anexo 3 - Disponible en todos los bimestres -->
                                        <a href="/GestorFormarInnovar/sistema/modulos/piar/anexos/anexo3.php?id=<?= $piar['id'] ?>" 
                                           class="btn btn-sm btn-anexo btn-<?= in_array('anexo3', $anexos) ? 'primary' : 'outline-secondary' ?>"
                                           title="<?= in_array('anexo3', $anexos) ? 'Editar Anexo 3' : 'Anexo 3 no disponible' ?>">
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
        
        <!-- Información adicional -->
        <div class="alert alert-warning mt-3">
            <h6><i class="bi bi-info-circle me-2"></i>Información importante:</h6>
            <ul class="mb-0">
                <li>Solo puedes ver y gestionar PIAR de estudiantes de la sede <strong><?= $sede_usuario ?></strong></li>
                <li>El <strong>Anexo 1</strong> solo está disponible para el primer bimestre</li>
                <li>Los <strong>Anexos 2 y 3</strong> están disponibles para todos los bimestres</li>
                <li>Los anexos en color <span class="badge bg-success">verde</span> están disponibles para edición</li>
            </ul>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mejorar la experiencia de usuario
        document.addEventListener('DOMContentLoaded', function() {
            // Agregar tooltips a los botones deshabilitados
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
            
            // Prevenir clics en botones deshabilitados
            document.querySelectorAll('.btn.disabled').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    return false;
                });
            });
        });
    </script>
</body>
</html>