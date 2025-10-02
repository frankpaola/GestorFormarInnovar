<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php'; // Incluir el core de sedes

verificarRol(['docente', 'director_grado', 'coordinador', 'orientador', 'rectoria', 'gerencia', 'superusuario']);

// FUNCIONES PARA CALCULAR DIAS RESTANTES
function calcularPlazoTicket($tipo) {
    $plazos = [
        'peticion' => 10,
        'queja' => 15,
        'reclamo' => 15,
        'sugerencia' => 10,
        'felicitacion' => 30
    ];
    return $plazos[strtolower($tipo)] ?? 7;
}

function calcularDiasTranscurridos($fecha_creacion) {
    $fecha_creacion = new DateTime($fecha_creacion);
    $fecha_actual = new DateTime();
    $diferencia = $fecha_actual->diff($fecha_creacion);
    return $diferencia->days;
}

// ACTUALIZAR DIAS RESTANTES PARA TICKETS NO CERRADOS
try {
    $stmt_actualizar = $pdo->prepare("
        SELECT id, tipo, fecha_creacion, estado, dias_restantes 
        FROM tickets 
        WHERE estado != 'cerrado' 
        AND (dias_restantes IS NULL OR dias_restantes != ?)
    ");
    
    // Obtener tickets que necesitan actualización
    $tickets_actualizar = $pdo->query("
        SELECT id, tipo, fecha_creacion, estado, dias_restantes 
        FROM tickets 
        WHERE estado != 'cerrado'
    ")->fetchAll();
    
    foreach ($tickets_actualizar as $ticket_act) {
        $dias_plazo = calcularPlazoTicket($ticket_act['tipo']);
        $dias_transcurridos = calcularDiasTranscurridos($ticket_act['fecha_creacion']);
        $dias_restantes = max(0, $dias_plazo - $dias_transcurridos);
        
        // Solo actualizar si el valor cambió
        if ($ticket_act['dias_restantes'] != $dias_restantes) {
            $update_stmt = $pdo->prepare("
                UPDATE tickets 
                SET dias_restantes = ?, 
                    fecha_vencimiento = DATE_ADD(?, INTERVAL ? DAY)
                WHERE id = ?
            ");
            $fecha_creacion = date('Y-m-d', strtotime($ticket_act['fecha_creacion']));
            $update_stmt->execute([$dias_restantes, $fecha_creacion, $dias_plazo, $ticket_act['id']]);
        }
    }
} catch (PDOException $e) {
    // Ignorar errores de actualización
    error_log("Error actualizando días restantes: " . $e->getMessage());
}


// Obtener la sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);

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
$filtro_sede = $_GET['sede'] ?? ''; // Nuevo filtro por sede

// Configuración de paginación
$registros_por_pagina = 5;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// Determinar si el usuario actual puede ver todos los tickets
$roles_con_acceso_completo = ['superusuario', 'gerencia', 'coordinador', 'orientador', 'rectoria'];
$puede_ver_todos = in_array($_SESSION['usuario_rol'], $roles_con_acceso_completo);

// Construir consulta base
$query_count = "
    SELECT COUNT(*) as total
    FROM tickets t 
    JOIN usuarios u ON t.usuario_destino_id = u.id
    LEFT JOIN usuarios u_destino ON t.usuario_destino_id = u_destino.id
";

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

// Aplicar filtro por sede - USUARIOS NORMALES solo ven su sede
if ($sede_usuario !== 'Todas') {
    // Usuario normal: solo ve tickets de su sede
    $conditions[] = "t.sede = ?";
    $params[] = $sede_usuario;
} else {
    // Superusuario: puede filtrar por sede si lo desea
    if (!empty($filtro_sede)) {
        $conditions[] = "t.sede = ?";
        $params[] = $filtro_sede;
    }
}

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
    $conditions[] = "t.usuario_destino_id = ?";
    $params[] = $filtro_destinatario;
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
    $query_count .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY t.fecha_creacion DESC LIMIT ? OFFSET ?";

// Ejecutar consulta de conteo
$stmt_count = $pdo->prepare($query_count);
$stmt_count->execute($params);
$total_registros = $stmt_count->fetchColumn();

// Calcular total de páginas
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Añadir parámetros de paginación
$params_paginacion = array_merge($params, [$registros_por_pagina, $offset]);

// Ejecutar consulta principal
$stmt = $pdo->prepare($query);
$stmt->execute($params_paginacion);
$tickets = $stmt->fetchAll();

// Obtener valores únicos para los selectores de filtro
// Modificar consultas para incluir filtro por sede cuando sea necesario
$tipos_query = "SELECT DISTINCT tipo FROM tickets";
$estados_query = "SELECT DISTINCT estado FROM tickets";
$grados_query = "SELECT DISTINCT grado_estudiante FROM tickets";
$sedes_query = "SELECT DISTINCT sede FROM tickets WHERE sede IS NOT NULL";

// Aplicar filtro de sede a las consultas si el usuario no es superadmin
if ($sede_usuario !== 'Todas') {
    $tipos_query .= " WHERE sede = ?";
    $estados_query .= " WHERE sede = ?";
    $grados_query .= " WHERE sede = ?";
    $sedes_query .= " AND sede = ?";
}

$tipos_ticket = $pdo->prepare($tipos_query . " ORDER BY tipo");
$estados_ticket = $pdo->prepare($estados_query . " ORDER BY estado");
$grados_ticket = $pdo->prepare($grados_query . " ORDER BY 
                             CASE 
                                 WHEN grado_estudiante = 'Jardin' THEN 1
                                 WHEN grado_estudiante = 'Transicion' THEN 2
                                 ELSE CAST(grado_estudiante AS UNSIGNED) + 2
                             END");
$sedes_ticket = $pdo->prepare($sedes_query . " ORDER BY sede");

// Ejecutar consultas con parámetros si es necesario
if ($sede_usuario !== 'Todas') {
    $tipos_ticket->execute([$sede_usuario]);
    $estados_ticket->execute([$sede_usuario]);
    $grados_ticket->execute([$sede_usuario]);
    $sedes_ticket->execute([$sede_usuario]);
} else {
    $tipos_ticket->execute();
    $estados_ticket->execute();
    $grados_ticket->execute();
    $sedes_ticket->execute();
}

$tipos_ticket = $tipos_ticket->fetchAll(PDO::FETCH_COLUMN);
$estados_ticket = $estados_ticket->fetchAll(PDO::FETCH_COLUMN);
$grados_ticket = $grados_ticket->fetchAll(PDO::FETCH_COLUMN);
$sedes_ticket = $sedes_ticket->fetchAll(PDO::FETCH_COLUMN);

// Para el filtro de destinatarios (solo para usuarios con acceso completo)
$destinatarios = [];
if ($puede_ver_todos) {
    $destinatarios_query = "
        SELECT DISTINCT u.id, u.nombre_completo 
        FROM usuarios u 
        JOIN tickets t ON u.id = t.usuario_destino_id 
        WHERE 1=1
    ";
    
    // Aplicar filtro de sede si el usuario no es superadmin
    if ($sede_usuario !== 'Todas') {
        $destinatarios_query .= " AND t.sede = ?";
    }
    
    $destinatarios_query .= " ORDER BY u.nombre_completo";
    
    $destinatarios_stmt = $pdo->prepare($destinatarios_query);
    
    if ($sede_usuario !== 'Todas') {
        $destinatarios_stmt->execute([$sede_usuario]);
    } else {
        $destinatarios_stmt->execute();
    }
    
    $destinatarios = $destinatarios_stmt->fetchAll();
}

// Definir TEMPLATES_DIR si no está definida
if (!defined('TEMPLATES_DIR')) {
    define('TEMPLATES_DIR', '../../templates/');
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --success-color: #4cc9f0;
            --warning-color: #f72585;
            --light-bg: #f8f9fa;
            --dark-bg: #212529;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        body {
            background-color: #f5f7fb;
            color: #333;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .page-header {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--card-shadow);
        }
        
        .card-custom {
            border: none;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            margin-bottom: 20px;
        }
        
        .card-custom:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.1);
        }
        
        .filter-card .card-header {
            background: linear-gradient(to right, #f8f9fa, #e9ecef);
            border-bottom: 1px solid rgba(0,0,0,0.05);
            cursor: pointer;
            padding: 1rem 1.5rem;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .btn-primary-custom {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1.5rem;
            transition: var(--transition);
        }
        
        .btn-primary-custom:hover {
            background: linear-gradient(to right, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
        }
        
        .btn-outline-custom {
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            border-radius: 6px;
            padding: 0.5rem 1.5rem;
            transition: var(--transition);
        }
        
        .btn-outline-custom:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .table-custom {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }
        
        .table-custom thead th {
            background-color: #f1f5fd;
            color: var(--primary-color);
            font-weight: 600;
            padding: 1rem;
            border-bottom: 2px solid #e9ecef;
        }
        
        .table-custom tbody td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #f1f1f1;
        }
        
        .table-custom tbody tr {
            transition: var(--transition);
        }
        
        .table-custom tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }
        
        .badge-custom {
            padding: 0.5rem 0.8rem;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        
        .badge-abierto {
            background-color: #fff0f0;
            color: #e63757;
        }
        
        .badge-en_proceso {
            background-color: #ebf5ff;
            color: #1170e3;
        }
        
        .badge-cerrado {
            background-color: #e6f7ee;
            color: #0cb45a;
        }
        
        /* Colores tipo semáforo para los tipos de ticket */
        .badge-queja, .badge-reclamo {
            background-color: #ffebee !important;
            color: #d32f2f !important;
            border: 1px solid #ffcdd2;
        }

        .badge-peticion, .badge-sugerencia {
            background-color: #fff8e1 !important;
            color: #ff8f00 !important;
            border: 1px solid #ffecb3;
        }

        .badge-felicitacion {
            background-color: #e8f5e9 !important;
            color: #2e7d32 !important;
            border: 1px solid #c8e6c9;
        }

        .badge-tipo {
            background-color: #f1f5fd;
            color: var(--primary-color);
        }
        
        .badge-sede {
            background-color: #e8f4fd;
            color: #0d6efd;
            font-size: 0.7rem;
            margin-left: 5px;
        }
        
        .filter-toggle {
            cursor: pointer;
            transition: var(--transition);
        }
        
        .filter-toggle:hover {
            color: var(--primary-color);
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            padding: 0.6rem 1rem;
            border: 1px solid #e1e5eb;
            transition: var(--transition);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }
        
        .empty-state {
            padding: 3rem 1rem;
            text-align: center;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .stats-card {
            text-align: center;
            padding: 1.5rem;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .sede-indicator {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        /* Estilos para paginación */
        .pagination .page-link {
            color: var(--primary-color);
            border: 1px solid #e1e5eb;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            margin: 0 2px;
            transition: var(--transition);
        }

        .pagination .page-link:hover {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .pagination .page-item.disabled .page-link {
            color: #6c757d;
            pointer-events: none;
            background-color: #f8f9fa;
        }
        
        @media (max-width: 768px) {
            .page-header {
                padding: 1rem;
            }
            
            .table-responsive {
                border-radius: 10px;
                overflow: hidden;
            }
            
            .stats-card {
                padding: 1rem;
            }
            
            .stats-number {
                font-size: 1.5rem;
            }
        }
        
        /* Animaciones */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .fade-in {
            animation: fadeIn 0.5s ease forwards;
        }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

                .tiempo-restante {
            font-size: 0.75rem;
            font-weight: 500;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            margin-top: 0.2rem;
            display: inline-block;
        }
        
        .tiempo-normal {
            background-color: #e8f5e8;
            color: #2e7d32;
        }
        
        .tiempo-advertencia {
            background-color: #fff3e0;
            color: #ef6c00;
        }
        
        .tiempo-urgente {
            background-color: #ffebee;
            color: #d32f2f;
            animation: pulse 1.5s infinite;
        }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }
        
        .codigo-ticket {
            font-weight: 600;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <?php 
    // Verificar si el archivo de navbar existe antes de incluirlo
    $navbarPath = TEMPLATES_DIR . 'navbars/navbar_admin.php';
    if (file_exists($navbarPath)) {
        include $navbarPath;
    } else {
        // Navbar alternativo si el archivo no existe
        echo '<nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
            <div class="container">
                <a class="navbar-brand" href="#">
                    <i class="fas fa-ticket-alt me-2"></i>Gestor de Tickets
                </a>
                <div class="ms-auto">
                    <span class="navbar-text me-3">' . $_SESSION['usuario_nombre'] . '</span>
                    <span class="sede-indicator me-3">' . $sede_usuario . '</span>
                    <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Cerrar Sesión</a>
                </div>
            </div>
        </nav>';
    }
    ?>
    
    <div class="container mt-4">
        <!-- Encabezado de página -->
        <div class="page-header fade-in">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1"><i class="fas fa-ticket-alt me-2"></i>Gestión de Tickets</h2>
                    <p class="mb-0 opacity-75">Administra y revisa todos los tickets del sistema</p>
                    <small class="opacity-75">
                        <i class="fas fa-map-marker-alt me-1"></i>Sede: <?= $sede_usuario ?>
                    </small>
                </div>
                <span class="badge bg-light text-dark fs-6">
                    <i class="fas fa-database me-1"></i> <?= $total_registros ?> resultados
                    <?php if ($total_paginas > 1): ?>
                        (Página <?= $pagina_actual ?> de <?= $total_paginas ?>)
                    <?php endif; ?>
                </span>
            </div>
        </div>
        
        <!-- Tarjetas de estadísticas -->
        <div class="row mb-4">
            <div class="col-md-3 fade-in delay-1">
                <div class="card card-custom stats-card">
                    <div class="stats-number"><?= $total_registros ?></div>
                    <div class="stats-label">Total de Tickets</div>
                </div>
            </div>
            <div class="col-md-3 fade-in delay-2">
                <div class="card card-custom stats-card">
                    <div class="stats-number">
                        <?= $pdo->query("SELECT COUNT(*) FROM tickets WHERE estado = 'abierto'" . ($sede_usuario !== 'Todas' ? " AND sede = '$sede_usuario'" : ""))->fetchColumn() ?>
                    </div>
                    <div class="stats-label">Tickets Abiertos</div>
                </div>
            </div>
            <div class="col-md-3 fade-in delay-3">
                <div class="card card-custom stats-card">
                    <div class="stats-number">
                        <?= $pdo->query("SELECT COUNT(*) FROM tickets WHERE estado = 'cerrado'" . ($sede_usuario !== 'Todas' ? " AND sede = '$sede_usuario'" : ""))->fetchColumn() ?>
                    </div>
                    <div class="stats-label">Tickets Cerrados</div>
                </div>
            </div>
            <div class="col-md-3 fade-in">
                <div class="card card-custom stats-card">
                    <div class="stats-number">
                        <?= $pdo->query("SELECT COUNT(*) FROM tickets WHERE estado = 'en_proceso'" . ($sede_usuario !== 'Todas' ? " AND sede = '$sede_usuario'" : ""))->fetchColumn() ?>
                    </div>
                    <div class="stats-label">En Proceso</div>
                </div>
            </div>
        </div>
        
        <!-- Panel de Filtros -->
        <div class="card card-custom filter-card mb-4 fade-in">
            <div class="card-header d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#filtrosCollapse">
                <h5 class="mb-0"><i class="fas fa-filter me-2"></i> Filtros de Búsqueda</h5>
                <span class="filter-toggle">
                    <i class="fas fa-chevron-down"></i>
                </span>
            </div>
            <div class="collapse show" id="filtrosCollapse">
                <div class="card-body">
                    <form method="GET" action="">
                        <input type="hidden" name="pagina" value="1">
                        <div class="row g-3">
                            <?php if ($sede_usuario === 'Todas'): ?>
                            <div class="col-md-6 col-lg-3">
                                <label for="sede" class="form-label">Sede</label>
                                <select class="form-select" id="sede" name="sede">
                                    <option value="">Todas las sedes</option>
                                    <?php foreach ($sedes_ticket as $sede): ?>
                                        <option value="<?= $sede ?>" <?= $filtro_sede === $sede ? 'selected' : '' ?>>
                                            <?= $sede ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                            
                            <div class="col-md-6 col-lg-3">
                                <label for="tipo" class="form-label">Tipo de Ticket</label>
                                <select class="form-select" id="tipo" name="tipo">
                                    <option value="">Todos los tipos</option>
                                    <?php foreach ($tipos_ticket as $tipo): ?>
                                        <option value="<?= $tipo ?>" <?= $filtro_tipo === $tipo ? 'selected' : '' ?>>
                                            <?= ucfirst($tipo) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6 col-lg-3">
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
                            
                            <div class="col-md-6 col-lg-3">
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
                            
                            <div class="col-md-6 col-lg-3">
                                <label for="codigo" class="form-label">Código de Ticket</label>
                                <input type="text" class="form-control" id="codigo" name="codigo" value="<?= htmlspecialchars($filtro_codigo) ?>" placeholder="Código del ticket">
                            </div>
                            
                            <div class="col-md-6 col-lg-3">
                                <label for="fecha_desde" class="form-label">Fecha desde</label>
                                <input type="date" class="form-control" id="fecha_desde" name="fecha_desde" value="<?= $filtro_fecha_desde ?>">
                            </div>
                            
                            <div class="col-md-6 col-lg-3">
                                <label for="fecha_hasta" class="form-label">Fecha hasta</label>
                                <input type="date" class="form-control" id="fecha_hasta" name="fecha_hasta" value="<?= $filtro_fecha_hasta ?>">
                            </div>
                            
                            <?php if ($puede_ver_todos): ?>
                            <div class="col-md-6 col-lg-3">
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
                            
                            <div class="col-md-6">
                                <label for="estudiante" class="form-label">Estudiante</label>
                                <input type="text" class="form-control" id="estudiante" name="estudiante" value="<?= htmlspecialchars($filtro_estudiante) ?>" placeholder="Nombre del estudiante">
                            </div>
                            
                            <div class="col-md-6">
                                <label for="padre" class="form-label">Padre/Remitente</label>
                                <input type="text" class="form-control" id="padre" name="padre" value="<?= htmlspecialchars($filtro_padre) ?>" placeholder="Nombre del padre/remitente">
                            </div>
                            
                            <div class="col-12 mt-4">
                                <button type="submit" class="btn btn-primary-custom me-2">
                                    <i class="fas fa-search me-1"></i> Aplicar Filtros
                                </button>
                                <a href="?" class="btn btn-outline-custom">
                                    <i class="fas fa-times me-1"></i> Limpiar Filtros
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Tabla de Tickets -->
        <div class="card card-custom fade-in">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Ticket</th>
                                <th>Remitente</th>
                                <th>Estudiante</th>
                                <th>Grado</th>
                                <th>Tipo</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <?php if ($sede_usuario === 'Todas'): ?>
                                <th>Sede</th>
                                <?php endif; ?>
                                <?php if ($puede_ver_todos): ?>
                                <th>Destinatario</th>
                                <?php endif; ?>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($tickets) > 0): ?>
<?php foreach ($tickets as $ticket): 
    // Usar directamente el valor de la base de datos (que ya actualizamos)
    $dias_restantes = $ticket['dias_restantes'];
    
    // Determinar la clase CSS según los días restantes
    $clase_tiempo = 'tiempo-normal';
    if ($dias_restantes <= 2) {
        $clase_tiempo = 'tiempo-urgente';
    } elseif ($dias_restantes <= 5) {
        $clase_tiempo = 'tiempo-advertencia';
    }
?>
                                <tr>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="codigo-ticket"><?= $ticket['codigo_ticket'] ?></span>
                                            <?php if ($ticket['estado'] !== 'cerrado' && $dias_restantes >= 0): ?>
                                                <span class="tiempo-restante <?= $clase_tiempo ?>">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?= $dias_restantes ?> día<?= $dias_restantes != 1 ? 's' : '' ?> restante<?= $dias_restantes != 1 ? 's' : '' ?>
                                                </span>
                                            <?php elseif ($ticket['estado'] === 'cerrado'): ?>
                                                <span class="tiempo-restante tiempo-normal">
                                                    <i class="fas fa-check-circle me-1"></i>
                                                    Cerrado
                                                </span>
                                            <?php else: ?>
                                                <span class="tiempo-restante tiempo-urgente">
                                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                                    Vencido
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($ticket['nombre_padre']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-user-graduate text-primary me-2"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-2">
                                                <?= htmlspecialchars($ticket['nombre_estudiante']) ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark"><?= htmlspecialchars($ticket['grado_estudiante']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge badge-custom badge-<?= strtolower($ticket['tipo']) ?>">
                                            <?= ucfirst($ticket['tipo']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge badge-custom badge-<?= $ticket['estado'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $ticket['estado'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?= date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])) ?></small>
                                    </td>
                                    <?php if ($sede_usuario === 'Todas'): ?>
                                    <td>
                                        <span class="badge badge-sede"><?= $ticket['sede'] ?></span>
                                    </td>
                                    <?php endif; ?>
                                    <?php if ($puede_ver_todos): ?>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="fas fa-user-check text-success me-2"></i>
                                            </div>
                                            <div class="flex-grow-1 ms-2">
                                                <?= htmlspecialchars($ticket['nombre_destinatario']) ?>
                                            </div>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                    <td>
                                        <a href="ver_ticket.php?id=<?= $ticket['id'] ?>" class="btn btn-sm btn-primary-custom">
                                            <i class="fas fa-eye me-1"></i> Ver
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="<?= ($sede_usuario === 'Todas' ? 10 : 9) + ($puede_ver_todos ? 1 : 0) ?>" class="text-center">
                                        <div class="empty-state">
                                            <i class="fas fa-inbox"></i>
                                            <h5>No se encontraron tickets</h5>
                                            <p class="mb-0">Intenta ajustar los filtros de búsqueda</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <?php if ($total_paginas > 1): ?>
                <nav aria-label="Paginación de tickets" class="mt-4 p-3">
                    <ul class="pagination justify-content-center">
                        <!-- Botón Anterior -->
                        <li class="page-item <?= $pagina_actual <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" 
                               href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina_actual - 1])) ?>" 
                               aria-label="Anterior">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>
                        
                        <!-- Números de página -->
                        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                            <li class="page-item <?= $i == $pagina_actual ? 'active' : '' ?>">
                                <a class="page-link" 
                                   href="?<?= http_build_query(array_merge($_GET, ['pagina' => $i])) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <!-- Botón Siguiente -->
                        <li class="page-item <?= $pagina_actual >= $total_paginas ? 'disabled' : '' ?>">
                            <a class="page-link" 
                               href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina_actual + 1])) ?>" 
                               aria-label="Siguiente">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                    
                    <!-- Información de paginación -->
                    <div class="text-center text-muted mt-2">
                        <small>
                            Mostrando <?= count($tickets) ?> de <?= $total_registros ?> tickets 
                            (Página <?= $pagina_actual ?> de <?= $total_paginas ?>)
                        </small>
                    </div>
                </nav>
                <?php endif; ?>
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
                document.querySelector('.filter-toggle i').className = 'fas fa-chevron-down';
            });
            
            filtrosCollapse.addEventListener('shown.bs.collapse', function () {
                localStorage.setItem('filtrosCollapseState', 'true');
                document.querySelector('.filter-toggle i').className = 'fas fa-chevron-up';
            });
            
            // Alternar ícono del acordeón
            if (filtrosCollapse.classList.contains('show')) {
                document.querySelector('.filter-toggle i').className = 'fas fa-chevron-up';
            }
            
            // Mejorar la experiencia en dispositivos móviles
            if (window.innerWidth < 768) {
                const filterInputs = document.querySelectorAll('input, select');
                filterInputs.forEach(input => {
                    input.addEventListener('focus', function() {
                        document.getElementById('filtrosCollapse').classList.add('show');
                        localStorage.setItem('filtrosCollapseState', 'true');
                        document.querySelector('.filter-toggle i').className = 'fas fa-chevron-up';
                    });
                });
            }

            // Resetear a página 1 cuando se apliquen filtros
            document.querySelector('form').addEventListener('submit', function() {
                document.querySelector('input[name="pagina"]').value = 1;
            });
        });
    </script>
</body>
</html>