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

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Si el usuario tiene sede específica, usar esa. Si es "Todas", usar la seleccionada en el formulario
        if ($sede_usuario !== 'Todas') {
            $sede = $sede_usuario;
        } else {
            $sede = $_POST['sede'];
        }
        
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
        
        // Nuevos campos (no obligatorios)
        $fecha_matricula = null;
        if (!empty($_POST['fecha_matricula'])) {
            // Convertir formato DD/MM/AAAA a AAAA-MM-DD para MySQL
            $fecha_es = $_POST['fecha_matricula'];
            $partes_fecha = explode('/', $fecha_es);
            if (count($partes_fecha) === 3) {
                $fecha_matricula = $partes_fecha[2] . '-' . $partes_fecha[1] . '-' . $partes_fecha[0];
            }
        }
        
        $como_encontro_colegio = !empty($_POST['como_encontro_colegio']) ? $_POST['como_encontro_colegio'] : null;
        
        // NUEVOS CAMPOS: Socialización modelo educativo y envío de brochure
        $socializacion_modelo = !empty($_POST['socializacion_modelo']) ? $_POST['socializacion_modelo'] : 'No';
        $envio_brochure = !empty($_POST['envio_brochure']) ? $_POST['envio_brochure'] : 'No';

        // Validar campos obligatorios
        if (empty($nombre_acudiente) || empty($nombre_estudiante) || empty($celular) || empty($correo_electronico) || empty($grado_aspira)) {
            throw new Exception('Todos los campos obligatorios deben ser completados');
        }

        // Validar formato de correo
        if (!filter_var($correo_electronico, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('El formato del correo electrónico no es válido');
        }

        // Insertar en la base de datos
        $sql = "INSERT INTO admisiones (sede, nombre_acudiente, nombre_estudiante, celular, correo_electronico, 
                grado_aspira, formulario, entrevista, examen_psicologico, examen_coordinacion, aprobado, 
                observaciones, fecha_matricula, como_encontro_colegio, socializacion_modelo, envio_brochure) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $sede, $nombre_acudiente, $nombre_estudiante, $celular, $correo_electronico,
            $grado_aspira, $formulario, $entrevista, $examen_psicologico, $examen_coordinacion,
            $aprobado, $observaciones, $fecha_matricula, $como_encontro_colegio, $socializacion_modelo, $envio_brochure
        ]);

        $mensaje = 'Inscripción registrada exitosamente';
        $tipo_mensaje = 'success';

        // Limpiar el formulario después del éxito
        $_POST = [];

    } catch (Exception $e) {
        $mensaje = 'Error al registrar la inscripción: ' . $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulario de Inscripción - Admisiones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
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
        
        .proceso-admision-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .campo-proceso {
            margin-bottom: 0;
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
                    <h2 class="mb-0"><i class="fas fa-file-signature me-2 text-primary"></i> Formulario de Inscripción</h2>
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
            <form method="POST" id="formInscripcion">
                <!-- Información de Sede -->
                <?php if ($sede_usuario !== 'Todas'): ?>
                    <div class="sede-info">
                        <h6 class="mb-2"><i class="fas fa-info-circle me-2"></i>Información de Sede</h6>
                        <p class="mb-0">La inscripción se registrará automáticamente para la sede: <strong><?php echo $sede_usuario; ?></strong></p>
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

                <div class="row">
                    <!-- Columna Izquierda -->
                    <div class="col-md-6">
                        <!-- Nombre del Acudiente -->
                        <div class="mb-3">
                            <label for="nombre_acudiente" class="form-label required-field">Nombre del Acudiente</label>
                            <input type="text" class="form-control" id="nombre_acudiente" name="nombre_acudiente" 
                                   value="<?php echo isset($_POST['nombre_acudiente']) ? htmlspecialchars($_POST['nombre_acudiente']) : ''; ?>" 
                                   required>
                        </div>

                        <!-- Nombre del Estudiante -->
                        <div class="mb-3">
                            <label for="nombre_estudiante" class="form-label required-field">Nombre del Estudiante</label>
                            <input type="text" class="form-control" id="nombre_estudiante" name="nombre_estudiante" 
                                   value="<?php echo isset($_POST['nombre_estudiante']) ? htmlspecialchars($_POST['nombre_estudiante']) : ''; ?>" 
                                   required>
                        </div>

                        <!-- Celular -->
                        <div class="mb-3">
                            <label for="celular" class="form-label required-field">Celular</label>
                            <input type="tel" class="form-control" id="celular" name="celular" 
                                   value="<?php echo isset($_POST['celular']) ? htmlspecialchars($_POST['celular']) : ''; ?>" 
                                   required>
                        </div>
                    </div>

                    <!-- Columna Derecha -->
                    <div class="col-md-6">
                        <!-- Correo Electrónico -->
                        <div class="mb-3">
                            <label for="correo_electronico" class="form-label required-field">Correo Electrónico</label>
                            <input type="email" class="form-control" id="correo_electronico" name="correo_electronico" 
                                   value="<?php echo isset($_POST['correo_electronico']) ? htmlspecialchars($_POST['correo_electronico']) : ''; ?>" 
                                   required>
                        </div>

                        <!-- Grado al que aspira -->
                        <div class="mb-3">
                            <label for="grado_aspira" class="form-label required-field">Grado al que aspira</label>
                            <select class="form-select" id="grado_aspira" name="grado_aspira" required>
                                <option value="">Seleccionar grado</option>
                                <option value="Pre-jardín" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Pre-jardín') ? 'selected' : ''; ?>>Pre-jardín</option>
                                <option value="Jardín" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Jardín') ? 'selected' : ''; ?>>Jardín</option>
                                <option value="Transición" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Transición') ? 'selected' : ''; ?>>Transición</option>
                                <option value="Primero" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Primero') ? 'selected' : ''; ?>>Primero</option>
                                <option value="Segundo" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Segundo') ? 'selected' : ''; ?>>Segundo</option>
                                <option value="Tercero" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Tercero') ? 'selected' : ''; ?>>Tercero</option>
                                <option value="Cuarto" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Cuarto') ? 'selected' : ''; ?>>Cuarto</option>
                                <option value="Quinto" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Quinto') ? 'selected' : ''; ?>>Quinto</option>
                                <option value="Sexto" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Sexto') ? 'selected' : ''; ?>>Sexto</option>
                                <option value="Séptimo" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Séptimo') ? 'selected' : ''; ?>>Séptimo</option>
                                <option value="Octavo" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Octavo') ? 'selected' : ''; ?>>Octavo</option>
                                <option value="Noveno" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Noveno') ? 'selected' : ''; ?>>Noveno</option>
                                <option value="Décimo" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Décimo') ? 'selected' : ''; ?>>Décimo</option>
                                <option value="Undécimo" <?php echo (isset($_POST['grado_aspira']) && $_POST['grado_aspira'] == 'Undécimo') ? 'selected' : ''; ?>>Undécimo</option>
                            </select>
                        </div>

                        <!-- Cómo encontró el colegio -->
                        <div class="mb-3">
                            <label for="como_encontro_colegio" class="form-label">
                                ¿Cómo encontró el colegio?
                                <span class="optional-field"></span>
                            </label>
                            <select class="form-select" id="como_encontro_colegio" name="como_encontro_colegio">
                                <option value="">Seleccionar opción</option>
                                <option value="Facebook" <?php echo (isset($_POST['como_encontro_colegio']) && $_POST['como_encontro_colegio'] == 'Facebook') ? 'selected' : ''; ?>>Facebook</option>
                                <option value="Instagram" <?php echo (isset($_POST['como_encontro_colegio']) && $_POST['como_encontro_colegio'] == 'Instagram') ? 'selected' : ''; ?>>Instagram</option>
                                <option value="Tiktok" <?php echo (isset($_POST['como_encontro_colegio']) && $_POST['como_encontro_colegio'] == 'Tiktok') ? 'selected' : ''; ?>>Tiktok</option>
                                <option value="Whatsapp" <?php echo (isset($_POST['como_encontro_colegio']) && $_POST['como_encontro_colegio'] == 'Whatsapp') ? 'selected' : ''; ?>>Whatsapp</option>
                                <option value="Referidos" <?php echo (isset($_POST['como_encontro_colegio']) && $_POST['como_encontro_colegio'] == 'Referidos') ? 'selected' : ''; ?>>Referidos</option>
                                <option value="Búsqueda Google" <?php echo (isset($_POST['como_encontro_colegio']) && $_POST['como_encontro_colegio'] == 'Búsqueda Google') ? 'selected' : ''; ?>>Búsqueda Google</option>
                                <option value="Otro" <?php echo (isset($_POST['como_encontro_colegio']) && $_POST['como_encontro_colegio'] == 'Otro') ? 'selected' : ''; ?>>Otro</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Fecha de Matrícula -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="fecha_matricula" class="form-label">
                                Fecha de Matrícula
                                <span class="optional-field"></span>
                            </label>
                            <input type="text" class="form-control" id="fecha_matricula" name="fecha_matricula" 
                                   value="<?php echo isset($_POST['fecha_matricula']) ? htmlspecialchars($_POST['fecha_matricula']) : ''; ?>" 
                                   placeholder="DD/MM/AAAA">
                            <div class="form-text">Esta fecha es diferente a la fecha de inscripción. Se refiere a cuando se matricula formalmente al estudiante.</div>
                        </div>
                    </div>
                </div>

                <!-- Proceso de Admisión - TODOS los campos -->
                <div class="row mt-3">
                    <div class="col-12">
                        <h6 class="section-title"><i class="fas fa-clipboard-check me-2"></i>Proceso de Admisión</h6>
                    </div>
                    
                    <div class="proceso-admision-grid">
                        <!-- NUEVOS CAMPOS: Socialización modelo educativo y envío de brochure (PRIMERO) -->
                        <div class="campo-proceso">
                            <label for="socializacion_modelo" class="form-label">Socialización del modelo educativo</label>
                            <select class="form-select" id="socializacion_modelo" name="socializacion_modelo">
                                <option value="No" <?php echo (isset($_POST['socializacion_modelo']) && $_POST['socializacion_modelo'] == 'No') ? 'selected' : ''; ?>>No</option>
                                <option value="Sí" <?php echo (isset($_POST['socializacion_modelo']) && $_POST['socializacion_modelo'] == 'Sí') ? 'selected' : ''; ?>>Sí</option>
                            </select>
                        </div>

                        <div class="campo-proceso">
                            <label for="envio_brochure" class="form-label">¿Se envió brochure?</label>
                            <select class="form-select" id="envio_brochure" name="envio_brochure">
                                <option value="No" <?php echo (isset($_POST['envio_brochure']) && $_POST['envio_brochure'] == 'No') ? 'selected' : ''; ?>>No</option>
                                <option value="Sí" <?php echo (isset($_POST['envio_brochure']) && $_POST['envio_brochure'] == 'Sí') ? 'selected' : ''; ?>>Sí</option>
                            </select>
                        </div>

                        <!-- Campos originales del proceso (DESPUÉS) -->
                        <div class="campo-proceso">
                            <label for="formulario" class="form-label">Formulario</label>
                            <select class="form-select" id="formulario" name="formulario">
                                <option value="No" <?php echo (isset($_POST['formulario']) && $_POST['formulario'] == 'No') ? 'selected' : ''; ?>>No</option>
                                <option value="Si" <?php echo (isset($_POST['formulario']) && $_POST['formulario'] == 'Si') ? 'selected' : ''; ?>>Sí</option>
                            </select>
                        </div>

                        <div class="campo-proceso">
                            <label for="entrevista" class="form-label">Entrevista</label>
                            <select class="form-select" id="entrevista" name="entrevista">
                                <option value="No" <?php echo (isset($_POST['entrevista']) && $_POST['entrevista'] == 'No') ? 'selected' : ''; ?>>No</option>
                                <option value="Si" <?php echo (isset($_POST['entrevista']) && $_POST['entrevista'] == 'Si') ? 'selected' : ''; ?>>Sí</option>
                            </select>
                        </div>

                        <div class="campo-proceso">
                            <label for="examen_psicologico" class="form-label">Examen Psicológico</label>
                            <select class="form-select" id="examen_psicologico" name="examen_psicologico">
                                <option value="No" <?php echo (isset($_POST['examen_psicologico']) && $_POST['examen_psicologico'] == 'No') ? 'selected' : ''; ?>>No</option>
                                <option value="Si" <?php echo (isset($_POST['examen_psicologico']) && $_POST['examen_psicologico'] == 'Si') ? 'selected' : ''; ?>>Sí</option>
                            </select>
                        </div>

                        <div class="campo-proceso">
                            <label for="examen_coordinacion" class="form-label">Examen Coordinación</label>
                            <select class="form-select" id="examen_coordinacion" name="examen_coordinacion">
                                <option value="No" <?php echo (isset($_POST['examen_coordinacion']) && $_POST['examen_coordinacion'] == 'No') ? 'selected' : ''; ?>>No</option>
                                <option value="Si" <?php echo (isset($_POST['examen_coordinacion']) && $_POST['examen_coordinacion'] == 'Si') ? 'selected' : ''; ?>>Sí</option>
                            </select>
                        </div>

                        <!-- Campo Aprobado con 3 estados -->
                        <div class="campo-proceso">
                            <label for="aprobado" class="form-label">Aprobado</label>
                            <select class="form-select" id="aprobado" name="aprobado">
                                <option value="Pendiente" <?php echo (isset($_POST['aprobado']) && $_POST['aprobado'] == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                                <option value="Si" <?php echo (isset($_POST['aprobado']) && $_POST['aprobado'] == 'Si') ? 'selected' : ''; ?>>Sí</option>
                                <option value="No" <?php echo (isset($_POST['aprobado']) && $_POST['aprobado'] == 'No') ? 'selected' : ''; ?>>No</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Observaciones -->
                <div class="mb-3">
                    <label for="observaciones" class="form-label">Observaciones</label>
                    <textarea class="form-control" id="observaciones" name="observaciones" rows="3" placeholder="Observaciones adicionales del proceso de admisión..."><?php echo isset($_POST['observaciones']) ? htmlspecialchars($_POST['observaciones']) : ''; ?></textarea>
                </div>

                <!-- Botones -->
                <div class="row mt-4">
                    <div class="col-12 text-center">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-save me-2"></i> Registrar Inscripción
                        </button>
                        <button type="reset" class="btn btn-outline-secondary btn-lg ms-2">
                            <i class="fas fa-undo me-2"></i> Limpiar Formulario
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar el calendario para fecha de matrícula con formato día/mes/año
            flatpickr("#fecha_matricula", {
                dateFormat: "d/m/Y",
                locale: "es",
                allowInput: true,
                disableMobile: true,
                maxDate: "today"
            });

            // Validación básica del formulario
            document.getElementById('formInscripcion').addEventListener('submit', function(e) {
                let sede = '<?php echo $sede_usuario; ?>';
                let nombreAcudiente = document.getElementById('nombre_acudiente').value;
                let nombreEstudiante = document.getElementById('nombre_estudiante').value;
                let celular = document.getElementById('celular').value;
                let correo = document.getElementById('correo_electronico').value;
                let grado = document.getElementById('grado_aspira').value;

                // Si el usuario tiene "Todas" las sedes, validar que seleccionó una
                if (sede === 'Todas') {
                    sede = document.getElementById('sede').value;
                }

                if (!sede || !nombreAcudiente || !nombreEstudiante || !celular || !correo || !grado) {
                    e.preventDefault();
                    alert('Por favor complete todos los campos obligatorios (*)');
                    return false;
                }
            });
        });
    </script>
</body>
</html>