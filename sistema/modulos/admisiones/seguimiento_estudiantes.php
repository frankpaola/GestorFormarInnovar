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
    require_once 'pdf_estudiantes.php';
    exit;
}

// Procesar edición si viene por POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['editar_estudiante'])) {
        try {
            $id = $_POST['id'];
            $año = $_POST['año'];
            $sede = $_POST['sede'];
            $grado = $_POST['grado'];
            $curso = $_POST['curso'];
            $estado = $_POST['estado'];
            $genero = $_POST['genero'];
            $tipo_doc = $_POST['tipo_doc'];
            $nuip = $_POST['nuip'];
            $primer_apellido = $_POST['primer_apellido'];
            $segundo_apellido = $_POST['segundo_apellido'];
            $nombres_estudiante = $_POST['nombres_estudiante'];
            $nombre_padre_acudiente = $_POST['nombre_padre_acudiente'];
            $telefono_contacto = $_POST['telefono_contacto'];
            $correo_electronico = $_POST['correo_electronico'];
            
            $sql = "UPDATE registro_estudiantes SET 
                    año = ?, sede = ?, grado = ?, curso = ?, estado = ?, 
                    genero = ?, tipo_doc = ?, nuip = ?, primer_apellido = ?, 
                    segundo_apellido = ?, nombres_estudiante = ?, nombre_padre_acudiente = ?, 
                    telefono_contacto = ?, correo_electronico = ?
                    WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $año, $sede, $grado, $curso, $estado, $genero, $tipo_doc, 
                $nuip, $primer_apellido, $segundo_apellido, $nombres_estudiante, 
                $nombre_padre_acudiente, $telefono_contacto, $correo_electronico, $id
            ]);

            $_SESSION['mensaje_exito'] = "Estudiante actualizado correctamente";
            header("Location: seguimiento_estudiantes.php");
            exit;
        } catch (Exception $e) {
            $_SESSION['mensaje_error'] = "Error al actualizar: " . $e->getMessage();
        }
    }
    
    // Procesar eliminación
    if (isset($_POST['eliminar_estudiante'])) {
        try {
            $id = $_POST['id'];
            
            $sql = "DELETE FROM registro_estudiantes WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);

            $_SESSION['mensaje_exito'] = "Estudiante eliminado correctamente";
            header("Location: seguimiento_estudiantes.php");
            exit;
        } catch (Exception $e) {
            $_SESSION['mensaje_error'] = "Error al eliminar: " . $e->getMessage();
        }
    }
}

// Obtener parámetros de filtro
$filtro_sede = $_GET['sede'] ?? '';
$filtro_año = $_GET['año'] ?? '';
$filtro_grado = $_GET['grado'] ?? '';
$filtro_curso = $_GET['curso'] ?? '';
$filtro_estado = $_GET['estado'] ?? '';
$filtro_genero = $_GET['genero'] ?? '';
$filtro_estudiante = $_GET['estudiante'] ?? '';
$filtro_acudiente = $_GET['acudiente'] ?? '';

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
if ($filtro_año) {
    $where_conditions[] = "año = ?";
    $params[] = $filtro_año;
}
if ($filtro_grado) {
    $where_conditions[] = "grado = ?";
    $params[] = $filtro_grado;
}
if ($filtro_curso) {
    $where_conditions[] = "curso = ?";
    $params[] = $filtro_curso;
}
if ($filtro_estado) {
    $where_conditions[] = "estado = ?";
    $params[] = $filtro_estado;
}
if ($filtro_genero) {
    $where_conditions[] = "genero = ?";
    $params[] = $filtro_genero;
}
if ($filtro_estudiante) {
    $where_conditions[] = "(nombres_estudiante LIKE ? OR primer_apellido LIKE ? OR segundo_apellido LIKE ?)";
    $params[] = "%$filtro_estudiante%";
    $params[] = "%$filtro_estudiante%";
    $params[] = "%$filtro_estudiante%";
}
if ($filtro_acudiente) {
    $where_conditions[] = "nombre_padre_acudiente LIKE ?";
    $params[] = "%$filtro_acudiente%";
}

// Construir consulta final
$sql = "SELECT * FROM registro_estudiantes";
if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}
$sql .= " ORDER BY fecha_creacion DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$estudiantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener valores únicos para los filtros
$años_unicos = $pdo->query("SELECT DISTINCT año FROM registro_estudiantes ORDER BY año DESC")->fetchAll(PDO::FETCH_COLUMN);
$sedes_unicas = $pdo->query("SELECT DISTINCT sede FROM registro_estudiantes WHERE sede IS NOT NULL ORDER BY sede")->fetchAll(PDO::FETCH_COLUMN);

// Definir opciones fijas
$opciones_grado = ['Preescolar', 'Primaria', 'Secundaria', 'Bachillerato'];
$opciones_curso = [
    'Preescolar' => ['Prejardín', 'Jardín', 'Transición'],
    'Primaria' => ['Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto'],
    'Secundaria' => ['Sexto', 'Séptimo', 'Octavo', 'Noveno'],
    'Bachillerato' => ['Décimo', 'Undécimo']
];
$opciones_estado = ['Nuevo', 'Antiguo'];
$opciones_tipo_doc = ['RC', 'TI', 'CC', 'Otros'];
$opciones_genero = ['Masculino', 'Femenino', 'Otro'];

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
    <title>Registro de Estudiantes - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
:root {
    --primary-color: #2563eb;
    --secondary-color: #1e40af;
    --success-color: #16a34a;
    --warning-color: #facc15;
    --danger-color: #dc2626;
    --info-color: #0284c7;
}

body {
    background-color: #f9fafb;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    font-size: 0.875rem;
}

.page-header {
    background-color: var(--primary-color);
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    color: white;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.2);
}

.filter-section,
.table-container {
    background: white;
    border-radius: 10px;
    padding: 1.5rem;
    box-shadow: 0 1px 6px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
}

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

.badge-estado {
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}

.badge-nuevo {
    background-color: var(--success-color);
    color: white;
}

.badge-antiguo {
    background-color: var(--info-color);
    color: white;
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

.año-badge {
    background-color: #8b5cf6;
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}

.curso-badge {
    background-color: #f59e0b;
    color: white;
    padding: 0.3rem 0.6rem;
    border-radius: 0.375rem;
    font-size: 0.75rem;
}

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

.export-btn {
    background-color: var(--success-color);
    border: none;
    color: white;
}

.export-btn:hover {
    background-color: #15803d;
}

.btn-primary {
    background-color: var(--primary-color);
    border: none;
}

.btn-primary:hover {
    background-color: var(--secondary-color);
}

.modal-header {
    background-color: var(--primary-color);
    color: white;
}

.acciones-vertical {
    display: flex;
    flex-direction: column;
    gap: 4px;
    align-items: center;
}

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
                    <h2 class="mb-0 h4"><i class="fas fa-users me-2"></i> Registro de Estudiantes</h2>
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
                    <!--
                    <button class="btn btn-danger btn-sm ms-1" onclick="exportarPDF()">
                        <i class="fas fa-file-pdf me-1"></i> Exportar PDF
                    </button>
                    -->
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
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Año</label>
                        <select class="form-select form-select-sm filter-input" name="año" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <?php foreach ($años_unicos as $año): ?>
                                <option value="<?php echo $año; ?>" <?php echo $filtro_año == $año ? 'selected' : ''; ?>>
                                    <?php echo $año; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Grado</label>
                        <select class="form-select form-select-sm filter-input" name="grado" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <?php foreach ($opciones_grado as $grado): ?>
                                <option value="<?php echo $grado; ?>" <?php echo $filtro_grado == $grado ? 'selected' : ''; ?>>
                                    <?php echo $grado; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Curso</label>
                        <select class="form-select form-select-sm filter-input" name="curso" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <?php 
                            // Mostrar todos los cursos disponibles para filtro
                            $todos_cursos = [];
                            foreach ($opciones_curso as $cursos) {
                                $todos_cursos = array_merge($todos_cursos, $cursos);
                            }
                            foreach ($todos_cursos as $curso): ?>
                                <option value="<?php echo $curso; ?>" <?php echo $filtro_curso == $curso ? 'selected' : ''; ?>>
                                    <?php echo $curso; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Estado</label>
                        <select class="form-select form-select-sm filter-input" name="estado" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <?php foreach ($opciones_estado as $estado): ?>
                                <option value="<?php echo $estado; ?>" <?php echo $filtro_estado == $estado ? 'selected' : ''; ?>>
                                    <?php echo $estado; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-1">
                        <label class="form-label small fw-bold">Género</label>
                        <select class="form-select form-select-sm filter-input" name="genero" onchange="this.form.submit()">
                            <option value="">Todos</option>
                            <?php foreach ($opciones_genero as $genero): ?>
                                <option value="<?php echo $genero; ?>" <?php echo $filtro_genero == $genero ? 'selected' : ''; ?>>
                                    <?php echo $genero; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Estudiante</label>
                        <input type="text" class="form-control form-control-sm filter-input" name="estudiante" 
                               value="<?php echo htmlspecialchars($filtro_estudiante); ?>" 
                               placeholder="Buscar...">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label small fw-bold">Acudiente</label>
                        <input type="text" class="form-control form-control-sm filter-input" name="acudiente" 
                               value="<?php echo htmlspecialchars($filtro_acudiente); ?>" 
                               placeholder="Buscar...">
                    </div>
                    
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            <i class="fas fa-search"></i>
                        </button>
                        <a href="seguimiento_estudiantes.php" class="btn btn-outline-secondary btn-sm ms-1">
                            <i class="fas fa-undo"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Tabla -->
        <div class="table-container">
            <div class="table-responsive">
                <table id="tablaEstudiantes" class="table table-hover table-sm" style="width:100%">
                    <thead>
                        <tr>
                            <th>Fecha Registro</th>
                            <?php if ($mostrar_sede): ?>
                            <th>Sede</th>
                            <?php endif; ?>
                            <th>Año</th>
                            <th>Grado</th>
                            <th>Curso</th>
                            <th>Estado</th>
                            <th>Estudiante</th>
                            <th>Género</th>
                            <th>Documento</th>
                            <th>Acudiente</th>
                            <th>Teléfono</th>
                            <th>Email</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($estudiantes as $estudiante): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($estudiante['fecha_creacion'])); ?></td>
                            <?php if ($mostrar_sede): ?>
                            <td><span class="sede-badge"><?php echo $estudiante['sede']; ?></span></td>
                            <?php endif; ?>
                            <td><span class="año-badge"><?php echo $estudiante['año']; ?></span></td>
                            <td><span class="grado-badge"><?php echo $estudiante['grado']; ?></span></td>
                            <td><span class="curso-badge"><?php echo $estudiante['curso']; ?></span></td>
                            <td>
                                <span class="badge-estado badge-<?php echo strtolower($estudiante['estado']); ?>">
                                    <?php echo $estudiante['estado']; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($estudiante['primer_apellido'] . ' ' . $estudiante['segundo_apellido'] . ' ' . $estudiante['nombres_estudiante']); ?>
                            </td>
                            <td><?php echo $estudiante['genero']; ?></td>
                            <td>
                                <small><?php echo $estudiante['tipo_doc']; ?>: <?php echo $estudiante['nuip']; ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($estudiante['nombre_padre_acudiente']); ?></td>
                            <td><?php echo htmlspecialchars($estudiante['telefono_contacto']); ?></td>
                            <td><?php echo htmlspecialchars($estudiante['correo_electronico']); ?></td>
                            <td>
                                <div class="acciones-vertical">
                                    <button class="btn btn-edit btn-sm" onclick="editarEstudiante(<?php echo $estudiante['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-delete btn-sm" onclick="eliminarEstudiante(<?php echo $estudiante['id']; ?>, '<?php echo htmlspecialchars($estudiante['nombres_estudiante'] . ' ' . $estudiante['primer_apellido']); ?>')">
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
                        <i class="fas fa-edit me-2"></i>Editar Estudiante
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formEditar">
                    <div class="modal-body">
                        <input type="hidden" name="editar_estudiante" value="1">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="row">
                            <div class="col-md-2 mb-3">
                                <label class="form-label fw-bold">Año</label>
                                <input type="number" class="form-control" name="año" id="edit_año" required min="2020" max="2030">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label fw-bold">Sede</label>
                                <input type="text" class="form-control" name="sede" id="edit_sede">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label fw-bold">Grado</label>
                                <select class="form-select" name="grado" id="edit_grado" required onchange="actualizarCursos()">
                                    <option value="">Seleccionar grado</option>
                                    <?php foreach ($opciones_grado as $grado): ?>
                                        <option value="<?php echo $grado; ?>"><?php echo $grado; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label fw-bold">Curso</label>
                                <select class="form-select" name="curso" id="edit_curso" required>
                                    <option value="">Seleccionar curso</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label fw-bold">Estado</label>
                                <select class="form-select" name="estado" id="edit_estado" required>
                                    <option value="">Seleccionar estado</option>
                                    <?php foreach ($opciones_estado as $estado): ?>
                                        <option value="<?php echo $estado; ?>"><?php echo $estado; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label fw-bold">Género</label>
                                <select class="form-select" name="genero" id="edit_genero" required>
                                    <option value="">Seleccionar género</option>
                                    <?php foreach ($opciones_genero as $genero): ?>
                                        <option value="<?php echo $genero; ?>"><?php echo $genero; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Tipo Documento</label>
                                <select class="form-select" name="tipo_doc" id="edit_tipo_doc" required>
                                    <option value="">Seleccionar tipo</option>
                                    <?php foreach ($opciones_tipo_doc as $tipo): ?>
                                        <option value="<?php echo $tipo; ?>"><?php echo $tipo; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Número Documento</label>
                                <input type="text" class="form-control" name="nuip" id="edit_nuip" required>
                            </div>
                            
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Primer Apellido Estudiante</label>
                                <input type="text" class="form-control" name="primer_apellido" id="edit_primer_apellido" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label fw-bold">Segundo Apellido Estudiante</label>
                                <input type="text" class="form-control" name="segundo_apellido" id="edit_segundo_apellido">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Nombres del Estudiante</label>
                                <input type="text" class="form-control" name="nombres_estudiante" id="edit_nombres_estudiante" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Nombre del Acudiente</label>
                                <input type="text" class="form-control" name="nombre_padre_acudiente" id="edit_nombre_padre_acudiente">
                            </div>
                            
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Teléfono Contacto</label>
                                <input type="tel" class="form-control" name="telefono_contacto" id="edit_telefono_contacto">
                            </div>
                            
                            <div class="col-md-8 mb-3">
                                <label class="form-label fw-bold">Correo Electrónico</label>
                                <input type="email" class="form-control" name="correo_electronico" id="edit_correo_electronico">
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
                        <i class="fas fa-trash me-2"></i>Eliminar Estudiante
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" id="formEliminar">
                    <div class="modal-body">
                        <input type="hidden" name="eliminar_estudiante" value="1">
                        <input type="hidden" name="id" id="delete_id">
                        <p>¿Estás seguro de que deseas eliminar al estudiante <strong id="delete_nombre"></strong>?</p>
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
    
    <script>
        // Definir opciones de cursos por grado
        const opcionesCursos = {
            'Preescolar': ['Prejardín', 'Jardín', 'Transición'],
            'Primaria': ['Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto'],
            'Secundaria': ['Sexto', 'Séptimo', 'Octavo', 'Noveno'],
            'Bachillerato': ['Décimo', 'Undécimo']
        };

        function actualizarCursos() {
            const gradoSelect = document.getElementById('edit_grado');
            const cursoSelect = document.getElementById('edit_curso');
            const gradoSeleccionado = gradoSelect.value;
            
            // Limpiar opciones actuales
            cursoSelect.innerHTML = '<option value="">Seleccionar curso</option>';
            
            // Agregar nuevas opciones según el grado seleccionado
            if (gradoSeleccionado && opcionesCursos[gradoSeleccionado]) {
                opcionesCursos[gradoSeleccionado].forEach(curso => {
                    const option = document.createElement('option');
                    option.value = curso;
                    option.textContent = curso;
                    cursoSelect.appendChild(option);
                });
            }
        }

        $(document).ready(function() {
            // Configurar DataTables
            const table = $('#tablaEstudiantes').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
                },
                pageLength: 25,
                lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
                order: [[0, 'desc']],
                dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-6"i><"col-sm-12 col-md-6"p>>',
                scrollX: true,
                autoWidth: false
            });

            // Configurar tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });

        function editarEstudiante(id) {
            fetch(`obtener_estudiante.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('edit_id').value = data.id;
                    document.getElementById('edit_año').value = data.año;
                    document.getElementById('edit_sede').value = data.sede || '';
                    document.getElementById('edit_grado').value = data.grado || '';
                    document.getElementById('edit_estado').value = data.estado || '';
                    document.getElementById('edit_genero').value = data.genero;
                    document.getElementById('edit_tipo_doc').value = data.tipo_doc || '';
                    document.getElementById('edit_nuip').value = data.nuip || '';
                    document.getElementById('edit_primer_apellido').value = data.primer_apellido;
                    document.getElementById('edit_segundo_apellido').value = data.segundo_apellido || '';
                    document.getElementById('edit_nombres_estudiante').value = data.nombres_estudiante;
                    document.getElementById('edit_nombre_padre_acudiente').value = data.nombre_padre_acudiente || '';
                    document.getElementById('edit_telefono_contacto').value = data.telefono_contacto || '';
                    document.getElementById('edit_correo_electronico').value = data.correo_electronico || '';
                    
                    // Actualizar cursos según el grado
                    if (data.grado) {
                        actualizarCursos();
                        document.getElementById('edit_curso').value = data.curso || '';
                    }
                    
                    const modal = new bootstrap.Modal(document.getElementById('modalEditar'));
                    modal.show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar los datos para editar');
                });
        }

        function eliminarEstudiante(id, nombre) {
            document.getElementById('delete_id').value = id;
            document.getElementById('delete_nombre').textContent = nombre;
            
            const modal = new bootstrap.Modal(document.getElementById('modalEliminar'));
            modal.show();
        }

        //function exportarPDF() {
            //const params = new URLSearchParams(window.location.search);
            //params.set('exportar_pdf', '1');
            //window.location.href = 'seguimiento_estudiantes.php?' + params.toString();
        //}

        // Auto-submit para inputs de texto después de un delay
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