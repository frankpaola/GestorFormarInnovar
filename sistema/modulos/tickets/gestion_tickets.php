<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

verificarRol(['docente', 'director_grado', 'coordinador', 'orientador', 'rectoria', 'gerencia', 'superusuario']);

// Obtener parámetros de filtrado
$filtro_tipo = $_GET['tipo'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$filtro_fecha_desde = $_GET['fecha_desde'] ?? '';
$filtro_fecha_hasta = $_GET['fecha_hasta'] ?? '';
$filtro_estudiante = $_GET['estudiante'] ?? '';
$filtro_padre = $_GET['padre'] ?? '';
$filtro_destinatario = $_GET['destinatario'] ?? '';
$filtro_codigo = $_GET['codigo'] ?? '';
$filtro_grado = $_GET['grado'] ?? '';

// Determinar si el usuario actual puede ver todos los tickets
$roles_con_acceso_completo = ['superusuario', 'gerencia', 'coordinador', 'orientador', 'rectoria'];
$puede_ver_todos = in_array($_SESSION['usuario_rol'], $roles_con_acceso_completo);

// Construir consulta base
$query = "
    SELECT t.*, 
           u.nombre_completo as destinatario,
           u_destino.nombre_completo as nombre_destinatario
    FROM tickets t 
    JOIN usuarios u ON t.usuario_destino_id = u.id
    LEFT JOIN usuarios u_destino ON t.usuario_destino_id = u_destino.id
";

$params = [];
$conditions = [];

// Aplicar filtros según el rol (solo restringir si NO tiene acceso completo)
if (!$puede_ver_todos) {
    $conditions[] = "t.usuario_destino_id = ?";
    $params[] = $_SESSION['usuario_id'];
}

// Aplicar filtros adicionales
if (!empty($filtro_tipo)) {
    $conditions[] = "t.tipo = ?";
    $params[] = $filtro_tipo;
}

if (!empty($filtro_estado)) {
    $conditions[] = "t.estado = ?";
    $params[] = $filtro_estado;
}

if (!empty($filtro_fecha_desde)) {
    $conditions[] = "DATE(t.fecha_creacion) >= ?";
    $params[] = $filtro_fecha_desde;
}

if (!empty($filtro_fecha_hasta)) {
    $conditions[] = "DATE(t.fecha_creacion) <= ?";
    $params[] = $filtro_fecha_hasta;
}

if (!empty($filtro_estudiante)) {
    $conditions[] = "t.nombre_estudiante LIKE ?";
    $params[] = "%$filtro_estudiante%";
}

if (!empty($filtro_padre)) {
    $conditions[] = "t.nombre_padre LIKE ?";
    $params[] = "%$filtro_padre%";
}

if (!empty($filtro_destinatario)) {
    $conditions[] = "u_destino.nombre_completo LIKE ?";
    $params[] = "%$filtro_destinatario%";
}

if (!empty($filtro_codigo)) {
    $conditions[] = "t.codigo_ticket LIKE ?";
    $params[] = "%$filtro_codigo%";
}

// Aplicar filtro por grado
if (!empty($filtro_grado)) {
    $conditions[] = "t.grado_estudiante = ?";
    $params[] = $filtro_grado;
}

// Construir la consulta final
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY t.fecha_creacion DESC";

// Ejecutar consulta
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Obtener valores únicos para los selectores de filtro
$tipos_ticket = $pdo->query("SELECT DISTINCT tipo FROM tickets ORDER BY tipo")->fetchAll(PDO::FETCH_COLUMN);
$estados_ticket = $pdo->query("SELECT DISTINCT estado FROM tickets ORDER BY estado")->fetchAll(PDO::FETCH_COLUMN);
$grados_ticket = $pdo->query("SELECT DISTINCT grado_estudiante FROM tickets ORDER BY 
                             CASE 
                                 WHEN grado_estudiante = 'Jardin' THEN 1
                                 WHEN grado_estudiante = 'Transicion' THEN 2
                                 ELSE CAST(grado_estudiante AS UNSIGNED) + 2
                             END")->fetchAll(PDO::FETCH_COLUMN);

// Para el filtro de destinatarios (solo para usuarios con acceso completo)
$destinatarios = [];
if ($puede_ver_todos) {
    $destinatarios = $pdo->query("
        SELECT u.id, u.nombre_completo 
        FROM usuarios u 
        JOIN tickets t ON u.id = t.usuario_destino_id 
        GROUP BY u.id 
        ORDER BY u.nombre_completo
    ")->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Tickets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .filter-card {
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }
        .filter-header {
            cursor: pointer;
        }
        .badge-estado {
            font-size: 0.85em;
            padding: 0.35em 0.65em;
        }
        .table-responsive {
            min-height: 400px;
        }
        .btn-filter {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }
        .btn-filter:hover {
            background-color: #e9ecef;
        }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <h2 class="mb-4">Gestión de Tickets</h2>
        
        <!-- Panel de Filtros -->
        <div class="card filter-card mb-4">
            <div class="card-header filter-header d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#filtrosCollapse">
                <h5 class="mb-0"><i class="bi bi-funnel"></i> Filtros de Búsqueda</h5>
                <span class="badge bg-primary"><?= count($tickets) ?> resultados</span>
            </div>
            <div class="collapse show" id="filtrosCollapse">
                <div class="card-body">
                    <form method="GET" action="" class="row g-3">
                        <div class="col-md-3">
                            <label for="tipo" class="form-label">Tipo</label>
                            <select class="form-select" id="tipo" name="tipo">
                                <option value="">Todos los tipos</option>
                                <?php foreach ($tipos_ticket as $tipo): ?>
                                    <option value="<?= $tipo ?>" <?= $filtro_tipo === $tipo ? 'selected' : '' ?>>
                                        <?= ucfirst($tipo) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado">
                                <option value="">Todos los estados</option>
                                <?php foreach ($estados_ticket as $estado): ?>
                                    <option value="<?= $estado ?>" <?= $filtro_estado === $estado ? 'selected' : '' ?>>
                                        <?= ucfirst(str_replace('_', ' ', $estado)) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="grado" class="form-label">Grado</label>
                            <select class="form-select" id="grado" name="grado">
                                <option value="">Todos los grados</option>
                                <?php foreach ($grados_ticket as $grado): ?>
                                    <option value="<?= $grado ?>" <?= $filtro_grado === $grado ? 'selected' : '' ?>>
                                        <?= ucfirst($grado) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label for="fecha_desde" class="form-label">Fecha desde</label>
                            <input type="date" class="form-control" id="fecha_desde" name="fecha_desde" value="<?= $filtro_fecha_desde ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="fecha_hasta" class="form-label">Fecha hasta</label>
                            <input type="date" class="form-control" id="fecha_hasta" name="fecha_hasta" value="<?= $filtro_fecha_hasta ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="estudiante" class="form-label">Estudiante</label>
                            <input type="text" class="form-control" id="estudiante" name="estudiante" value="<?= htmlspecialchars($filtro_estudiante) ?>" placeholder="Nombre del estudiante">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="padre" class="form-label">Padre/Remitente</label>
                            <input type="text" class="form-control" id="padre" name="padre" value="<?= htmlspecialchars($filtro_padre) ?>" placeholder="Nombre del padre/remitente">
                        </div>
                        
                        <div class="col-md-3">
                            <label for="codigo" class="form-label">Código de Ticket</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" value="<?= htmlspecialchars($filtro_codigo) ?>" placeholder="Código del ticket">
                        </div>
                        
                        <?php if ($puede_ver_todos): ?>
                        <div class="col-md-3">
                            <label for="destinatario" class="form-label">Destinatario</label>
                            <select class="form-select" id="destinatario" name="destinatario">
                                <option value="">Todos los destinatarios</option>
                                <?php foreach ($destinatarios as $dest): ?>
                                    <option value="<?= $dest['id'] ?>" <?= $filtro_destinatario == $dest['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dest['nombre_completo']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>
                        
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bi bi-search"></i> Aplicar Filtros
                            </button>
                            <a href="?" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Limpiar Filtros
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Tabla de Tickets -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Remitente</th>
                                <th>Estudiante</th>
                                <th>Grado</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <?php if ($puede_ver_todos): ?>
                                <th>Destinatario</th>
                                <?php endif; ?>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($tickets) > 0): ?>
                                <?php foreach ($tickets as $ticket): ?>
                                <tr>
                                    <td><?= $ticket['codigo_ticket'] ?></td>
                                    <td><?= htmlspecialchars($ticket['nombre_padre']) ?></td>
                                    <td><?= htmlspecialchars($ticket['nombre_estudiante']) ?></td>
                                    <td><?= htmlspecialchars($ticket['grado_estudiante']) ?></td>
                                    <td>
                                        <span class="badge bg-info"><?= ucfirst($ticket['tipo']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-estado bg-<?= 
                                            $ticket['estado'] === 'abierto' ? 'warning' : 
                                            ($ticket['estado'] === 'en_proceso' ? 'primary' : 'success')
                                        ?>">
                                            <?= ucfirst(str_replace('_', ' ', $ticket['estado'])) ?>
                                        </span>
                                    </td>
                                    <td><?= date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])) ?></td>
                                    <?php if ($puede_ver_todos): ?>
                                    <td><?= htmlspecialchars($ticket['nombre_destinatario']) ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <a href="ver_ticket.php?id=<?= $ticket['id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="bi bi-eye"></i> Ver/Responder
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?= $puede_ver_todos ? '9' : '8' ?>" class="text-center py-4">
                                        <div class="d-flex flex-column align-items-center">
                                            <i class="bi bi-inbox display-4 text-muted mb-3"></i>
                                            <h5 class="text-muted">No se encontraron tickets</h5>
                                            <p class="text-muted">Intenta ajustar los filtros de búsqueda</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Guardar estado del panel de filtros
        document.addEventListener('DOMContentLoaded', function() {
            const filtrosCollapse = document.getElementById('filtrosCollapse');
            const savedState = localStorage.getItem('filtrosCollapseState');
            
            if (savedState === 'false') {
                const bsCollapse = new bootstrap.Collapse(filtrosCollapse, {
                    toggle: false
                });
                bsCollapse.hide();
            }
            
            filtrosCollapse.addEventListener('hidden.bs.collapse', function () {
                localStorage.setItem('filtrosCollapseState', 'false');
            });
            
            filtrosCollapse.addEventListener('shown.bs.collapse', function () {
                localStorage.setItem('filtrosCollapseState', 'true');
            });
        });
    </script>
</body>
</html>