<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php'; // Incluir el core de sedes

verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// Obtener la sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);

// Incluir TCPDF - PRIMERO verifica y luego incluye
$tcpdf_path = BASE_DIR . 'vendor/tecnickcom/tcpdf/tcpdf.php';

// Verificar si TCPDF existe
if (!file_exists($tcpdf_path)) {
    // Intentar ruta alternativa
    $tcpdf_path = __DIR__ . '/../../../vendor/tecnickcom/tcpdf/tcpdf.php';
    
    if (!file_exists($tcpdf_path)) {
        die("Error: No se pudo cargar TCPDF. Verifica que esté instalado via Composer.");
    }
}


require_once $tcpdf_path;

// Procesar filtros
$filtros = [];
$whereConditions = [];
$params = [];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!empty($_GET['fecha_inicio'])) {
        $whereConditions[] = "fecha_creacion >= :fecha_inicio";
        $params[':fecha_inicio'] = $_GET['fecha_inicio'] . ' 00:00:00';
        $filtros['fecha_inicio'] = $_GET['fecha_inicio'];
    }
    
    if (!empty($_GET['fecha_fin'])) {
        $whereConditions[] = "fecha_creacion <= :fecha_fin";
        $params[':fecha_fin'] = $_GET['fecha_fin'] . ' 23:59:59';
        $filtros['fecha_fin'] = $_GET['fecha_fin'];
    }
    
    if (!empty($_GET['tipo'])) {
        $whereConditions[] = "tipo = :tipo";
        $params[':tipo'] = $_GET['tipo'];
        $filtros['tipo'] = $_GET['tipo'];
    }
    
    if (!empty($_GET['estado'])) {
        $whereConditions[] = "estado = :estado";
        $params[':estado'] = $_GET['estado'];
        $filtros['estado'] = $_GET['estado'];
    }
    
    // Nuevo filtro por sede (solo para superusuarios)
    if (!empty($_GET['sede']) && $sede_usuario === 'Todas') {
        $whereConditions[] = "sede = :sede";
        $params[':sede'] = $_GET['sede'];
        $filtros['sede'] = $_GET['sede'];
    }
}

// Aplicar filtro automático por sede para usuarios normales
if ($sede_usuario !== 'Todas') {
    $whereConditions[] = "sede = :sede_auto";
    $params[':sede_auto'] = $sede_usuario;
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Obtener estadísticas de tickets con filtros
function obtenerEstadisticasTickets($whereClause = '', $params = []) {
    global $pdo;
    
    $estadisticas = [];
    
    // Total de tickets por estado
    $query = "SELECT estado, COUNT(*) as total FROM tickets $whereClause GROUP BY estado";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $estadisticas['por_estado'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Total de tickets por tipo
    $query = "SELECT tipo, COUNT(*) as total FROM tickets $whereClause GROUP BY tipo";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $estadisticas['por_tipo'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Total de tickets por sede
    $query = "SELECT sede, COUNT(*) as total FROM tickets $whereClause GROUP BY sede";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $estadisticas['por_sede'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tickets por mes (últimos 6 meses)
    $queryMes = "SELECT 
                DATE_FORMAT(fecha_creacion, '%Y-%m') as mes, 
                COUNT(*) as total 
              FROM tickets 
              WHERE fecha_creacion >= DATE_SUB(NOW(), INTERVAL 6 MONTH)";
    
    if (!empty($whereClause)) {
        $queryMes .= " AND " . substr($whereClause, 6);
    }
    
    $queryMes .= " GROUP BY mes ORDER BY mes DESC";
    
    $stmt = $pdo->prepare($queryMes);
    $stmt->execute($params);
    $estadisticas['por_mes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Tiempo promedio de resolución - MEJORADO
    $queryTiempo = "SELECT 
                AVG(TIMESTAMPDIFF(HOUR, t.fecha_creacion, 
                    COALESCE(
                        (SELECT MIN(fecha_respuesta) 
                         FROM ticket_respuestas tr 
                         WHERE tr.ticket_id = t.id),
                        t.fecha_actualizacion
                    )
                )) as tiempo_promedio_horas,
                AVG(TIMESTAMPDIFF(DAY, t.fecha_creacion, 
                    COALESCE(
                        (SELECT MIN(fecha_respuesta) 
                         FROM ticket_respuestas tr 
                         WHERE tr.ticket_id = t.id),
                        t.fecha_actualizacion
                    )
                )) as tiempo_promedio_dias
              FROM tickets t
              WHERE t.estado IN ('resuelto', 'cerrado')";
    
    if (!empty($whereClause)) {
        $queryTiempo .= " AND " . substr($whereClause, 6);
    }
    
    $stmt = $pdo->prepare($queryTiempo);
    $stmt->execute($params);
    $estadisticas['tiempo_resolucion'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Calificaciones
    $queryCalificacion = "SELECT 
                calificacion, 
                COUNT(*) as total 
              FROM tickets 
              WHERE calificacion IS NOT NULL";
    
    if (!empty($whereClause)) {
        $queryCalificacion .= " AND " . substr($whereClause, 6);
    }
    
    $queryCalificacion .= " GROUP BY calificacion";
    
    $stmt = $pdo->prepare($queryCalificacion);
    $stmt->execute($params);
    $estadisticas['calificaciones'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Acciones realizadas
    $queryAccion = "SELECT 
                accion, 
                COUNT(*) as total 
              FROM ticket_respuestas tr
              JOIN tickets t ON tr.ticket_id = t.id
              WHERE accion IS NOT NULL";
    
    if (!empty($whereClause)) {
        $queryAccion .= " AND " . substr($whereClause, 6);
    }
    
    $queryAccion .= " GROUP BY accion";
    
    $stmt = $pdo->prepare($queryAccion);
    $stmt->execute($params);
    $estadisticas['acciones'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Palabras más comunes en mensajes
    $queryPalabras = "SELECT 
                mensaje 
              FROM tickets 
              WHERE LENGTH(mensaje) > 0";
    
    if (!empty($whereClause)) {
        $queryPalabras .= " AND " . substr($whereClause, 6);
    }
    
    $queryPalabras .= " LIMIT 100";
    
    $stmt = $pdo->prepare($queryPalabras);
    $stmt->execute($params);
    $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $palabras = [];
    foreach ($mensajes as $mensaje) {
        $texto = preg_replace('/[^\w\áéíóúñÁÉÍÓÚÑ]/', ' ', $mensaje['mensaje']);
        $texto = strtolower($texto);
        $palabras_mensaje = explode(' ', $texto);
        
        foreach ($palabras_mensaje as $palabra) {
            $palabra = trim($palabra);
            if (strlen($palabra) > 3 && !in_array($palabra, ['para', 'como', 'este', 'esta', 'esto', 'tiene', 'sobre', 'desde'])) {
                if (!isset($palabras[$palabra])) {
                    $palabras[$palabra] = 0;
                }
                $palabras[$palabra]++;
            }
        }
    }
    
    arsort($palabras);
    $estadisticas['palabras_comunes'] = array_slice($palabras, 0, 20, true);
    
    return $estadisticas;
}

$estadisticas = obtenerEstadisticasTickets($whereClause, $params);

// Obtener sedes disponibles para el filtro
$sedes_disponibles = [];
if ($sede_usuario === 'Todas') {
    $sedes_query = "SELECT DISTINCT sede FROM tickets WHERE sede IS NOT NULL ORDER BY sede";
    $sedes_disponibles = $pdo->query($sedes_query)->fetchAll(PDO::FETCH_COLUMN);
} else {
    $sedes_disponibles = [$sede_usuario];
}

// Procesar descarga de reportes
if (isset($_GET['descargar'])) {
    $formato = $_GET['formato'] ?? 'pdf';
    
    if ($formato === 'excel') {
        // Descargar como Excel
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="reporte_tickets_' . date('Y-m-d') . '.xls"');
        
        echo "<table border='1'>";
        echo "<tr><th colspan='4'>Reporte de Tickets - Colegio Formar Innovar</th></tr>";
        echo "<tr><th colspan='4'>Fecha: " . date('d/m/Y H:i') . "</th></tr>";
        echo "<tr><th colspan='4'>Sede: " . ($filtros['sede'] ?? ($sede_usuario === 'Todas' ? 'Todas las sedes' : $sede_usuario)) . "</th></tr>";
        
        if (!empty($filtros)) {
            echo "<tr><th colspan='4'>Filtros aplicados:</th></tr>";
            foreach ($filtros as $key => $value) {
                if ($key !== 'sede') { // La sede ya se muestra arriba
                    echo "<tr><td colspan='2'>" . ucfirst($key) . "</td><td colspan='2'>" . $value . "</td></tr>";
                }
            }
        }
        
        // Resumen
        echo "<tr><th colspan='4'><strong>RESUMEN ESTADÍSTICO</strong></th></tr>";
        $totalTickets = array_sum(array_column($estadisticas['por_estado'], 'total'));
        echo "<tr><td colspan='2'>Total de Tickets</td><td colspan='2'>" . $totalTickets . "</td></tr>";
        
        // Distribución por sede (solo si hay múltiples sedes)
        if ($sede_usuario === 'Todas' && !empty($estadisticas['por_sede'])) {
            echo "<tr><th colspan='4'><strong>DISTRIBUCIÓN POR SEDE</strong></th></tr>";
            foreach ($estadisticas['por_sede'] as $sede) {
                echo "<tr><td colspan='2'>" . $sede['sede'] . "</td><td colspan='2'>" . $sede['total'] . "</td></tr>";
            }
        }
        
        $resueltos = 0;
        foreach ($estadisticas['por_estado'] as $estado) {
            if ($estado['estado'] === 'resuelto' || $estado['estado'] === 'cerrado') {
                $resueltos += $estado['total'];
            }
        }
        echo "<tr><td colspan='2'>Tickets Resueltos</td><td colspan='2'>" . $resueltos . "</td></tr>";
        
        // Tiempo de respuesta
        $tiempoHoras = round($estadisticas['tiempo_resolucion']['tiempo_promedio_horas'] ?? 0, 1);
        $tiempoDias = round($estadisticas['tiempo_resolucion']['tiempo_promedio_dias'] ?? 0, 1);
        echo "<tr><td colspan='2'>Tiempo promedio respuesta (horas)</td><td colspan='2'>" . $tiempoHoras . "</td></tr>";
        echo "<tr><td colspan='2'>Tiempo promedio respuesta (días)</td><td colspan='2'>" . $tiempoDias . "</td></tr>";
        
        // Distribución por estado
        echo "<tr><th colspan='4'><strong>DISTRIBUCIÓN POR ESTADO</strong></th></tr>";
        foreach ($estadisticas['por_estado'] as $estado) {
            echo "<tr><td colspan='2'>" . ucfirst(str_replace('_', ' ', $estado['estado'])) . "</td><td colspan='2'>" . $estado['total'] . "</td></tr>";
        }
        
        // Distribución por tipo
        echo "<tr><th colspan='4'><strong>DISTRIBUCIÓN POR TIPO</strong></th></tr>";
        foreach ($estadisticas['por_tipo'] as $tipo) {
            echo "<tr><td colspan='2'>" . ucfirst($tipo['tipo']) . "</td><td colspan='2'>" . $tipo['total'] . "</td></tr>";
        }
        
        echo "</table>";
        exit;
        
    } elseif ($formato === 'pdf') {
        // Generar PDF con TCPDF
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // Configurar documento
        $pdf->SetCreator('Sistema de Tickets');
        $pdf->SetAuthor('Colegio Formar Innovar');
        $pdf->SetTitle('Reporte de Tickets');
        $pdf->SetSubject('Reporte Estadístico');
        
        // Agregar página
        $pdf->AddPage();
        
        // Logo y título
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, 'Reporte de Tickets - Colegio Formar Innovar', 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 12);
        $pdf->Cell(0, 10, 'Fecha: ' . date('d/m/Y H:i'), 0, 1, 'C');
        $pdf->Cell(0, 10, 'Sede: ' . ($filtros['sede'] ?? ($sede_usuario === 'Todas' ? 'Todas las sedes' : $sede_usuario)), 0, 1, 'C');
        
        // Filtros aplicados
        if (!empty($filtros)) {
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 10, 'Filtros aplicados:', 0, 1);
            $pdf->SetFont('helvetica', '', 10);
            foreach ($filtros as $key => $value) {
                if ($key !== 'sede') { // La sede ya se muestra arriba
                    $pdf->Cell(0, 8, ucfirst($key) . ': ' . $value, 0, 1);
                }
            }
            $pdf->Ln(5);
        }
        
        // Resumen estadístico
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 10, 'RESUMEN ESTADÍSTICO', 0, 1);
        $pdf->SetFont('helvetica', '', 12);
        
        $totalTickets = array_sum(array_column($estadisticas['por_estado'], 'total'));
        $pdf->Cell(0, 8, 'Total de Tickets: ' . $totalTickets, 0, 1);
        
        // Distribución por sede (solo para superusuarios)
        if ($sede_usuario === 'Todas' && !empty($estadisticas['por_sede'])) {
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 10, 'DISTRIBUCIÓN POR SEDE', 0, 1);
            $pdf->SetFont('helvetica', '', 10);
            
            foreach ($estadisticas['por_sede'] as $sede) {
                $pdf->Cell(0, 8, $sede['sede'] . ': ' . $sede['total'], 0, 1);
            }
        }
        
        $resueltos = 0;
        foreach ($estadisticas['por_estado'] as $estado) {
            if ($estado['estado'] === 'resuelto' || $estado['estado'] === 'cerrado') {
                $resueltos += $estado['total'];
            }
        }
        $pdf->Cell(0, 8, 'Tickets Resueltos: ' . $resueltos, 0, 1);
        
        $tiempoHoras = round($estadisticas['tiempo_resolucion']['tiempo_promedio_horas'] ?? 0, 1);
        $tiempoDias = round($estadisticas['tiempo_resolucion']['tiempo_promedio_dias'] ?? 0, 1);
        $pdf->Cell(0, 8, 'Tiempo promedio de respuesta: ' . $tiempoHoras . ' horas (' . $tiempoDias . ' días)', 0, 1);
        
        // Distribución por estado
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'DISTRIBUCIÓN POR ESTADO', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        
        foreach ($estadisticas['por_estado'] as $estado) {
            $pdf->Cell(0, 8, ucfirst(str_replace('_', ' ', $estado['estado'])) . ': ' . $estado['total'], 0, 1);
        }
        
        // Distribución por tipo
        $pdf->Ln(5);
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 10, 'DISTRIBUCIÓN POR TIPO', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        
        foreach ($estadisticas['por_tipo'] as $tipo) {
            $pdf->Cell(0, 8, ucfirst($tipo['tipo']) . ': ' . $tipo['total'], 0, 1);
        }
        
        // Calificaciones
        if (!empty($estadisticas['calificaciones'])) {
            $pdf->Ln(5);
            $pdf->SetFont('helvetica', 'B', 12);
            $pdf->Cell(0, 10, 'CALIFICACIONES', 0, 1);
            $pdf->SetFont('helvetica', '', 10);
            
            foreach ($estadisticas['calificaciones'] as $calificacion) {
                $pdf->Cell(0, 8, ucfirst($calificacion['calificacion']) . ': ' . $calificacion['total'], 0, 1);
            }
        }
        
        // Output PDF
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="reporte_tickets_' . date('Y-m-d') . '.pdf"');
        $pdf->Output('reporte_tickets.pdf', 'D');
        exit;
    }
}

$paginaTitulo = "Reportes de Tickets - Administrador";
include_once TEMPLATES_DIR . 'navbars/navbar_admin.php';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $paginaTitulo ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4cc9f0;
            --dark-color: #2b2d42;
            --light-color: #f8f9fa;
            --success-color: #4caf50;
            --info-color: #2196f3;
            --warning-color: #ff9800;
            --danger-color: #f44336;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .dashboard-header {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        }
        
        .card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            margin-bottom: 1.5rem;
            opacity: 0;
            transform: translateY(20px);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            color: white;
            font-weight: 600;
        }
        
        .stats-card {
            text-align: center;
            padding: 1.5rem;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0.5rem 0;
        }
        
        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            margin: 1rem 0;
        }
        
        .badge-estado {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .badge-abierto {
            background-color: #ffeeba;
            color: #856404;
        }
        
        .badge-en_proceso {
            background-color: #b8daff;
            color: #004085;
        }
        
        .badge-resuelto {
            background-color: #c3e6cb;
            color: #155724;
        }
        
        .badge-cerrado {
            background-color: #d6d8d9;
            color: #383d41;
        }
        
        .badge-sede {
            background-color: #e8f4fd;
            color: #0d6efd;
            font-size: 0.8rem;
            margin-left: 5px;
        }
        
        .filtros {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        }
        
        .btn-descargar {
            background: linear-gradient(to right, var(--success-color), var(--accent-color));
            border: none;
            color: white;
        }
        
        .btn-descargar:hover {
            background: linear-gradient(to right, var(--accent-color), var(--success-color));
            color: white;
        }
        
        .sede-indicator {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    
    <div class="container py-4">
        <div class="dashboard-header d-flex justify-content-between align-items-center">
            <div>
                <h2 class="mb-0"><i class="fas fa-chart-line me-2 text-primary"></i> Reportes de Tickets</h2>
                <p class="mb-0 mt-2">Estadísticas y análisis del sistema de tickets</p>
                <small class="text-muted">
                    <i class="fas fa-map-marker-alt me-1"></i>Sede: <?= $sede_usuario ?>
                </small>
            </div>
            <div>
                <a href="<?= BASE_URL ?>sistema/modulos/tickets/gestion_tickets.php" class="btn btn-primary me-2">
                    <i class="fas fa-arrow-left me-1"></i> Volver a Gestión
                </a>
                <div class="btn-group">
                    <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-download me-1"></i> Descargar
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="?<?= http_build_query(array_merge($_GET, ['descargar' => 1, 'formato' => 'excel'])) ?>">Excel (.xls)</a></li>
                        <li><a class="dropdown-item" href="?<?= http_build_query(array_merge($_GET, ['descargar' => 1, 'formato' => 'pdf'])) ?>">PDF (.pdf)</a></li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Filtros -->
        <div class="filtros">
            <h5 class="mb-3"><i class="fas fa-filter me-2"></i>Filtros</h5>
            <form method="GET" class="row g-3">
                <?php if ($sede_usuario === 'Todas'): ?>
                <div class="col-md-2">
                    <label class="form-label">Sede</label>
                    <select class="form-select" name="sede">
                        <option value="">Todas las sedes</option>
                        <?php foreach ($sedes_disponibles as $sede): ?>
                            <option value="<?= $sede ?>" <?= isset($filtros['sede']) && $filtros['sede'] === $sede ? 'selected' : '' ?>>
                                <?= $sede ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="col-md-2">
                    <label class="form-label">Fecha inicial</label>
                    <input type="date" class="form-control" name="fecha_inicio" value="<?= $filtros['fecha_inicio'] ?? '' ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Fecha final</label>
                    <input type="date" class="form-control" name="fecha_fin" value="<?= $filtros['fecha_fin'] ?? '' ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tipo</label>
                    <select class="form-select" name="tipo">
                        <option value="">Todos</option>
                        <option value="sugerencia" <?= isset($filtros['tipo']) && $filtros['tipo'] === 'sugerencia' ? 'selected' : '' ?>>Sugerencia</option>
                        <option value="peticion" <?= isset($filtros['tipo']) && $filtros['tipo'] === 'peticion' ? 'selected' : '' ?>>Petición</option>
                        <option value="queja" <?= isset($filtros['tipo']) && $filtros['tipo'] === 'queja' ? 'selected' : '' ?>>Queja</option>
                        <option value="reclamo" <?= isset($filtros['tipo']) && $filtros['tipo'] === 'reclamo' ? 'selected' : '' ?>>Reclamo</option>
                        <option value="felicitacion" <?= isset($filtros['tipo']) && $filtros['tipo'] === 'felicitacion' ? 'selected' : '' ?>>Felicitación</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Estado</label>
                    <select class="form-select" name="estado">
                        <option value="">Todos</option>
                        <option value="abierto" <?= isset($filtros['estado']) && $filtros['estado'] === 'abierto' ? 'selected' : '' ?>>Abierto</option>
                        <option value="en_proceso" <?= isset($filtros['estado']) && $filtros['estado'] === 'en_proceso' ? 'selected' : '' ?>>En proceso</option>
                        <option value="resuelto" <?= isset($filtros['estado']) && $filtros['estado'] === 'resuelto' ? 'selected' : '' ?>>Resuelto</option>
                        <option value="cerrado" <?= isset($filtros['estado']) && $filtros['estado'] === 'cerrado' ? 'selected' : '' ?>>Cerrado</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 me-2">
                        <i class="fas fa-search me-1"></i> Aplicar
                    </button>
                    <a href="reportes_tickets.php" class="btn btn-secondary w-100">
                        <i class="fas fa-times me-1"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Resumen Estadístico -->
        <div class="row">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="stats-icon text-primary">
                        <i class="fas fa-ticket-alt fa-3x"></i>
                    </div>
                    <div class="stats-number">
                        <?php
                        $totalTickets = 0;
                        foreach ($estadisticas['por_estado'] as $estado) {
                            $totalTickets += $estado['total'];
                        }
                        echo $totalTickets;
                        ?>
                    </div>
                    <div class="stats-label">Total de Tickets</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="stats-icon text-success">
                        <i class="fas fa-check-circle fa-3x"></i>
                    </div>
                    <div class="stats-number">
                        <?php
                        $resueltos = 0;
                        foreach ($estadisticas['por_estado'] as $estado) {
                            if ($estado['estado'] === 'resuelto' || $estado['estado'] === 'cerrado') {
                                $resueltos += $estado['total'];
                            }
                        }
                        echo $resueltos;
                        ?>
                    </div>
                    <div class="stats-label">Tickets Resueltos</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="stats-icon text-warning">
                        <i class="fas fa-clock fa-3x"></i>
                    </div>
                    <div class="stats-number">
                        <?php
                        $pendientes = 0;
                        foreach ($estadisticas['por_estado'] as $estado) {
                            if ($estado['estado'] === 'abierto' || $estado['estado'] === 'en_proceso') {
                                $pendientes += $estado['total'];
                            }
                        }
                        echo $pendientes;
                        ?>
                    </div>
                    <div class="stats-label">Tickets Pendientes</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="stats-icon text-info">
                        <i class="fas fa-star fa-3x"></i>
                    </div>
                    <div class="stats-number">
                        <?php
                        $totalCalificaciones = 0;
                        foreach ($estadisticas['calificaciones'] as $calificacion) {
                            $totalCalificaciones += $calificacion['total'];
                        }
                        echo $totalCalificaciones;
                        ?>
                    </div>
                    <div class="stats-label">Calificaciones</div>
                </div>
            </div>
        </div>
        
        <!-- Gráficos y Estadísticas -->
        <div class="row">
            <!-- Distribución por Estado -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-pie me-2"></i> Distribución por Estado
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="estadoChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Distribución por Tipo -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-bar me-2"></i> Distribución por Tipo
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="tipoChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Distribución por Sede (solo para superusuarios) -->
            <?php if ($sede_usuario === 'Todas' && !empty($estadisticas['por_sede'])): ?>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-map-marker-alt me-2"></i> Distribución por Sede
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="sedeChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Evolución Mensual -->
            <div class="col-md-<?= ($sede_usuario === 'Todas' && !empty($estadisticas['por_sede'])) ? '6' : '12' ?>">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-chart-line me-2"></i> Evolución Mensual (Últimos 6 meses)
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="evolucionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Calificaciones -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-star me-2"></i> Calificaciones de Satisfacción
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="calificacionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Acciones Realizadas -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-tasks me-2"></i> Acciones Realizadas
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="accionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Palabras Más Comunes -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-font me-2"></i> Palabras Más Comunes en Mensajes
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="palabrasChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tiempo de Respuesta -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-clock me-2"></i> Tiempo Promedio de Respuesta
                    </div>
                    <div class="card-body text-center py-4">
                        <div class="row">
                            <div class="col-md-6">
                                <h1 class="display-1 text-primary">
                                    <?= round($estadisticas['tiempo_resolucion']['tiempo_promedio_horas'] ?? 0, 1) ?>
                                </h1>
                                <p class="lead">horas en promedio</p>
                            </div>
                            <div class="col-md-6">
                                <h1 class="display-1 text-info">
                                    <?= round($estadisticas['tiempo_resolucion']['tiempo_promedio_dias'] ?? 0, 1) ?>
                                </h1>
                                <p class="lead">días en promedio</p>
                            </div>
                        </div>
                        <p class="text-muted mt-3">
                            <i class="fas fa-info-circle me-1"></i>
                            Tiempo desde la creación hasta la primera respuesta del ticket
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Efecto suave al cargar
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Preparar datos para gráficos
            const datosEstado = {
                'abierto': 0,
                'en_proceso': 0,
                'resuelto': 0,
                'cerrado': 0
            };
            
            <?php foreach ($estadisticas['por_estado'] as $estado): ?>
                datosEstado['<?= $estado['estado'] ?>'] = <?= $estado['total'] ?>;
            <?php endforeach; ?>
            
            const datosTipo = {
                'sugerencia': 0,
                'peticion': 0,
                'queja': 0,
                'reclamo': 0,
                'felicitacion': 0
            };
            
            <?php foreach ($estadisticas['por_tipo'] as $tipo): ?>
                datosTipo['<?= $tipo['tipo'] ?>'] = <?= $tipo['total'] ?>;
            <?php endforeach; ?>
            
            const datosCalificacion = {
                'excelente': 0,
                'bueno': 0,
                'malo': 0
            };
            
            <?php foreach ($estadisticas['calificaciones'] as $calificacion): ?>
                datosCalificacion['<?= $calificacion['calificacion'] ?>'] = <?= $calificacion['total'] ?>;
            <?php endforeach; ?>
            
            const datosAccion = {
                'email': 0,
                'telefono': 0,
                'presencial': 0,
                'otro': 0
            };
            
            <?php foreach ($estadisticas['acciones'] as $accion): ?>
                datosAccion['<?= $accion['accion'] ?>'] = <?= $accion['total'] ?>;
            <?php endforeach; ?>
            
            // Gráfico de distribución por estado
            const estadoCtx = document.getElementById('estadoChart').getContext('2d');
            const estadoChart = new Chart(estadoCtx, {
                type: 'pie',
                data: {
                    labels: ['Abierto', 'En proceso', 'Resuelto', 'Cerrado'],
                    datasets: [{
                        data: [
                            datosEstado['abierto'],
                            datosEstado['en_proceso'],
                            datosEstado['resuelto'],
                            datosEstado['cerrado']
                        ],
                        backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#6c757d']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
            
            // Gráfico de distribución por tipo
            const tipoCtx = document.getElementById('tipoChart').getContext('2d');
            const tipoChart = new Chart(tipoCtx, {
                type: 'bar',
                data: {
                    labels: ['Sugerencia', 'Petición', 'Queja', 'Reclamo', 'Felicitación'],
                    datasets: [{
                        label: 'Cantidad',
                        data: [
                            datosTipo['sugerencia'],
                            datosTipo['peticion'],
                            datosTipo['queja'],
                            datosTipo['reclamo'],
                            datosTipo['felicitacion']
                        ],
                        backgroundColor: '#4361ee'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
            
            // Gráfico de distribución por sede (solo para superusuarios)
            <?php if ($sede_usuario === 'Todas' && !empty($estadisticas['por_sede'])): ?>
            const sedeCtx = document.getElementById('sedeChart').getContext('2d');
            const sedeChart = new Chart(sedeCtx, {
                type: 'doughnut',
                data: {
                    labels: [
                        <?php foreach ($estadisticas['por_sede'] as $sede): ?>
                            '<?= $sede['sede'] ?>',
                        <?php endforeach; ?>
                    ],
                    datasets: [{
                        data: [
                            <?php foreach ($estadisticas['por_sede'] as $sede): ?>
                                <?= $sede['total'] ?>,
                            <?php endforeach; ?>
                        ],
                        backgroundColor: ['#4361ee', '#28a745', '#ffc107', '#dc3545', '#6f42c1']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
            <?php endif; ?>
            
            // Gráfico de evolución mensual
            const evolucionCtx = document.getElementById('evolucionChart').getContext('2d');
            const evolucionChart = new Chart(evolucionCtx, {
                type: 'line',
                data: {
                    labels: [
                        <?php 
                        $meses = array_reverse($estadisticas['por_mes']);
                        foreach ($meses as $mes): 
                            echo "'" . date('M Y', strtotime($mes['mes'] . '-01')) . "',";
                        endforeach; 
                        ?>
                    ],
                    datasets: [{
                        label: 'Tickets por mes',
                        data: [
                            <?php 
                            foreach ($meses as $mes): 
                                echo $mes['total'] . ",";
                            endforeach; 
                            ?>
                        ],
                        borderColor: '#4361ee',
                        backgroundColor: 'rgba(67, 97, 238, 0.1)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
            
            // Gráfico de calificaciones
            const calificacionCtx = document.getElementById('calificacionChart').getContext('2d');
            const calificacionChart = new Chart(calificacionCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Excelente', 'Bueno', 'Malo'],
                    datasets: [{
                        data: [
                            datosCalificacion['excelente'],
                            datosCalificacion['bueno'],
                            datosCalificacion['malo']
                        ],
                        backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
            
            // Gráfico de acciones
            const accionCtx = document.getElementById('accionChart').getContext('2d');
            const accionChart = new Chart(accionCtx, {
                type: 'polarArea',
                data: {
                    labels: ['Email', 'Teléfono', 'Presencial', 'Otra'],
                    datasets: [{
                        data: [
                            datosAccion['email'],
                            datosAccion['telefono'],
                            datosAccion['presencial'],
                            datosAccion['otro']
                        ],
                        backgroundColor: ['#4361ee', '#28a745', '#ffc107', '#dc3545']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
            
            // Gráfico de palabras comunes
            const palabrasCtx = document.getElementById('palabrasChart').getContext('2d');
            const palabrasChart = new Chart(palabrasCtx, {
                type: 'bar',
                data: {
                    labels: [
                        <?php 
                        $contador = 0;
                        foreach ($estadisticas['palabras_comunes'] as $palabra => $frecuencia): 
                            if ($contador++ >= 15) break;
                            echo "'" . ucfirst($palabra) . "',";
                        endforeach; 
                        ?>
                    ],
                    datasets: [{
                        label: 'Frecuencia',
                        data: [
                            <?php 
                            $contador = 0;
                            foreach ($estadisticas['palabras_comunes'] as $palabra => $frecuencia): 
                                if ($contador++ >= 15) break;
                                echo $frecuencia . ",";
                            endforeach; 
                            ?>
                        ],
                        backgroundColor: '#6f42c1'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    scales: {
                        x: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>