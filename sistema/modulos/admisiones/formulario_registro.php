<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria']);

$rol = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'superusuario';
$usuario_id = isset($_SESSION['usuario_id']) ? $_SESSION['usuario_id'] : null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);

$mensaje = '';
$tipo_mensaje = '';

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

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Si el usuario tiene sede específica, usar esa. Si es "Todas", usar la seleccionada en el formulario
        if ($sede_usuario !== 'Todas') {
            $sede = $sede_usuario;
        } else {
            $sede = $_POST['sede'];
        }
        
        $año = $_POST['año'];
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

        // Validar campos obligatorios
        if (empty($año) || empty($grado) || empty($curso) || empty($estado) || empty($genero) || 
            empty($tipo_doc) || empty($nuip) || empty($primer_apellido) || empty($nombres_estudiante)) {
            throw new Exception('Todos los campos obligatorios deben ser completados');
        }

        // Validar formato de correo si se proporciona
        if (!empty($correo_electronico) && !filter_var($correo_electronico, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('El formato del correo electrónico no es válido');
        }

        // Validar que el curso pertenece al grado seleccionado
        if (!in_array($curso, $opciones_curso[$grado])) {
            throw new Exception('El curso seleccionado no corresponde al grado');
        }

        // Insertar en la base de datos
        $sql = "INSERT INTO registro_estudiantes (año, sede, grado, curso, estado, genero, tipo_doc, nuip, 
                primer_apellido, segundo_apellido, nombres_estudiante, nombre_padre_acudiente, 
                telefono_contacto, correo_electronico) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $año, $sede, $grado, $curso, $estado, $genero, $tipo_doc, $nuip,
            $primer_apellido, $segundo_apellido, $nombres_estudiante, $nombre_padre_acudiente,
            $telefono_contacto, $correo_electronico
        ]);

        $mensaje = 'Estudiante registrado exitosamente';
        $tipo_mensaje = 'success';

        // Limpiar el formulario después del éxito
        $_POST = [];

    } catch (Exception $e) {
        $mensaje = 'Error al registrar el estudiante: ' . $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Estudiantes - Gestor Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
        }
        
        body {
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .form-container {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            margin-bottom: 2rem;
        }
        
        .page-header {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
        }
        
        .btn-primary {
            background: linear-gradient(to right, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 30px;
            padding: 10px 30px;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            background: linear-gradient(to right, var(--secondary-color), var(--primary-color));
            transform: translateY(-2px);
        }
        
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        
        .sede-info {
            background: #e3f2fd;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid #2196f3;
        }
        
        .sede-badge {
            background: #4cc9f0;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .form-control:disabled, .form-select:disabled {
            background-color: #e9ecef;
            opacity: 1;
        }
        
        .optional-field {
            color: #6c757d;
            font-size: 0.875rem;
        }
        
        .section-title {
            color: var(--primary-color);
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .campo-info {
            margin-bottom: 0;
        }
        
        .form-text {
            font-size: 0.8rem;
            color: #6c757d;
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
    
    <div class="container py-4">
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-0"><i class="fas fa-user-plus me-2 text-primary"></i> Registro de Estudiantes</h2>
                    <?php if ($sede_usuario !== 'Todas'): ?>
                        <span class="sede-badge mt-2">
                            <i class="fas fa-map-marker-alt me-1"></i>Sede: <?php echo $sede_usuario; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left me-1"></i> Volver al Dashboard
                </a>
            </div>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                <?php echo $mensaje; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" id="formEstudiante">
                <!-- Información de Sede -->
                <?php if ($sede_usuario !== 'Todas'): ?>
                    <div class="sede-info">
                        <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Información de Sede</h6>
                        <p class="mb-0">El estudiante se registrará automáticamente para la sede: <strong><?php echo $sede_usuario; ?></strong></p>
                        <input type="hidden" name="sede" value="<?php echo $sede_usuario; ?>">
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <label for="sede" class="form-label required-field">Sede</label>
                        <select class="form-select" id="sede" name="sede" required>
                            <option value="">Seleccionar sede</option>
                            <option value="Fusagasugá" <?php echo (isset($_POST['sede']) && $_POST['sede'] == 'Fusagasugá') ? 'selected' : ''; ?>>Fusagasugá</option>
                            <option value="Girardot" <?php echo (isset($_POST['sede']) && $_POST['sede'] == 'Girardot') ? 'selected' : ''; ?>>Girardot</option>
                        </select>
                    </div>
                <?php endif; ?>

                <!-- Información Académica -->
                <div class="row">
                    <div class="col-12">
                        <h6 class="section-title"><i class="fas fa-graduation-cap me-2"></i>Información Académica</h6>
                    </div>
                    
                    <div class="info-grid">
                        <!-- Año -->
                        <div class="campo-info">
                            <label for="año" class="form-label required-field">Año</label>
                            <input type="number" class="form-control" id="año" name="año" 
                                   value="<?php echo isset($_POST['año']) ? htmlspecialchars($_POST['año']) : date('Y'); ?>" 
                                   min="2020" max="2030" required>
                        </div>

                        <!-- Grado -->
                        <div class="campo-info">
                            <label for="grado" class="form-label required-field">Grado</label>
                            <select class="form-select" id="grado" name="grado" required onchange="actualizarCursos()">
                                <option value="">Seleccionar grado</option>
                                <?php foreach ($opciones_grado as $grado): ?>
                                    <option value="<?php echo $grado; ?>" <?php echo (isset($_POST['grado']) && $_POST['grado'] == $grado) ? 'selected' : ''; ?>>
                                        <?php echo $grado; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Curso -->
                        <div class="campo-info">
                            <label for="curso" class="form-label required-field">Curso</label>
                            <select class="form-select" id="curso" name="curso" required>
                                <option value="">Seleccionar curso</option>
                            </select>
                        </div>

                        <!-- Estado -->
                        <div class="campo-info">
                            <label for="estado" class="form-label required-field">Estado</label>
                            <select class="form-select" id="estado" name="estado" required>
                                <option value="">Seleccionar estado</option>
                                <?php foreach ($opciones_estado as $estado): ?>
                                    <option value="<?php echo $estado; ?>" <?php echo (isset($_POST['estado']) && $_POST['estado'] == $estado) ? 'selected' : ''; ?>>
                                        <?php echo $estado; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Información Personal del Estudiante -->
                <div class="row mt-4">
                    <div class="col-12">
                        <h6 class="section-title"><i class="fas fa-user me-2"></i>Información Personal del Estudiante</h6>
                    </div>
                    
                    <div class="col-md-6">
                        <!-- Primer Apellido -->
                        <div class="mb-3">
                            <label for="primer_apellido" class="form-label required-field">Primer Apellido</label>
                            <input type="text" class="form-control" id="primer_apellido" name="primer_apellido" 
                                   value="<?php echo isset($_POST['primer_apellido']) ? htmlspecialchars($_POST['primer_apellido']) : ''; ?>" 
                                   required>
                        </div>

                        <!-- Segundo Apellido -->
                        <div class="mb-3">
                            <label for="segundo_apellido" class="form-label">Segundo Apellido</label>
                            <input type="text" class="form-control" id="segundo_apellido" name="segundo_apellido" 
                                   value="<?php echo isset($_POST['segundo_apellido']) ? htmlspecialchars($_POST['segundo_apellido']) : ''; ?>">
                        </div>

                        <!-- Nombres del Estudiante -->
                        <div class="mb-3">
                            <label for="nombres_estudiante" class="form-label required-field">Nombres del Estudiante</label>
                            <input type="text" class="form-control" id="nombres_estudiante" name="nombres_estudiante" 
                                   value="<?php echo isset($_POST['nombres_estudiante']) ? htmlspecialchars($_POST['nombres_estudiante']) : ''; ?>" 
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <!-- Género -->
                        <div class="mb-3">
                            <label for="genero" class="form-label required-field">Género</label>
                            <select class="form-select" id="genero" name="genero" required>
                                <option value="">Seleccionar género</option>
                                <?php foreach ($opciones_genero as $genero): ?>
                                    <option value="<?php echo $genero; ?>" <?php echo (isset($_POST['genero']) && $_POST['genero'] == $genero) ? 'selected' : ''; ?>>
                                        <?php echo $genero; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Tipo de Documento -->
                        <div class="mb-3">
                            <label for="tipo_doc" class="form-label required-field">Tipo de Documento</label>
                            <select class="form-select" id="tipo_doc" name="tipo_doc" required>
                                <option value="">Seleccionar tipo</option>
                                <?php foreach ($opciones_tipo_doc as $tipo): ?>
                                    <option value="<?php echo $tipo; ?>" <?php echo (isset($_POST['tipo_doc']) && $_POST['tipo_doc'] == $tipo) ? 'selected' : ''; ?>>
                                        <?php echo $tipo; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Número de Documento -->
                        <div class="mb-3">
                            <label for="nuip" class="form-label required-field">Número de Documento</label>
                            <input type="text" class="form-control" id="nuip" name="nuip" 
                                   value="<?php echo isset($_POST['nuip']) ? htmlspecialchars($_POST['nuip']) : ''; ?>" 
                                   required>
                        </div>
                    </div>
                </div>

                <!-- Información de Contacto -->
                <div class="row mt-4">
                    <div class="col-12">
                        <h6 class="section-title"><i class="fas fa-address-book me-2"></i>Información de Contacto</h6>
                    </div>
                    
                    <div class="col-md-6">
                        <!-- Nombre del Acudiente -->
                        <div class="mb-3">
                            <label for="nombre_padre_acudiente" class="form-label required-field">Nombre del Acudiente</label>
                            <input type="text" class="form-control" id="nombre_padre_acudiente" name="nombre_padre_acudiente" 
                                   value="<?php echo isset($_POST['nombre_padre_acudiente']) ? htmlspecialchars($_POST['nombre_padre_acudiente']) : ''; ?>" 
                                   required>
                        </div>

                        <!-- Teléfono de Contacto -->
                        <div class="mb-3">
                            <label for="telefono_contacto" class="form-label required-field">Teléfono de Contacto</label>
                            <input type="tel" class="form-control" id="telefono_contacto" name="telefono_contacto" 
                                   value="<?php echo isset($_POST['telefono_contacto']) ? htmlspecialchars($_POST['telefono_contacto']) : ''; ?>" 
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <!-- Correo Electrónico -->
                        <div class="mb-3">
                            <label for="correo_electronico" class="form-label">Correo Electrónico</label>
                            <input type="email" class="form-control" id="correo_electronico" name="correo_electronico" 
                                   value="<?php echo isset($_POST['correo_electronico']) ? htmlspecialchars($_POST['correo_electronico']) : ''; ?>">
                        </div>
                    </div>
                </div>

                <!-- Botones -->
                <div class="row mt-4">
                    <div class="col-12 text-center">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i> Registrar Estudiante
                        </button>
                        <button type="reset" class="btn btn-outline-secondary btn-lg ms-2" onclick="limpiarFormulario()">
                            <i class="fas fa-undo me-2"></i> Limpiar Formulario
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Definir opciones de cursos por grado
        const opcionesCursos = {
            'Preescolar': ['Prejardín', 'Jardín', 'Transición'],
            'Primaria': ['Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto'],
            'Secundaria': ['Sexto', 'Séptimo', 'Octavo', 'Noveno'],
            'Bachillerato': ['Décimo', 'Undécimo']
        };

        function actualizarCursos() {
            const gradoSelect = document.getElementById('grado');
            const cursoSelect = document.getElementById('curso');
            const gradoSeleccionado = gradoSelect.value;
            
            // Limpiar opciones actuales
            cursoSelect.innerHTML = '<option value="">Seleccionar curso</option>';
            
            // Agregar nuevas opciones según el grado seleccionado
            if (gradoSeleccionado && opcionesCursos[gradoSeleccionado]) {
                opcionesCursos[gradoSeleccionado].forEach(curso => {
                    const option = document.createElement('option');
                    option.value = curso;
                    option.textContent = curso;
                    
                    // Mantener selección si existe
                    const cursoAnterior = '<?php echo isset($_POST["curso"]) ? $_POST["curso"] : ""; ?>';
                    if (curso === cursoAnterior) {
                        option.selected = true;
                    }
                    
                    cursoSelect.appendChild(option);
                });
            }
        }

        function limpiarFormulario() {
            document.getElementById('curso').innerHTML = '<option value="">Seleccionar curso</option>';
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Actualizar cursos al cargar la página si ya hay un grado seleccionado
            const gradoSeleccionado = document.getElementById('grado').value;
            if (gradoSeleccionado) {
                actualizarCursos();
            }

            // Validación del formulario
            document.getElementById('formEstudiante').addEventListener('submit', function(e) {
                let sede = '<?php echo $sede_usuario; ?>';
                let año = document.getElementById('año').value;
                let grado = document.getElementById('grado').value;
                let curso = document.getElementById('curso').value;
                let estado = document.getElementById('estado').value;
                let genero = document.getElementById('genero').value;
                let tipoDoc = document.getElementById('tipo_doc').value;
                let nuip = document.getElementById('nuip').value;
                let primerApellido = document.getElementById('primer_apellido').value;
                let nombres = document.getElementById('nombres_estudiante').value;
                let acudiente = document.getElementById('nombre_padre_acudiente').value;
                let telefono = document.getElementById('telefono_contacto').value;

                // Si el usuario tiene "Todas" las sedes, validar que seleccionó una
                if (sede === 'Todas') {
                    sede = document.getElementById('sede').value;
                }

                if (!sede || !año || !grado || !curso || !estado || !genero || !tipoDoc || 
                    !nuip || !primerApellido || !nombres || !acudiente || !telefono) {
                    e.preventDefault();
                    alert('Por favor complete todos los campos obligatorios (*)');
                    return false;
                }

                // Validar que el curso pertenece al grado seleccionado
                if (grado && curso && opcionesCursos[grado] && !opcionesCursos[grado].includes(curso)) {
                    e.preventDefault();
                    alert('El curso seleccionado no corresponde al grado. Por favor seleccione un curso válido.');
                    return false;
                }
            });
        });
    </script>
</body>
</html>