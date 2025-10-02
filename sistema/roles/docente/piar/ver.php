<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
require_once '../../../core/sedes.php'; // Incluir el core de sedes
verificarRol('docente');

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

// Aplicar filtro automático por sede - Docentes solo ven estudiantes de su sede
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

// Obtener lista de estudiantes para el filtro (solo de la sede del docente)
$estudiantes_query = "SELECT documento, nombres, apellidos, sede FROM estudiantes WHERE sede = ? ORDER BY nombres";
$estudiantes_stmt = $pdo->prepare($estudiantes_query);
$estudiantes_stmt->execute([$sede_usuario]);
$estudiantes = $estudiantes_stmt->fetchAll();

// Obtener años disponibles para filtro (solo de la sede del docente)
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
    <title>PIAR - Docente</title>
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
        .btn-anexo {
            min-width: 120px;
            margin: 2px;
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
    <?php include TEMPLATES_DIR . 'navbars/navbar_docente.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>PIAR Asignados</h2>
                <small class="text-muted">
                    <i class="bi bi-geo-alt me-1"></i>Sede: <?= $sede_usuario ?>
                </small>
            </div>
            <span class="sede-indicator">
                <i class="bi bi-person-check me-1"></i>Docente - <?= $sede_usuario ?>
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
                    <button type="submit" class="btn btn-primary me-2">Filtrar</button>
                    <?php if ($filtroEstudiante || $filtroBimestre || $filtroAnio): ?>
                        <a href="?" class="btn btn-outline-secondary">Limpiar</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Leyenda explicativa -->
        <div class="legend alert alert-info">
            <strong><i class="bi bi-info-circle"></i> Indicadores:</strong>
            <span class="badge bg-success me-2">Verde</span> Anexo disponible para edición
            <span class="badge bg-secondary me-2">Gris</span> Anexo no creado por el administrador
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
                                // Verificar qué anexos existen (solo 2 y 3 para docentes)
                                $anexos = [];
                                $tablasAnexos = ['piar_anexo2', 'piar_anexo3'];
                                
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
                                    <div class="student-info">
                                        <i class="bi bi-person-circle"></i>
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
                                    <?php foreach (['anexo2', 'anexo3'] as $anexo): ?>
                                        <?php $disponible = in_array($anexo, $anexos); ?>
                                        <span class="badge bg-<?= $disponible ? 'success' : 'secondary' ?> me-1" 
                                              title="<?= $disponible ? 'Anexo disponible para edición' : 'Anexo no creado por el administrador' ?>">
                                            <?= strtoupper($anexo) ?>
                                            <?php if (!$disponible): ?>
                                                <i class="bi bi-lock-fill"></i>
                                            <?php endif; ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <!-- Indicador de anexo 1 (solo informativo para docentes) -->
                                    <span class="badge bg-light text-muted me-1" title="Anexo 1 - Solo para administración">
                                        ANEXO 1 <i class="bi bi-eye"></i>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap">
                                        <button onclick="confirmarEdicion('<?= $piar['nombres'] ?> <?= $piar['apellidos'] ?>', 'anexo2', <?= $piar['id'] ?>, <?= $piar['bimestre'] ?>, <?= $piar['año'] ?>)" 
                                                class="btn btn-sm btn-anexo btn-<?= in_array('anexo2', $anexos) ? 'primary' : 'outline-secondary' ?>"
                                                <?= !in_array('anexo2', $anexos) ? 'disabled' : '' ?>
                                                title="<?= in_array('anexo2', $anexos) ? 'Editar Anexo 2' : 'Anexo 2 no disponible' ?>">
                                            <i class="bi bi-pencil"></i> Anexo 2
                                        </button>
                                        <button onclick="confirmarEdicion('<?= $piar['nombres'] ?> <?= $piar['apellidos'] ?>', 'anexo3', <?= $piar['id'] ?>, <?= $piar['bimestre'] ?>, <?= $piar['año'] ?>)" 
                                                class="btn btn-sm btn-anexo btn-<?= in_array('anexo3', $anexos) ? 'primary' : 'outline-secondary' ?>"
                                                <?= !in_array('anexo3', $anexos) ? 'disabled' : '' ?>
                                                title="<?= in_array('anexo3', $anexos) ? 'Editar Anexo 3' : 'Anexo 3 no disponible' ?>">
                                            <i class="bi bi-pencil"></i> Anexo 3
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Información adicional para docentes -->
        <div class="alert alert-warning mt-3">
            <h6><i class="bi bi-info-circle me-2"></i>Información importante para docentes:</h6>
            <ul class="mb-0">
                <li>Solo puedes ver y gestionar PIAR de estudiantes de la sede <strong><?= $sede_usuario ?></strong></li>
                <li>El <strong>Anexo 1</strong> es de uso exclusivo del área de administración (no editable por docentes)</li>
                <li>Los <strong>Anexos 2 y 3</strong> están disponibles para tu gestión una vez creados por administración</li>
                <li>Los anexos en color <span class="badge bg-success">verde</span> están disponibles para edición</li>
                <li>Verifica siempre que estás accediendo al PIAR correcto antes de realizar cambios</li>
            </ul>
        </div>
    </div>

    <!-- Modal de confirmación -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h5 class="modal-title">⚠️ ADVERTENCIA</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="modalMessage"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="confirmButton">Continuar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    let targetUrl = '';

    function confirmarEdicion(estudiante, anexo, piarId, bimestre, año) {
        const mensaje = `Está a punto de editar el ${anexo.toUpperCase()} de:<br><br>` +
                       `<strong>ESTUDIANTE: ${estudiante}</strong><br>` +
                       `<strong>PERIODO: Bimestre ${bimestre} - ${año}</strong><br>` +
                       `<strong>SEDE: <?= $sede_usuario ?></strong><br><br>` +
                       `Queda bajo su responsabilidad cualquier cambio realizado.<br>` +
                       `Verifique que está accediendo al PIAR correcto antes de continuar.`;
        
        document.getElementById('modalMessage').innerHTML = mensaje;
        
        // Configurar la URL de destino
        if (anexo === 'anexo2') {
            targetUrl = '/GestorFormarInnovar/sistema/modulos/piar/anexos/anexo2.php?id=' + piarId;
        } else if (anexo === 'anexo3') {
            targetUrl = '/GestorFormarInnovar/sistema/modulos/piar/anexos/anexo3.php?id=' + piarId;
        }
        
        // Mostrar el modal
        const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
        modal.show();
    }

    // Configurar el botón de confirmación
    document.getElementById('confirmButton').addEventListener('click', function() {
        window.location.href = targetUrl;
    });

    // Mejorar la experiencia de usuario
    document.addEventListener('DOMContentLoaded', function() {
        // Agregar tooltips a los botones
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Prevenir clics en botones deshabilitados
        document.querySelectorAll('.btn:disabled').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                return false;
            });
        });
    });
    </script>
</body>
</html>