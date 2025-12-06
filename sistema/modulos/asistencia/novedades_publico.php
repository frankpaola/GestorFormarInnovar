<?php
// novedades_publico.php
session_start();
require_once '../../config/paths.php';
require_once CORE_DIR . 'db.php';

// Procesar envío de novedad
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_novedad'])) {
    try {
        $pdo->beginTransaction();
        
        // Validar archivo para incapacidad
        $tipo_novedad_id = $_POST['tipo_novedad'];
        $requiere_archivo = false;
        
        // Verificar si requiere archivo
        $sql_tipo = "SELECT requiere_archivo FROM as_tipos_novedad WHERE id = ?";
        $stmt_tipo = $pdo->prepare($sql_tipo);
        $stmt_tipo->execute([$tipo_novedad_id]);
        $tipo_novedad = $stmt_tipo->fetch(PDO::FETCH_ASSOC);
        
        if ($tipo_novedad && $tipo_novedad['requiere_archivo']) {
            $requiere_archivo = true;
            if (!isset($_FILES['archivo_adjunto']) || $_FILES['archivo_adjunto']['error'] != UPLOAD_ERR_OK) {
                throw new Exception("Para incapacidades es obligatorio adjuntar el documento médico.");
            }
        }
        
        // Generar código único
        $codigo_novedad = 'NOV-' . strtoupper(uniqid());
        
        // Procesar archivo si existe
        $nombre_archivo = null;
        if (isset($_FILES['archivo_adjunto']) && $_FILES['archivo_adjunto']['error'] == UPLOAD_ERR_OK) {
            $extension = pathinfo($_FILES['archivo_adjunto']['name'], PATHINFO_EXTENSION);
            $nombre_archivo = $codigo_novedad . '.' . $extension;
            
            // Crear directorio de uploads si no existe
            $upload_dir = __DIR__ . '/../../uploads/novedades/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $ruta_archivo = $upload_dir . $nombre_archivo;
            
            // Mover archivo
            if (!move_uploaded_file($_FILES['archivo_adjunto']['tmp_name'], $ruta_archivo)) {
                throw new Exception("Error al subir el archivo adjunto.");
            }
        }
        
        // Insertar novedad
        $stmt = $pdo->prepare("
            INSERT INTO as_novedades 
            (codigo_novedad, sede, nombre_acudiente, telefono_acudiente,
             estudiante_id, grado_estudiante, fecha_novedad, tipo_novedad_id, mensaje, 
             archivo_adjunto, ip_solicitud)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $codigo_novedad,
            $_POST['sede'],
            $_POST['nombre_acudiente'],
            $_POST['telefono_acudiente'],
            $_POST['estudiante_id'],
            $_POST['grado_estudiante'],
            $_POST['fecha_novedad'],
            $tipo_novedad_id,
            $_POST['mensaje'],
            $nombre_archivo,
            $_SERVER['REMOTE_ADDR']
        ]);
        
        $pdo->commit();
        
        $_SESSION['novedad_creada'] = $codigo_novedad;
        $_SESSION['resumen_novedad'] = [
            'sede' => $_POST['sede'],
            'nombre_acudiente' => $_POST['nombre_acudiente'],
            'estudiante' => $_POST['nombre_estudiante'],
            'grado' => $_POST['grado_estudiante'],
            'fecha' => $_POST['fecha_novedad'],
            'tipo' => $_POST['nombre_tipo_novedad'],
            'mensaje' => $_POST['mensaje']
        ];
        
        header('Location: novedades_publico.php?confirmar=1');
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Procesar confirmación final
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_novedad'])) {
    $_SESSION['novedad_confirmada'] = true;
    header('Location: novedades_publico.php?success=1');
    exit;
}

// Obtener tipos de novedad
$tipos_novedad = $pdo->query("SELECT * FROM as_tipos_novedad WHERE activo = 1")->fetchAll(PDO::FETCH_ASSOC);

$success = isset($_GET['success']);
$confirmar = isset($_GET['confirmar']);
$novedad_creada = $_SESSION['novedad_creada'] ?? '';
$resumen_novedad = $_SESSION['resumen_novedad'] ?? [];
$novedad_confirmada = $_SESSION['novedad_confirmada'] ?? false;

// Limpiar sesiones después de usar
if ($success) {
    unset($_SESSION['novedad_creada'], $_SESSION['resumen_novedad'], $_SESSION['novedad_confirmada']);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportar Novedad - Formar Innovar Colegio Campestre</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #9eb0ffff 0%, #d1a4ffff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 15px 0;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .card-header {
            background: linear-gradient(135deg, #2c64b8ff, #93a4d1ff);
            border-radius: 12px 12px 0 0 !important;
            padding: 20px 15px;
        }
        .logo-container {
            text-align: center;
            margin-bottom: 15px;
        }
        .logo {
            max-width: 150px;
            height: auto;
            margin-bottom: 12px;
        }
        .form-label {
            font-weight: 600;
            color: #2c5aa0;
            margin-bottom: 6px;
            font-size: 0.95rem;
        }
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 12px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #2c5aa0;
            box-shadow: 0 0 0 0.2rem rgba(44, 90, 160, 0.25);
        }
        .btn-primary {
            background: linear-gradient(135deg, #2c5aa0, #1e3a8a);
            border: none;
            padding: 14px 25px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 1rem;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44, 90, 160, 0.3);
        }
        .btn-success {
            background: linear-gradient(135deg, #16a34a, #15803d);
            border: none;
            padding: 14px 25px;
            font-weight: 600;
            border-radius: 8px;
        }
        .resumen-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
        }
        .resumen-label {
            font-weight: 600;
            color: #2c5aa0;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 10px 0;
                align-items: flex-start;
            }
            .card {
                border-radius: 10px;
            }
            .card-header {
                padding: 15px 10px;
            }
            .card-body {
                padding: 20px !important;
            }
            .logo {
                max-width: 120px;
            }
            h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="card">
                    <div class="card-header text-center text-white">
                        <div class="logo-container">
                            <img src="https://formarinnovarcolegio.com/wp-content/uploads/2021/08/Colegio-Campestre-pequeno.svg" 
                                 alt="Logo Colegio Formar Innovar" class="logo">
                            <h2 class="mb-0">Sistema de Novedades</h2>
                            <p class="mb-0">Reporte de ausencias y novedades estudiantiles</p>
                        </div>
                    </div>
                    
                    <div class="card-body p-4 p-md-5">
                        <?php if ($success): ?>
                            <div class="alert alert-success text-center">
                                <i class="fas fa-check-circle fa-2x mb-3"></i>
                                <h4>¡Novedad reportada exitosamente!</h4>
                                <p class="mb-1">Tu código de novedad es:</p>
                                <h5 class="text-primary"><?= $novedad_creada ?></h5>
                                <p class="mb-0 mt-2">La novedad ha sido registrada en nuestro sistema.</p>
                            </div>
                            
                            <div class="text-center mt-4">
                                <a href="novedades_publico.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Reportar otra novedad
                                </a>
                            </div>
                        
                        <?php elseif ($confirmar && !empty($resumen_novedad)): ?>
                            <!-- Pantalla de confirmación -->
                            <div class="text-center mb-4">
                                <i class="fas fa-clipboard-check fa-3x text-primary mb-3"></i>
                                <h3>Confirmar Novedad</h3>
                                <p class="text-muted">Por favor verifica que la información sea correcta</p>
                            </div>
                            
                            <div class="resumen-novedad mb-4">
                                <div class="resumen-item">
                                    <span class="resumen-label">Sede:</span>
                                    <?= htmlspecialchars($resumen_novedad['sede']) ?>
                                </div>
                                <div class="resumen-item">
                                    <span class="resumen-label">Acudiente:</span>
                                    <?= htmlspecialchars($resumen_novedad['nombre_acudiente']) ?>
                                </div>
                                <div class="resumen-item">
                                    <span class="resumen-label">Estudiante:</span>
                                    <?= htmlspecialchars($resumen_novedad['estudiante']) ?> - <?= htmlspecialchars($resumen_novedad['grado']) ?>
                                </div>
                                <div class="resumen-item">
                                    <span class="resumen-label">Fecha de novedad:</span>
                                    <?= date('d/m/Y', strtotime($resumen_novedad['fecha'])) ?>
                                </div>
                                <div class="resumen-item">
                                    <span class="resumen-label">Tipo de novedad:</span>
                                    <?= htmlspecialchars($resumen_novedad['tipo']) ?>
                                </div>
                                <?php if (!empty($resumen_novedad['mensaje'])): ?>
                                <div class="resumen-item">
                                    <span class="resumen-label">Mensaje:</span>
                                    <?= nl2br(htmlspecialchars($resumen_novedad['mensaje'])) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <form method="POST">
                                <input type="hidden" name="confirmar_novedad" value="1">
                                <div class="row">
                                    <div class="col-6">
                                        <a href="novedades_publico.php" class="btn btn-secondary w-100">
                                            <i class="fas fa-edit me-2"></i>Corregir
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <button type="submit" class="btn btn-success w-100">
                                            <i class="fas fa-check me-2"></i>Confirmar y enviar
                                        </button>
                                    </div>
                                </div>
                            </form>
                        
                        <?php else: ?>
                            <!-- Formulario principal -->
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-triangle me-2"></i>
                                    <?= $error ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" id="novedadForm" enctype="multipart/form-data" onsubmit="return validarFormulario()">
                                <input type="hidden" name="enviar_novedad" value="1">
                                <input type="hidden" name="nombre_tipo_novedad" id="nombreTipoNovedad">
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Sede *</label>
                                            <select class="form-select" name="sede" id="sedeSelect" required onchange="cargarGrados()">
                                                <option value="">Seleccionar sede...</option>
                                                <option value="Fusagasugá">Fusagasugá</option>
                                                <option value="Girardot">Girardot</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Nombre del Acudiente *</label>
                                            <input type="text" class="form-control" name="nombre_acudiente" required 
                                                   placeholder="Ingrese su nombre completo">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Teléfono/WhatsApp *</label>
                                            <input type="tel" class="form-control" name="telefono_acudiente" required 
                                                   placeholder="+57 300 123 4567">
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Grado del Estudiante *</label>
                                            <select class="form-select" name="grado_estudiante" id="gradoSelect" required onchange="cargarEstudiantes()" disabled>
                                                <option value="">Primero seleccione una sede...</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Estudiante *</label>
                                            <select class="form-select" name="estudiante_id" id="estudianteSelect" required disabled>
                                                <option value="">Primero seleccione un grado...</option>
                                            </select>
                                            <input type="hidden" name="nombre_estudiante" id="nombreEstudiante">
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Fecha de la Novedad *</label>
                                            <input type="date" class="form-control" name="fecha_novedad" required 
                                                   min="<?= date('Y-m-d') ?>" 
                                                   value="<?= date('Y-m-d') ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Tipo de Novedad *</label>
                                            <select class="form-select" name="tipo_novedad" id="tipoNovedadSelect" required onchange="toggleArchivo()">
                                                <option value="">Seleccionar tipo...</option>
                                                <?php foreach ($tipos_novedad as $tipo): ?>
                                                    <option value="<?= $tipo['id'] ?>" data-requiere-archivo="<?= $tipo['requiere_archivo'] ?>" data-nombre="<?= $tipo['nombre'] ?>">
                                                        <?= $tipo['nombre'] ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3" id="archivoContainer" style="display: none;">
                                            <label class="form-label">Documento de Incapacidad *</label>
                                            <input type="file" class="form-control" name="archivo_adjunto" 
                                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                                   id="archivoAdjunto">
                                            <small class="form-text text-muted">
                                                Formatos permitidos: PDF, JPG, PNG, DOC (Máx. 5MB)
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">Mensaje o Razón *</label>
                                    <textarea class="form-control" name="mensaje" rows="4" required 
                                              placeholder="Describa la razón de la novedad..."></textarea>
                                </div>
                                
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane me-2"></i>Continuar y Verificar
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Grados disponibles
        const gradosDisponibles = [
            'Prejardín', 'Jardín', 'Transición',
            'Primero', 'Segundo', 'Tercero', 'Cuarto', 'Quinto',
            'Sexto', 'Séptimo', 'Octavo', 'Noveno',
            'Décimo', 'Undécimo'
        ];

        function cargarGrados() {
            const sede = document.getElementById('sedeSelect').value;
            const gradoSelect = document.getElementById('gradoSelect');
            
            gradoSelect.innerHTML = '<option value="">Seleccionar grado...</option>';
            
            if (sede) {
                gradoSelect.disabled = false;
                gradosDisponibles.forEach(grado => {
                    const option = document.createElement('option');
                    option.value = grado;
                    option.textContent = grado;
                    gradoSelect.appendChild(option);
                });
            } else {
                gradoSelect.disabled = true;
                gradoSelect.innerHTML = '<option value="">Primero seleccione una sede...</option>';
                document.getElementById('estudianteSelect').disabled = true;
                document.getElementById('estudianteSelect').innerHTML = '<option value="">Primero seleccione un grado...</option>';
            }
        }

        async function cargarEstudiantes() {
            const grado = document.getElementById('gradoSelect').value;
            const sede = document.getElementById('sedeSelect').value;
            const estudianteSelect = document.getElementById('estudianteSelect');
            
            estudianteSelect.innerHTML = '<option value="">Cargando estudiantes...</option>';
            estudianteSelect.disabled = true;
            
            if (grado && sede) {
                try {
                    const response = await fetch(`cargar_estudiantes.php?sede=${encodeURIComponent(sede)}&grado=${encodeURIComponent(grado)}`);
                    const estudiantes = await response.json();
                    
                    estudianteSelect.innerHTML = '<option value="">Seleccionar estudiante...</option>';
                    
                    estudiantes.forEach(estudiante => {
                        const option = document.createElement('option');
                        option.value = estudiante.id;
                        option.textContent = estudiante.nombre_completo;
                        option.setAttribute('data-nombre', estudiante.nombre_completo);
                        estudianteSelect.appendChild(option);
                    });
                    
                    estudianteSelect.disabled = false;
                } catch (error) {
                    console.error('Error cargando estudiantes:', error);
                    estudianteSelect.innerHTML = '<option value="">Error al cargar estudiantes</option>';
                }
            } else {
                estudianteSelect.disabled = true;
                estudianteSelect.innerHTML = '<option value="">Primero seleccione un grado...</option>';
            }
        }

        function toggleArchivo() {
            const tipoSelect = document.getElementById('tipoNovedadSelect');
            const archivoContainer = document.getElementById('archivoContainer');
            const archivoInput = document.getElementById('archivoAdjunto');
            const selectedOption = tipoSelect.options[tipoSelect.selectedIndex];
            
            if (selectedOption && selectedOption.getAttribute('data-requiere-archivo') === '1') {
                archivoContainer.style.display = 'block';
                archivoInput.required = true;
                document.getElementById('nombreTipoNovedad').value = selectedOption.getAttribute('data-nombre');
            } else {
                archivoContainer.style.display = 'none';
                archivoInput.required = false;
                if (selectedOption) {
                    document.getElementById('nombreTipoNovedad').value = selectedOption.getAttribute('data-nombre');
                }
            }
        }

        function validarFormulario() {
            const estudianteSelect = document.getElementById('estudianteSelect');
            const selectedOption = estudianteSelect.options[estudianteSelect.selectedIndex];
            
            if (selectedOption) {
                document.getElementById('nombreEstudiante').value = selectedOption.getAttribute('data-nombre');
            }
            
            return true;
        }

        // Actualizar nombre del estudiante cuando cambia la selección
        document.getElementById('estudianteSelect').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption) {
                document.getElementById('nombreEstudiante').value = selectedOption.getAttribute('data-nombre');
            }
        });
    </script>
</body>
</html>