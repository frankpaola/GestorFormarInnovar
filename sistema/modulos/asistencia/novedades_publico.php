<?php
// novedades_publico.php
session_start();
require_once '../../config/paths.php';
require_once CORE_DIR . 'db.php';

// Procesar envío de novedad
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_novedad'])) {
    try {
        $pdo->beginTransaction();
        
        // Validar checkboxes
        if (!isset($_POST['acepto_condiciones']) || !isset($_POST['acepto_habeas_data'])) {
            throw new Exception("Debe aceptar las condiciones y el tratamiento de datos.");
        }
        
        $tipo_novedad_id = $_POST['tipo_novedad'];
        $requiere_archivo = false;
        
        // Verificar si requiere archivo
        $sql_tipo = "SELECT requiere_archivo, nombre FROM as_tipos_novedad WHERE id = ?";
        $stmt_tipo = $pdo->prepare($sql_tipo);
        $stmt_tipo->execute([$tipo_novedad_id]);
        $tipo_novedad = $stmt_tipo->fetch(PDO::FETCH_ASSOC);
        
        if ($tipo_novedad && $tipo_novedad['requiere_archivo']) {
            $requiere_archivo = true;
            if (!isset($_FILES['anexo_novedad']) || $_FILES['anexo_novedad']['error'] != UPLOAD_ERR_OK) {
                throw new Exception("Para incapacidades es obligatorio adjuntar el documento médico.");
            }
        }
        
        // Generar código único
        $codigo_novedad = 'NOV-' . strtoupper(uniqid());
        
        // Procesar archivo si existe
        $nombre_archivo = null;
        if (isset($_FILES['anexo_novedad']) && $_FILES['anexo_novedad']['error'] == UPLOAD_ERR_OK) {
            $extension = pathinfo($_FILES['anexo_novedad']['name'], PATHINFO_EXTENSION);
            $nombre_archivo = $codigo_novedad . '.' . $extension;
            
            // Crear directorio de uploads si no existe
            $upload_dir = __DIR__ . '/../../uploads/novedades/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $ruta_archivo = $upload_dir . $nombre_archivo;
            
            // Mover archivo
            if (!move_uploaded_file($_FILES['anexo_novedad']['tmp_name'], $ruta_archivo)) {
                throw new Exception("Error al subir el archivo adjunto.");
            }
        }
        
        // Preparar datos adicionales según tipo de novedad
        $hora_ingreso = null;
        $hora_salida = null;
        $persona_recoge = null;
        $id_persona_recoge = null;
        
        if ($tipo_novedad['nombre'] == 'Llegada tarde' && isset($_POST['hora_ingreso'])) {
            $hora_ingreso = $_POST['hora_ingreso'];
        }
        
        if ($tipo_novedad['nombre'] == 'Retiro durante la jornada') {
            if (isset($_POST['hora_salida'])) $hora_salida = $_POST['hora_salida'];
            if (isset($_POST['persona_recoge'])) $persona_recoge = $_POST['persona_recoge'];
            if (isset($_POST['id_persona_recoge'])) $id_persona_recoge = $_POST['id_persona_recoge'];
        }
        
        // Insertar novedad
        $stmt = $pdo->prepare("
            INSERT INTO as_novedades 
            (codigo_novedad, sede, nombre_acudiente, telefono_acudiente, id_acudiente,
             estudiante_id, grado_estudiante, fecha_novedad, tipo_novedad_id, mensaje, 
             anexo_novedad, hora_ingreso, hora_salida, persona_recoge, id_persona_recoge,
             acepto_condiciones, acepto_habeas_data, ip_solicitud)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $codigo_novedad,
            $_POST['sede'],
            $_POST['nombre_acudiente'],
            $_POST['telefono_acudiente'],
            $_POST['id_acudiente'],
            $_POST['estudiante_id'],
            $_POST['grado_estudiante'],
            $_POST['fecha_novedad'],
            $tipo_novedad_id,
            $_POST['mensaje'],
            $nombre_archivo,
            $hora_ingreso,
            $hora_salida,
            $persona_recoge,
            $id_persona_recoge,
            1, // acepto_condiciones
            1, // acepto_habeas_data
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
            'tipo' => $tipo_novedad['nombre'],
            'mensaje' => $_POST['mensaje'],
            'hora_ingreso' => $hora_ingreso,
            'hora_salida' => $hora_salida,
            'persona_recoge' => $persona_recoge,
            'id_persona_recoge' => $id_persona_recoge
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
        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(44, 90, 160, 0.3);
        }
        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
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
        .campos-dinamicos {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #2c5aa0;
        }
        .nota-retiro {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        .form-check {
            margin-bottom: 10px;
        }
        .form-check-label {
            font-size: 0.9rem;
        }
        .required-star {
            color: #dc3545;
        }
        .form-text {
            font-size: 0.85rem;
        }
        .archivo-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 4px;
        }
        .obligatorio {
            color: #dc3545;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .opcional {
            color: #6c757d;
            font-size: 0.85rem;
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
                                    <span class="resumen-label">Fecha para aplicar la novedad:</span>
                                    <?= date('d/m/Y', strtotime($resumen_novedad['fecha'])) ?>
                                </div>
                                <div class="resumen-item">
                                    <span class="resumen-label">Tipo de novedad:</span>
                                    <?= htmlspecialchars($resumen_novedad['tipo']) ?>
                                </div>
                                <?php if ($resumen_novedad['hora_ingreso']): ?>
                                <div class="resumen-item">
                                    <span class="resumen-label">Hora de ingreso:</span>
                                    <?= $resumen_novedad['hora_ingreso'] ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($resumen_novedad['hora_salida']): ?>
                                <div class="resumen-item">
                                    <span class="resumen-label">Hora de salida:</span>
                                    <?= $resumen_novedad['hora_salida'] ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($resumen_novedad['persona_recoge']): ?>
                                <div class="resumen-item">
                                    <span class="resumen-label">Persona que recoge:</span>
                                    <?= htmlspecialchars($resumen_novedad['persona_recoge']) ?>
                                </div>
                                <?php endif; ?>
                                <?php if ($resumen_novedad['id_persona_recoge']): ?>
                                <div class="resumen-item">
                                    <span class="resumen-label">ID persona que recoge:</span>
                                    <?= htmlspecialchars($resumen_novedad['id_persona_recoge']) ?>
                                </div>
                                <?php endif; ?>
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
                                            <i class="fas fa-edit me-2"></i>Volver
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
                                <input type="hidden" name="estudiante_id" id="estudianteId">
                                <input type="hidden" name="nombre_estudiante" id="nombreEstudiante">
                                <input type="hidden" name="grado_estudiante" id="gradoEstudiante">
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Sede <span class="required-star">*</span></label>
                                            <select class="form-select" name="sede" id="sedeSelect" required onchange="resetearBusquedaEstudiante()">
                                                <option value="">Seleccionar sede...</option>
                                                <option value="Fusagasugá">Fusagasugá</option>
                                                <option value="Girardot">Girardot</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Nombre del Acudiente <span class="required-star">*</span></label>
                                            <input type="text" class="form-control" name="nombre_acudiente" required 
                                                   placeholder="Ingrese su nombre completo">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Teléfono/WhatsApp <span class="required-star">*</span></label>
                                            <input type="tel" class="form-control" name="telefono_acudiente" required 
                                                   placeholder="+57 300 123 4567">
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Documento de Identidad del Acudiente <span class="required-star">*</span></label>
                                            <input type="text" class="form-control" name="id_acudiente" required 
                                                   placeholder="Ingrese su número de identificación">
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Nuevo campo para buscar estudiante por ID -->
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">ID del Estudiante <span class="required-star">*</span></label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="idEstudiante" 
                                                       placeholder="Ingrese el ID del estudiante" required>
                                                <button type="button" class="btn btn-primary" onclick="buscarEstudiante()" id="btnBuscar">
                                                    <i class="fas fa-search"></i> Buscar
                                                </button>
                                            </div>
                                            <small class="form-text text-muted">
                                                Ingrese el ID único del estudiante (username)
                                            </small>
                                            <div id="mensajeBusqueda" class="mt-2"></div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Estudiante</label>
                                            <input type="text" class="form-control" id="nombreEstudianteDisplay" 
                                                   placeholder="Se llenará automáticamente" readonly>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Grado</label>
                                            <input type="text" class="form-control" id="gradoEstudianteDisplay" 
                                                   placeholder="Se llenará automáticamente" readonly>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Fecha para aplicar la novedad:<span class="required-star">*</span></label>
                                            <input type="date" class="form-control" name="fecha_novedad" required 
                                                   min="<?= date('Y-m-d') ?>" 
                                                   value="<?= date('Y-m-d') ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Tipo de Novedad <span class="required-star">*</span></label>
                                            <select class="form-select" name="tipo_novedad" id="tipoNovedadSelect" required onchange="toggleCamposDinamicos()">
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
                                        <div class="mb-3" id="archivoContainer">
                                            <label class="form-label">Anexo de la Novedad</label>
                                            <input type="file" class="form-control" name="anexo_novedad" 
                                                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                                   id="archivoAdjunto">
                                            <div class="archivo-info">
                                                <small class="form-text text-muted">
                                                    Formatos permitidos: PDF, JPG, PNG, DOC (Máx. 5MB)
                                                </small>
                                                <span id="requeridoTexto" class="opcional">(No es obligatorio)</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Campos dinámicos según tipo de novedad -->
                                <div id="camposDinamicos" style="display: none;"></div>
                                
                                <!-- Nota para retiro durante la jornada -->
                                <div id="notaRetiro" class="nota-retiro" style="display: none;">
                                    <h6><i class="fas fa-info-circle me-2"></i>Importante para retiro durante la jornada:</h6>
                                    <p class="mb-1">Respetado acudiente, en caso de retirar al estudiante durante la jornada escolar, tenga en cuenta las siguientes indicaciones:</p>
                                    <ul class="mb-0">
                                        <li>Para autorizar la salida del estudiante, la persona que lo va a retirar y que está registrada en este formulario debe ingresar hasta la secretaría y presentarse con documento de identidad.</li>
                                        <li>Los estudiantes serán ubicados y llamados a secretaría una vez se corroboren la autorización diligenciada y los datos de quien recoge al estudiante. Por favor tenga paciencia y programe su viaje para esperar unos minutos.</li>
                                        <li>No se autoriza salida de estudiantes si el acudiente no ha diligenciado por completo este formulario.</li>
                                        <li>Tampoco se autoriza salida dentro de la jornada escolar sin que la persona encargada de recoger al estudiante ingrese hasta la secretaría y se reporte para el llamado.</li>
                                    </ul>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label">Mensaje o Razón <span class="required-star">*</span></label>
                                    <textarea class="form-control" name="mensaje" rows="4" required 
                                              placeholder="Describa la razón de la novedad..."></textarea>
                                </div>
                                
                                <!-- Checkboxes de aceptación -->
                                <div class="mb-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="acepto_condiciones" id="aceptoCondiciones" required onchange="validarBotonEnviar()">
                                        <label class="form-check-label" for="aceptoCondiciones">
                                            <span class="required-star">*</span> He leído y acepto las condiciones para el proceso de reporte de novedades. Entiendo que la información proporcionada será verificada por las autoridades del colegio y que cualquier información falsa puede acarrear sanciones según el manual de convivencia.
                                        </label>
                                    </div>
                                    
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="acepto_habeas_data" id="aceptoHabeasData" required onchange="validarBotonEnviar()">
                                        <label class="form-check-label" for="aceptoHabeasData">
                                            <span class="required-star">*</span> Autorizo el tratamiento de mis datos personales y los del estudiante conforme a la Ley 1581 de 2012 (Protección de Datos Personales) y la Política de Privacidad del Colegio. Autorizo el uso de esta información exclusivamente para fines académicos y de seguimiento estudiantil.
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary btn-lg" id="btnEnviar" disabled>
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
        let estudianteEncontrado = false;
        
        async function buscarEstudiante() {
            const idEstudiante = document.getElementById('idEstudiante').value.trim();
            const mensajeBusqueda = document.getElementById('mensajeBusqueda');
            const sede = document.getElementById('sedeSelect').value;
            const btnBuscar = document.getElementById('btnBuscar');
            
            // Limpiar mensaje anterior
            mensajeBusqueda.innerHTML = '';
            
            // Validaciones básicas
            if (!idEstudiante) {
                mostrarMensaje('Por favor ingrese el ID del estudiante', 'danger');
                return;
            }
            
            if (!sede) {
                mostrarMensaje('Por favor seleccione una sede primero', 'danger');
                return;
            }
            
            // Deshabilitar botón mientras se busca
            btnBuscar.disabled = true;
            btnBuscar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Buscando...';
            
            try {
                const response = await fetch(`cargar_estudiantes.php?id=${encodeURIComponent(idEstudiante)}&sede=${encodeURIComponent(sede)}`);
                
                // Verificar si la respuesta es OK
                if (!response.ok) {
                    throw new Error(`Error HTTP: ${response.status}`);
                }
                
                const resultado = await response.json();
                
                if (resultado.success) {
                    const estudiante = resultado.data;
                    
                    // Llenar los campos
                    document.getElementById('estudianteId').value = estudiante.username || estudiante.id;
                    document.getElementById('nombreEstudiante').value = estudiante.nombre_completo;
                    document.getElementById('nombreEstudianteDisplay').value = estudiante.nombre_completo;
                    document.getElementById('gradoEstudiante').value = estudiante.grado || 'No asignado';
                    document.getElementById('gradoEstudianteDisplay').value = estudiante.grado || 'No asignado';
                    
                    estudianteEncontrado = true;
                    mostrarMensaje('Estudiante encontrado exitosamente', 'success');
                    
                    // Validar el botón de enviar
                    validarBotonEnviar();
                } else {
                    // Mostrar el mensaje de error específico del servidor
                    const errorMsg = resultado.error || 'Estudiante no encontrado. Verifique el ID e intente nuevamente.';
                    mostrarMensaje(errorMsg, 'danger');
                    limpiarCamposEstudiante();
                    estudianteEncontrado = false;
                    validarBotonEnviar();
                }
            } catch (error) {
                console.error('Error en la búsqueda:', error);
                mostrarMensaje('Error en la conexión. Por favor intente nuevamente.', 'danger');
                limpiarCamposEstudiante();
                estudianteEncontrado = false;
                validarBotonEnviar();
            } finally {
                // Rehabilitar botón
                btnBuscar.disabled = false;
                btnBuscar.innerHTML = '<i class="fas fa-search"></i> Buscar';
            }
        }
        
        function resetearBusquedaEstudiante() {
            limpiarCamposEstudiante();
            estudianteEncontrado = false;
            validarBotonEnviar();
            
            // Limpiar también el campo de ID
            document.getElementById('idEstudiante').value = '';
        }
        
        function mostrarMensaje(texto, tipo) {
            const mensajeBusqueda = document.getElementById('mensajeBusqueda');
            
            mensajeBusqueda.innerHTML = `
                <div class="alert alert-${tipo} alert-dismissible fade show py-2" role="alert">
                    ${texto}
                    <button type="button" class="btn-close btn-close-sm" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `;
            
            // Auto-eliminar mensaje después de 10 segundos si es éxito
            if (tipo === 'success') {
                setTimeout(() => {
                    const alerta = mensajeBusqueda.querySelector('.alert');
                    if (alerta) {
                        const bsAlert = new bootstrap.Alert(alerta);
                        bsAlert.close();
                    }
                }, 10000);
            }
        }
        
        function limpiarCamposEstudiante() {
            document.getElementById('estudianteId').value = '';
            document.getElementById('nombreEstudiante').value = '';
            document.getElementById('nombreEstudianteDisplay').value = '';
            document.getElementById('gradoEstudiante').value = '';
            document.getElementById('gradoEstudianteDisplay').value = '';
            
            // No limpiar el mensaje de búsqueda aquí, se mantiene visible
        }
        
        function toggleCamposDinamicos() {
            const tipoSelect = document.getElementById('tipoNovedadSelect');
            const camposDinamicos = document.getElementById('camposDinamicos');
            const notaRetiro = document.getElementById('notaRetiro');
            const requeridoTexto = document.getElementById('requeridoTexto');
            const archivoInput = document.getElementById('archivoAdjunto');
            const selectedOption = tipoSelect.options[tipoSelect.selectedIndex];
            
            if (selectedOption) {
                const nombreTipo = selectedOption.getAttribute('data-nombre');
                const requiereArchivo = selectedOption.getAttribute('data-requiere-archivo') === '1';
                
                // Actualizar nombre del tipo de novedad
                document.getElementById('nombreTipoNovedad').value = nombreTipo;
                
                // Mostrar/ocultar nota de retiro
                if (nombreTipo === 'Retiro durante la jornada') {
                    notaRetiro.style.display = 'block';
                } else {
                    notaRetiro.style.display = 'none';
                }
                
                // Actualizar texto del archivo
                if (requiereArchivo) {
                    requeridoTexto.textContent = '(Obligatorio)';
                    requeridoTexto.className = 'obligatorio';
                    archivoInput.required = true;
                } else {
                    requeridoTexto.textContent = '(No es obligatorio)';
                    requeridoTexto.className = 'opcional';
                    archivoInput.required = false;
                }
                
                // Generar campos dinámicos
                let htmlCampos = '<div class="campos-dinamicos">';
                
                if (nombreTipo === 'Llegada tarde') {
                    htmlCampos += `
                        <div class="row">
                            <div class="col-12">
                                <label class="form-label">Hora de ingreso <span class="required-star">*</span></label>
                                <input type="time" class="form-control" name="hora_ingreso" required>
                            </div>
                        </div>
                    `;
                } else if (nombreTipo === 'Retiro durante la jornada') {
                    htmlCampos += `
                        <div class="row">
                            <div class="col-12 col-md-4">
                                <label class="form-label">Hora de salida <span class="required-star">*</span></label>
                                <input type="time" class="form-control" name="hora_salida" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">Persona que recoge al estudiante <span class="required-star">*</span></label>
                                <input type="text" class="form-control" name="persona_recoge" required placeholder="Nombre completo">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label">ID persona que recoge <span class="required-star">*</span></label>
                                <input type="text" class="form-control" name="id_persona_recoge" required placeholder="Número de identificación">
                            </div>
                        </div>
                    `;
                }
                
                htmlCampos += '</div>';
                camposDinamicos.innerHTML = htmlCampos;
                camposDinamicos.style.display = htmlCampos.includes('input') ? 'block' : 'none';
                
                // Validar botón después de cambiar campos
                validarBotonEnviar();
            }
        }
        
        function validarBotonEnviar() {
            const btnEnviar = document.getElementById('btnEnviar');
            const aceptoCondiciones = document.getElementById('aceptoCondiciones');
            const aceptoHabeasData = document.getElementById('aceptoHabeasData');
            
            // Verificar todos los requisitos
            const condicionesCumplidas = (
                estudianteEncontrado &&
                aceptoCondiciones.checked &&
                aceptoHabeasData.checked
            );
            
            btnEnviar.disabled = !condicionesCumplidas;
            
            // Mostrar tooltip si está deshabilitado
            if (!condicionesCumplidas) {
                btnEnviar.title = 'Complete todos los campos obligatorios y acepte las condiciones';
            } else {
                btnEnviar.title = '';
            }
        }
        
        function validarFormulario() {
            // Validar que el estudiante haya sido buscado
            if (!estudianteEncontrado) {
                mostrarMensaje('Por favor busque y seleccione un estudiante válido', 'danger');
                document.getElementById('idEstudiante').focus();
                return false;
            }
            
            // Validar campos obligatorios según tipo de novedad
            const tipoSelect = document.getElementById('tipoNovedadSelect');
            const selectedOption = tipoSelect.options[tipoSelect.selectedIndex];
            
            if (selectedOption) {
                const nombreTipo = selectedOption.getAttribute('data-nombre');
                const requiereArchivo = selectedOption.getAttribute('data-requiere-archivo') === '1';
                
                // Validar archivo para incapacidad
                if (requiereArchivo) {
                    const archivoInput = document.getElementById('archivoAdjunto');
                    if (!archivoInput.files || archivoInput.files.length === 0) {
                        mostrarMensaje('Para incapacidades es obligatorio adjuntar el documento médico.', 'danger');
                        archivoInput.focus();
                        return false;
                    }
                }
                
                // Validar campos dinámicos
                if (nombreTipo === 'Llegada tarde') {
                    const horaIngreso = document.getElementsByName('hora_ingreso')[0];
                    if (!horaIngreso || !horaIngreso.value) {
                        mostrarMensaje('Por favor ingrese la hora de ingreso', 'danger');
                        if (horaIngreso) horaIngreso.focus();
                        return false;
                    }
                }
                
                if (nombreTipo === 'Retiro durante la jornada') {
                    const horaSalida = document.getElementsByName('hora_salida')[0];
                    const personaRecoge = document.getElementsByName('persona_recoge')[0];
                    const idPersonaRecoge = document.getElementsByName('id_persona_recoge')[0];
                    
                    if (!horaSalida || !horaSalida.value) {
                        mostrarMensaje('Por favor ingrese la hora de salida', 'danger');
                        if (horaSalida) horaSalida.focus();
                        return false;
                    }
                    
                    if (!personaRecoge || !personaRecoge.value) {
                        mostrarMensaje('Por favor ingrese el nombre de la persona que recoge al estudiante', 'danger');
                        if (personaRecoge) personaRecoge.focus();
                        return false;
                    }
                    
                    if (!idPersonaRecoge || !idPersonaRecoge.value) {
                        mostrarMensaje('Por favor ingrese el ID de la persona que recoge al estudiante', 'danger');
                        if (idPersonaRecoge) idPersonaRecoge.focus();
                        return false;
                    }
                }
            }
            
            // Validar checkboxes
            const aceptoCondiciones = document.getElementById('aceptoCondiciones');
            const aceptoHabeasData = document.getElementById('aceptoHabeasData');
            
            if (!aceptoCondiciones.checked || !aceptoHabeasData.checked) {
                mostrarMensaje('Debe aceptar las condiciones y el tratamiento de datos.', 'danger');
                return false;
            }
            
            return true;
        }
        
        // Validar al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            validarBotonEnviar();
        });
        
        // Permitir Enter en el campo de ID para buscar
        document.getElementById('idEstudiante').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                buscarEstudiante();
            }
        });
    </script>
</body>
</html>