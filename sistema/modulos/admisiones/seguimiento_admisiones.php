<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

// Procesar exportación a PDF
if (isset($_GET['exportar_pdf'])) {
    require_once 'pdf_admisiones.php';
    exit;
}

// Procesar edición si viene por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['editar_admision'])) {
        try {
            $id = $_POST['id'];
            $nombre_acudiente = $_POST['nombre_acudiente'];
            $nombre_estudiante = $_POST['nombre_estudiante'];
            $celular = $_POST['celular'];
            $correo_electronico = $_POST['correo_electronico'];
            $grado_aspira = $_POST['grado_aspira'];
            $formulario = $_POST['formulario'];
            $entrevista = $_POST['entrevista'];
            $examen_psicologico = $_POST['examen_psicologico'];
            $examen_coordinacion = $_POST['examen_coordinacion'];
            $aprobado = $_POST['aprobado'];
            $observaciones = $_POST['observaciones'] ?? '';
            
            // Nuevos campos
            $fecha_matricula = !empty($_POST['fecha_matricula']) ? $_POST['fecha_matricula'] : null;
            $como_encontro_colegio = !empty($_POST['como_encontro_colegio']) ? $_POST['como_encontro_colegio'] : null;
            
            // NUEVOS CAMPOS: Socialización modelo educativo y envío de brochure
            $socializacion_modelo = !empty($_POST['socializacion_modelo']) ? $_POST['socializacion_modelo'] : 'No';
            $envio_brochure = !empty($_POST['envio_brochure']) ? $_POST['envio_brochure'] : 'No';

            // Convertir fecha de matrícula si viene en formato DD/MM/AAAA
            if ($fecha_matricula && strpos($fecha_matricula, '/') !== false) {
                $partes_fecha = explode('/', $fecha_matricula);
                if (count($partes_fecha) === 3) {
                    $fecha_matricula = $partes_fecha[2] . '-' . $partes_fecha[1] . '-' . $partes_fecha[0];
                }
            }

            $sql = "UPDATE admisiones SET 
                    nombre_acudiente = ?, nombre_estudiante = ?, celular = ?, 
                    correo_electronico = ?, grado_aspira = ?, formulario = ?, 
                    entrevista = ?, examen_psicologico = ?, examen_coordinacion = ?, 
                    aprobado = ?, observaciones = ?, fecha_matricula = ?, como_encontro_colegio = ?,
                    socializacion_modelo = ?, envio_brochure = ?
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $nombre_acudiente, $nombre_estudiante, $celular, $correo_electronico,
                $grado_aspira, $formulario, $entrevista, $examen_psicologico, 
                $examen_coordinacion, $aprobado, $observaciones, $fecha_matricula, 
                $como_encontro_colegio, $socializacion_modelo, $envio_brochure, $id
            ]);

            $_SESSION['mensaje_exito'] = "Admisión actualizada correctamente";
            header("Location: seguimiento_admisiones.php");
            exit;
        } catch (Exception $e) {
            $_SESSION['mensaje_error'] = "Error al actualizar: " . $e->getMessage();
        }
    }
    
    // Procesar eliminación
    if (isset($_POST['eliminar_admision'])) {
        try {
            $id = $_POST['id'];
            
            $sql = "DELETE FROM admisiones WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);

            $_SESSION['mensaje_exito'] = "Admisión eliminada correctamente";
            header("Location: seguimiento_admisiones.php");
            exit;
        } catch (Exception $e) {
            $_SESSION['mensaje_error'] = "Error al eliminar: " . $e->getMessage();
        }
    }
}

// Obtener parámetros de filtro
$filtro_sede = $_GET['sede'] ?? '';
$filtro_acudiente = $_GET['acudiente'] ?? '';
$filtro_estudiante = $_GET['estudiante'] ?? '';
$filtro_grado = $_GET['grado'] ?? '';
$filtro_formulario = $_GET['formulario'] ?? '';
$filtro_entrevista = $_GET['entrevista'] ?? '';
$filtro_psicologico = $_GET['psicologico'] ?? '';
$filtro_coordinacion = $_GET['coordinacion'] ?? '';
$filtro_aprobado = $_GET['aprobado'] ?? '';
$filtro_como_encontro = $_GET['como_encontro'] ?? '';
// NUEVOS FILTROS
$filtro_socializacion = $_GET['socializacion'] ?? '';
$filtro_envio_brochure = $_GET['envio_brochure'] ?? '';
// NUEVO FILTRO: Estado de matrícula
$filtro_matricula = $_GET['matricula'] ?? '';

// Construir consulta con filtros
$where_conditions = [];
$params = [];

// Filtro por sede del usuario
if ($sede_usuario !== 'Todas') {
    $where_conditions[] = "sede = ?";
    $params[] = $sede_usuario;
} else if ($filtro_sede) {
    $where_conditions[] = "sede = ?";
    $params[] = $filtro_sede;
}

// Aplicar otros filtros
if ($filtro_acudiente) {
    $where_conditions[] = "nombre_acudiente LIKE ?";
    $params[] = "%$filtro_acudiente%";
}
if ($filtro_estudiante) {
    $where_conditions[] = "nombre_estudiante LIKE ?";
    $params[] = "%$filtro_estudiante%";
}
if ($filtro_grado) {
    $where_conditions[] = "grado_aspira = ?";
    $params[] = $filtro_grado;
}
if ($filtro_formulario) {
    $where_conditions[] = "formulario = ?";
    $params[] = $filtro_formulario;
}
if ($filtro_entrevista) {
    $where_conditions[] = "entrevista = ?";
    $params[] = $filtro_entrevista;
}
if ($filtro_psicologico) {
    $where_conditions[] = "examen_psicologico = ?";
    $params[] = $filtro_psicologico;
}
if ($filtro_coordinacion) {
    $where_conditions[] = "examen_coordinacion = ?";
    $params[] = $filtro_coordinacion;
}
if ($filtro_aprobado) {
    $where_conditions[] = "aprobado = ?";
    $params[] = $filtro_aprobado;
}
if ($filtro_como_encontro) {
    $where_conditions[] = "como_encontro_colegio = ?";
    $params[] = $filtro_como_encontro;
}
// NUEVOS FILTROS
if ($filtro_socializacion) {
    $where_conditions[] = "socializacion_modelo = ?";
    $params[] = $filtro_socializacion;
}
if ($filtro_envio_brochure) {
    $where_conditions[] = "envio_brochure = ?";
    $params[] = $filtro_envio_brochure;
}

// NUEVO FILTRO: Estado de matrícula
if ($filtro_matricula === 'no_matriculados') {
    $where_conditions[] = "fecha_matricula IS NULL";
} elseif ($filtro_matricula === 'matriculados') {
    $where_conditions[] = "fecha_matricula IS NOT NULL";
}
// Si es 'todos' o vacío, no aplicamos filtro

// Construir consulta final
$sql = "SELECT *, 
        DATE_FORMAT(fecha_matricula, '%d/%m/%Y') as fecha_matricula_formateada 
        FROM admisiones";
if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}
$sql .= " ORDER BY fecha_inscripcion DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$admisiones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener valores únicos para los filtros
$grados_unicos = $pdo->query("SELECT DISTINCT grado_aspira FROM admisiones ORDER BY grado_aspira")->fetchAll(PDO::FETCH_COLUMN);
$sedes_unicas = $pdo->query("SELECT DISTINCT sede FROM admisiones ORDER BY sede")->fetchAll(PDO::FETCH_COLUMN);
$como_encontro_opciones = $pdo->query("SELECT DISTINCT como_encontro_colegio FROM admisiones WHERE como_encontro_colegio IS NOT NULL ORDER BY como_encontro_colegio")->fetchAll(PDO::FETCH_COLUMN);

// Determinar si mostrar columna de sede
$mostrar_sede = ($sede_usuario === 'Todas');

// Mostrar mensajes
$mensaje_exito = $_SESSION['mensaje_exito'] ?? '';
$mensaje_error = $_SESSION['mensaje_error'] ?? '';
unset($_SESSION['mensaje_exito'], $_SESSION['mensaje_error']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seguimiento de Admisiones - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
:root {
    --primary-color: #2563eb;   /* azul institucional */
    --secondary-color: #1e40af;
    --success-color: #16a34a;   /* verde */
    --warning-color: #facc15;   /* amarillo */
    --danger-color: #dc2626;    /* rojo */
    --info-color: #0284c7;      /* celeste */
}

body {
    background-color: #f9fafb;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    font-size: 0.875rem;
}

/* Encabezado */
.page-header {
    background-color: var(--primary-color);
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    color: white;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
}

/* Bloques */
.filter-section,
.table-container {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 1px 6px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
}

/* Tabla */
.table th {
    background-color: var(--primary-color);
    color: white;
    font-weight: 600;
    font-size: 0.8rem;
    padding: 0.75rem 0.5rem;
    border: none;
}

.table td {
    padding: 0.5rem;
    vertical-align: middle;
    font-size: 0.8rem;
    border-bottom: 1px solid #f3f4f6;
}

.table-hover tbody tr:hover {
    background-color: #f1f5f9;
}

/* Badges */
.badge-si {
    background-color: var(--success-color);
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}
.badge-no {
    background-color: #9ca3af;
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}
.badge-pendiente {
    background-color: var(--warning-color);
    color: black;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}

.sede-badge {
    background-color: var(--info-color);
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}

.grado-badge {
    background-color: var(--secondary-color);
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}

.fuente-badge {
    background-color: #8b5cf6;
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}

.fecha-badge {
    background-color: #f59e0b;
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}

/* Botones */
.btn-edit {
    background-color: var(--warning-color);
    border: none;
    color: black;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.btn-edit:hover {
    background-color: #eab308;
    color: black;
}

.btn-delete {
    background-color: var(--danger-color);
    border: none;
    color: white;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.btn-delete:hover {
    background-color: #b91c1c;
    color: white;
}

/* Botón Exportar */
.export-btn {
    background-color: var(--success-color);
    border: none;
    color: white;
}
.export-btn:hover {
    background-color: #15803d;
}

/* Botón Principal */
.btn-primary {
    background-color: var(--primary-color);
    border: none;
}
.btn-primary:hover {
    background-color: var(--secondary-color);
}

/* Modal */
.modal-header {
    background-color: var(--primary-color);
    color: white;
}

/* Acciones verticales */
.acciones-vertical {
    display: flex;
    flex-direction: column;
    gap: 4px;
    align-items: center;
}

/* Scroll horizontal para tabla */
.table-responsive {
    overflow-x: auto;
}

    </style>
</head>
<body>
    <?php 
    if ($rol == 'superusuario') {
        include TEMPLATES_DIR . 'navbars/navbar_admin.php';
    } else if (in_array($rol, ['gerencia', 'rectoria'])) {
        include TEMPLATES_DIR . 'templates/navbar_administrativo.php';
    } else if ($rol == 'coordinador') {
        include TEMPLATES_DIR . 'templates/navbar_coordinador.php';
    } else {
        include TEMPLATES_DIR . 'templates/navbar_general.php';
    }
    ?>
    
    <div class="container-fluid py-3">

        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0 h4"><i class="fas fa-chart-line me-2"></i> Seguimiento de Admisiones</h2>
                    <?php if ($sede_usuario !== 'Todas'): ?>
                        <span class="badge bg-light text-dark mt-1">
                            <i class="fas fa-map-marker-alt me-1"></i>Sede: <?php echo $sede_usuario; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div>
                    <a href="dashboard.php" class="btn btn-light btn-sm">
                        <i class="fas fa-arrow-left me-1"></i> Volver
                    </a>
                    <!-- Cambiamos el botón de Excel por PDF -->
                    <button class="btn btn-danger btn-sm ms-1" onclick="exportarPDF()">
                        <i class="fas fa-file-pdf me-1"></i> Exportar PDF
                    </button>
                </div>
            </div>
        </div>

        <?php if ($mensaje_exito): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?php echo $mensaje_exito; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($mensaje_error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $mensaje_error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="filter-section">
            <h5 class="mb-3 text-primary h6"><i class="fas fa-filter me-2"></i>Filtros de Búsqueda</h5>
            <form method="GET" id="filterForm">
                <div class="row g-2">
                    <?php if ($mostrar_sede): ?>
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Sede</label>
                        <select class="form-select form-select-sm filter-input" name="sede" onchange="this.form.submit()">
                            <option value="">Todas</option>
                            <?php foreach ($sedes_unicas as $sede): ?>
                                <option value="<?php echo $sede; ?>" <?php echo $filtro_sede == $sede ? 'selected' : ''; ?>>
                                    <?php echo $sede; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Acudiente</label>
                        <input type="text" class="form-control form-control-sm filter-input" name="acudiente" 
                               value="<?php echo htmlspecialchars($filtro_acudiente); ?>" 
                               placeholder="Buscar...">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Estudiante</label>
                        <input type="text" class="form-control form-control-sm filter-input" name="estudiante" 
                               value="<?php echo htmlspecialchars($filtro_estudiante); ?>" 
                               placeholder="Buscar...">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Grado</label>
                        <select class="form-select form-select-sm filter-input" name="grado" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <?php foreach ($grados_unicos as $grado): ?>
                                <option value="<?php echo $grado; ?>" <?php echo $filtro_grado == $grado ? 'selected' : ''; ?>>
                                    <?php echo $grado; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- NUEVO FILTRO: Estado de matrícula -->
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Estado Matrícula</label>
                        <select class="form-select form-select-sm filter-input" name="matricula" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="no_matriculados" <?php echo $filtro_matricula == 'no_matriculados' ? 'selected' : ''; ?>>No Matriculados</option>
                            <option value="matriculados" <?php echo $filtro_matricula == 'matriculados' ? 'selected' : ''; ?>>Matriculados</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">¿Cómo encontró?</label>
                        <select class="form-select form-select-sm filter-input" name="como_encontro" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <?php foreach ($como_encontro_opciones as $opcion): ?>
                                <option value="<?php echo $opcion; ?>" <?php echo $filtro_como_encontro == $opcion ? 'selected' : ''; ?>>
                                    <?php echo $opcion; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- NUEVOS FILTROS -->
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Socialización</label>
                        <select class="form-select form-select-sm filter-input" name="socializacion" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="Sí" <?php echo $filtro_socializacion == 'Sí' ? 'selected' : ''; ?>>Sí</option>
                            <option value="No" <?php echo $filtro_socializacion == 'No' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Brochure</label>
                        <select class="form-select form-select-sm filter-input" name="envio_brochure" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="Sí" <?php echo $filtro_envio_brochure == 'Sí' ? 'selected' : ''; ?>>Sí</option>
                            <option value="No" <?php echo $filtro_envio_brochure == 'No' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Formulario</label>
                        <select class="form-select form-select-sm filter-input" name="formulario" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="Si" <?php echo $filtro_formulario == 'Si' ? 'selected' : ''; ?>>Sí</option>
                            <option value="No" <?php echo $filtro_formulario == 'No' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Entrevista</label>
                        <select class="form-select form-select-sm filter-input" name="entrevista" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="Si" <?php echo $filtro_entrevista == 'Si' ? 'selected' : ''; ?>>Sí</option>
                            <option value="No" <?php echo $filtro_entrevista == 'No' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Psicológico</label>
                        <select class="form-select form-select-sm filter-input" name="psicologico" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="Si" <?php echo $filtro_psicologico == 'Si' ? 'selected' : ''; ?>>Sí</option>
                            <option value="No" <?php echo $filtro_psicologico == 'No' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Coordinación</label>
                        <select class="form-select form-select-sm filter-input" name="coordinacion" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="Si" <?php echo $filtro_coordinacion == 'Si' ? 'selected' : ''; ?>>Sí</option>
                            <option value="No" <?php echo $filtro_coordinacion == 'No' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Aprobado</label>
                        <select class="form-select form-select-sm filter-input" name="aprobado" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <option value="Pendiente" <?php echo $filtro_aprobado == 'Pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="Si" <?php echo $filtro_aprobado == 'Si' ? 'selected' : ''; ?>>Sí</option>
                            <option value="No" <?php echo $filtro_aprobado == 'No' ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                    
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="fas fa-search"></i>
                        </button>
                        <a href="seguimiento_admisiones.php" class="btn btn-outline-secondary btn-sm ms-1">
                            <i class="fas fa-undo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabla -->
        <div class="table-container">
            <div class="table-responsive">
                <table id="tablaAdmisiones" class="table table-hover table-sm" style="width:100%">
                    <thead>
                        <tr>
                            <th>Fecha Inscripción</th>
                            <?php if ($mostrar_sede): ?>
                            <th>Sede</th>
                            <?php endif; ?>
                            <th>Acudiente</th>
                            <th>Estudiante</th>
                            <th>Celular</th>
                            <th>Email</th>
                            <th>Grado Aspira</th>
                            <th>¿Cómo encontró?</th>
                            <!-- NUEVAS COLUMNAS -->
                            <th>Socialización</th>
                            <th>Brochure</th>
                            <th>Formulario</th>
                            <th>Entrevista</th>
                            <th>Psicológico</th>
                            <th>Coordinación</th>
                            <th>Aprobación</th>
                            <th>Fecha Matrícula</th>
                            <th>Observaciones</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admisiones as $admision): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($admision['fecha_inscripcion'])); ?></td>
                            <?php if ($mostrar_sede): ?>
                            <td><span class="sede-badge"><?php echo $admision['sede']; ?></span></td>
                            <?php endif; ?>
                            <td><?php echo htmlspecialchars($admision['nombre_acudiente']); ?></td>
                            <td><?php echo htmlspecialchars($admision['nombre_estudiante']); ?></td>
                            <td><?php echo htmlspecialchars($admision['celular']); ?></td>
                            <td><?php echo htmlspecialchars($admision['correo_electronico']); ?></td>
                            <td><span class="grado-badge"><?php echo $admision['grado_aspira']; ?></span></td>
                            <td>
                                <?php if (!empty($admision['como_encontro_colegio'])): ?>
                                    <span class="fuente-badge"><?php echo $admision['como_encontro_colegio']; ?></span>
                                <?php else: ?>
                                    <span class="badge-no">No especificado</span>
                                <?php endif; ?>
                            </td>
                            <!-- NUEVAS COLUMNAS -->
                            <td>
                                <span class="badge-<?php echo strtolower($admision['socializacion_modelo']); ?>">
                                    <?php echo $admision['socializacion_modelo']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge-<?php echo strtolower($admision['envio_brochure']); ?>">
                                    <?php echo $admision['envio_brochure']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge-<?php echo strtolower($admision['formulario']); ?>">
                                    <?php echo $admision['formulario']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge-<?php echo strtolower($admision['entrevista']); ?>">
                                    <?php echo $admision['entrevista']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge-<?php echo strtolower($admision['examen_psicologico']); ?>">
                                    <?php echo $admision['examen_psicologico']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge-<?php echo strtolower($admision['examen_coordinacion']); ?>">
                                    <?php echo $admision['examen_coordinacion']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge-<?php echo strtolower($admision['aprobado']); ?>">
                                    <?php echo $admision['aprobado']; ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($admision['fecha_matricula_formateada'])): ?>
                                    <span class="fecha-badge"><?php echo $admision['fecha_matricula_formateada']; ?></span>
                                <?php else: ?>
                                    <span class="badge-no">No matriculado</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($admision['observaciones']); ?></td>
                            <td>
                                <div class="acciones-vertical">
                                    <button class="btn btn-edit btn-sm" onclick="editarAdmision(<?php echo $admision['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-delete btn-sm" onclick="eliminarAdmision(<?php echo $admision['id']; ?>, '<?php echo htmlspecialchars($admision['nombre_estudiante']); ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Edición -->
    <div class="modal fade" id="modalEditar" tabindex="-1" aria-labelledby="modalEditarLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarLabel">
                        <i class="fas fa-edit me-2"></i>Editar Admisión
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formEditar">
                    <div class="modal-body">
                        <input type="hidden" name="editar_admision" value="1">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Nombre del Acudiente</label>
                                <input type="text" class="form-control" name="nombre_acudiente" id="edit_nombre_acudiente" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Nombre del Estudiante</label>
                                <input type="text" class="form-control" name="nombre_estudiante" id="edit_nombre_estudiante" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Celular</label>
                                <input type="tel" class="form-control" name="celular" id="edit_celular" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Correo Electrónico</label>
                                <input type="email" class="form-control" name="correo_electronico" id="edit_correo_electronico" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Grado al que aspira</label>
                                <select class="form-select" name="grado_aspira" id="edit_grado_aspira" required>
                                    <option value="">Seleccionar grado</option>
                                    <option value="Pre-jardín">Pre-jardín</option>
                                    <option value="Jardín">Jardín</option>
                                    <option value="Transición">Transición</option>
                                    <option value="Primero">Primero</option>
                                    <option value="Segundo">Segundo</option>
                                    <option value="Tercero">Tercero</option>
                                    <option value="Cuarto">Cuarto</option>
                                    <option value="Quinto">Quinto</option>
                                    <option value="Sexto">Sexto</option>
                                    <option value="Séptimo">Séptimo</option>
                                    <option value="Octavo">Octavo</option>
                                    <option value="Noveno">Noveno</option>
                                    <option value="Décimo">Décimo</option>
                                    <option value="Undécimo">Undécimo</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">¿Cómo encontró el colegio?</label>
                                <select class="form-select" name="como_encontro_colegio" id="edit_como_encontro_colegio">
                                    <option value="">Seleccionar opción</option>
                                    <option value="Facebook">Facebook</option>
                                    <option value="Instagram">Instagram</option>
                                    <option value="Tiktok">Tiktok</option>
                                    <option value="Whatsapp">Whatsapp</option>
                                    <option value="Referidos">Referidos</option>
                                    <option value="Búsqueda Google">Búsqueda Google</option>
                                    <option value="Otro">Otro</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Fecha de Matrícula</label>
                                <input type="text" class="form-control" id="edit_fecha_matricula" name="fecha_matricula" placeholder="DD/MM/AAAA">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Observaciones</label>
                                <textarea class="form-control" name="observaciones" id="edit_observaciones" rows="3"></textarea>
                            </div>
                            
                            <!-- NUEVOS CAMPOS EN EL MODAL -->
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">¿Socialización modelo?</label>
                                <select class="form-select" name="socializacion_modelo" id="edit_socializacion_modelo">
                                    <option value="No">No</option>
                                    <option value="Sí">Sí</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">¿Envío brochure?</label>
                                <select class="form-select" name="envio_brochure" id="edit_envio_brochure">
                                    <option value="No">No</option>
                                    <option value="Sí">Sí</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Formulario</label>
                                <select class="form-select" name="formulario" id="edit_formulario">
                                    <option value="No">No</option>
                                    <option value="Si">Sí</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Entrevista</label>
                                <select class="form-select" name="entrevista" id="edit_entrevista">
                                    <option value="No">No</option>
                                    <option value="Si">Sí</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Examen Psicológico</label>
                                <select class="form-select" name="examen_psicologico" id="edit_examen_psicologico">
                                    <option value="No">No</option>
                                    <option value="Si">Sí</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Examen Coordinación</label>
                                <select class="form-select" name="examen_coordinacion" id="edit_examen_coordinacion">
                                    <option value="No">No</option>
                                    <option value="Si">Sí</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Aprobado</label>
                                <select class="form-select" name="aprobado" id="edit_aprobado">
                                    <option value="Pendiente">Pendiente</option>
                                    <option value="Si">Sí</option>
                                    <option value="No">No</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de Eliminación -->
    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEliminarLabel">
                        <i class="fas fa-trash me-2"></i>Eliminar Admisión
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formEliminar">
                    <div class="modal-body">
                        <input type="hidden" name="eliminar_admision" value="1">
                        <input type="hidden" name="id" id="delete_id">
                        <p>¿Estás seguro de que deseas eliminar la admisión de <strong id="delete_nombre"></strong>?</p>
                        <p class="text-danger"><small>Esta acción no se puede deshacer.</small></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash me-1"></i> Eliminar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    
    <script>
$(document).ready(function() {
    // Configurar DataTables CON LAS FLECHITAS
    const table = $('#tablaAdmisiones').DataTable({
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
        },
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
        columnDefs: [
            {
                targets: 0, // Primera columna (Fecha Inscripción)
                type: 'date-euro', // Especificar el tipo de fecha europea (DD/MM/YYYY)
                render: function(data, type, row) {
                    // Para visualización, mostrar como está
                    if (type === 'display' || type === 'filter') {
                        return data;
                    }
                    // Para ordenamiento, convertir a formato ISO
                    if (data) {
                        const parts = data.split('/');
                        if (parts.length === 3) {
                            return parts[2] + '-' + parts[1] + '-' + parts[0];
                        }
                    }
                    return data;
                }
            },
            {
                targets: -3, // Columna de Fecha Matrícula (penúltima tercera)
                type: 'date-euro',
                render: function(data, type, row) {
                    // Para visualización, mostrar como está
                    if (type === 'display' || type === 'filter') {
                        return data;
                    }
                    // Para ordenamiento, convertir a formato ISO
                    if (data && data !== 'No matriculado') {
                        const parts = data.split('/');
                        if (parts.length === 3) {
                            return parts[2] + '-' + parts[1] + '-' + parts[0];
                        }
                    }
                    return '1970-01-01'; // Valor por defecto para fechas vacías
                }
            }
        ],
        order: [[0, 'desc']], // Ordenar por primera columna descendente
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
        scrollX: true,
        autoWidth: false
    });

    // Inicializar Flatpickr para fecha de matrícula
    flatpickr("#edit_fecha_matricula", {
        dateFormat: "d/m/Y",
        locale: "es",
        allowInput: true,
        disableMobile: true
    });

    // Configurar tooltips de Bootstrap
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

        function editarAdmision(id) {
            fetch(`obtener_admision.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_id').value = data.id;
                    document.getElementById('edit_nombre_acudiente').value = data.nombre_acudiente;
                    document.getElementById('edit_nombre_estudiante').value = data.nombre_estudiante;
                    document.getElementById('edit_celular').value = data.celular;
                    document.getElementById('edit_correo_electronico').value = data.correo_electronico;
                    document.getElementById('edit_grado_aspira').value = data.grado_aspira;
                    document.getElementById('edit_como_encontro_colegio').value = data.como_encontro_colegio || '';
                    document.getElementById('edit_fecha_matricula').value = data.fecha_matricula_formateada || '';
                    document.getElementById('edit_formulario').value = data.formulario;
                    document.getElementById('edit_entrevista').value = data.entrevista;
                    document.getElementById('edit_examen_psicologico').value = data.examen_psicologico;
                    document.getElementById('edit_examen_coordinacion').value = data.examen_coordinacion;
                    document.getElementById('edit_aprobado').value = data.aprobado;
                    document.getElementById('edit_observaciones').value = data.observaciones || '';
                    
                    // NUEVOS CAMPOS
                    document.getElementById('edit_socializacion_modelo').value = data.socializacion_modelo || 'No';
                    document.getElementById('edit_envio_brochure').value = data.envio_brochure || 'No';
                    
                    const modal = new bootstrap.Modal(document.getElementById('modalEditar'));
                    modal.show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos para editar');
                });
        }

        function eliminarAdmision(id, nombre) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_nombre').textContent = nombre;
            
            const modal = new bootstrap.Modal(document.getElementById('modalEliminar'));
            modal.show();
        }

        function exportToExcel() {
            const table = document.getElementById('tablaAdmisiones');
            const wb = XLSX.utils.table_to_book(table, {sheet: "Admisiones"});
            XLSX.writeFile(wb, `seguimiento_admisiones_${new Date().toISOString().split('T')[0]}.xlsx`);
        }

        // Función para exportar a PDF
        function exportarPDF() {
            // Obtener los parámetros actuales de filtro
            const params = new URLSearchParams(window.location.search);
            params.set('exportar_pdf', '1');
            
            window.location.href = 'seguimiento_admisiones.php?' + params.toString();
        }

// Auto-submit para inputs de texto después de un delay - SOLO para filtros
let timeoutId;
document.querySelectorAll('#filterForm input[type="text"]').forEach(input => {
    input.addEventListener('input', function() {
        clearTimeout(timeoutId);
        timeoutId = setTimeout(() => {
            document.getElementById('filterForm').submit();
        }, 1000);
    });
});
    </script>
</body>
</html>