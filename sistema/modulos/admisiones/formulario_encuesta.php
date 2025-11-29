<?php
session_start();
require_once '../../config/paths.php';
require_once CORE_DIR . 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Generar código único para la encuesta
        $codigo_encuesta = 'ENC-' . strtoupper(uniqid());
        
        $stmt = $pdo->prepare("
            INSERT INTO encuestas_padres 
            (codigo_encuesta, nombre_padre, nivel_matriculado, es_nuevo, razon_matricula, razon_otro,
             aspecto_importante, comparo_otros, calificacion_proceso, personal_amable,
             tuvo_dificultad, dificultad_tipo, dificultad_otro, satisfaccion_informacion,
             recomendaria, expectativa, comentarios_adicionales)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $codigo_encuesta,
            $_POST['nombre_padre'],
            $_POST['nivel_matriculado'],
            $_POST['es_nuevo'],
            $_POST['razon_matricula'],
            $_POST['razon_otro'] ?? null,
            $_POST['aspecto_importante'],
            $_POST['comparo_otros'],
            $_POST['calificacion_proceso'],
            $_POST['personal_amable'],
            $_POST['tuvo_dificultad'],
            $_POST['dificultad_tipo'] ?? null,
            $_POST['dificultad_otro'] ?? null,
            $_POST['satisfaccion_informacion'],
            $_POST['recomendaria'],
            $_POST['expectativa'],
            $_POST['comentarios_adicionales'] ?? null
        ]);
        
        $pdo->commit();
        
        $_SESSION['encuesta_creada'] = $codigo_encuesta;
        header('Location: formulario_encuesta.php?success=1');
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Error al guardar la encuesta: ' . $e->getMessage();
    }
}

$success = isset($_GET['success']);
$encuesta_creada = $_SESSION['encuesta_creada'] ?? '';
unset($_SESSION['encuesta_creada']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encuesta de Satisfacción - Formar Innovar Colegio Campestre</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #9eb0ffff 0%, #d1a4ffff 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        .card-header {
            background: linear-gradient(135deg, #2c64b8ff, #93a4d1ff);
            border-radius: 12px 12px 0 0 !important;
            padding: 25px;
        }
        .logo-container {
            text-align: center;
        }
        .logo {
            max-width: 150px;
            height: auto;
            margin-bottom: 15px;
        }
        .form-label {
            font-weight: 600;
            color: #2c5aa0;
            margin-bottom: 8px;
        }
        .form-check-label {
            font-weight: normal;
        }
        .section-title {
            color: #2c5aa0;
            border-bottom: 2px solid #2c5aa0;
            padding-bottom: 8px;
            margin: 30px 0 20px 0;
            font-weight: 600;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2c5aa0, #1e3a8a);
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 8px;
        }
        .required::after {
            content: " *";
            color: #dc3545;
        }
        .form-check-input:checked {
            background-color: #2c5aa0;
            border-color: #2c5aa0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="card">
                    <div class="card-header text-white">
                        <div class="logo-container">
                            <img src="https://formarinnovarcolegio.com/wp-content/uploads/2021/08/Colegio-Campestre-pequeno.svg" 
                                 alt="Logo Colegio Formar Innovar" class="logo">
                            <h2 class="mb-1">Encuesta de Satisfacción para Padres</h2>
                            <p class="mb-0">Formar Innovar Colegio Campestre</p>
                        </div>
                    </div>
                    
                    <div class="card-body p-4 p-md-5">
                        <?php if ($success && $encuesta_creada): ?>
                            <div class="alert alert-success text-center">
                                <i class="fas fa-check-circle fa-2x mb-3"></i>
                                <h4>¡Encuesta enviada exitosamente!</h4>
                                <p class="mb-1">Código de encuesta:</p>
                                <h5 class="text-primary"><?= $encuesta_creada ?></h5>
                                <p class="mb-0 mt-2">Gracias por compartir su opinión.</p>
                            </div>
                            <div class="text-center mt-4">
                                <a href="formulario_encuesta.php" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Llenar otra encuesta
                                </a>
                            </div>
                        <?php else: ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?= $error ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="encuestaForm">
                            <!-- Sección 1: Información Básica -->
                            <h4 class="section-title">Información Básica</h4>
                            
                            <div class="row mb-4">
                                <div class="col-12">
                                    <label class="form-label required">1. Nombre completo del acudiente:</label>
                                    <input type="text" class="form-control" name="nombre_padre" required 
                                           placeholder="Ingrese su nombre">
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-12 col-md-6">
                                    <label class="form-label required">2. Nivel al que se matriculó el estudiante:</label>
                                    <select class="form-select" name="nivel_matriculado" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Preescolar">Preescolar</option>
                                        <option value="Primaria">Primaria</option>
                                        <option value="Bachiller">Bachiller</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label required">3. ¿Es nuevo en el colegio?</label>
                                    <select class="form-select" name="es_nuevo" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Sí">Sí</option>
                                        <option value="No">No</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Sección 2: Razones de Matrícula -->
                            <h4 class="section-title">Razones de Matrícula</h4>
                            
                            <div class="mb-4">
                                <label class="form-label required">4. ¿Por qué decidió matricular a su hijo en este colegio?</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="razon_matricula" value="Calidad académica" id="razon1" required>
                                    <label class="form-check-label" for="razon1">Calidad académica</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="razon_matricula" value="Recomendación de conocidos" id="razon2">
                                    <label class="form-check-label" for="razon2">Recomendación de conocidos</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="razon_matricula" value="Valores y formación integral" id="razon3">
                                    <label class="form-check-label" for="razon3">Valores y formación integral</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="razon_matricula" value="Instalaciones y recursos" id="razon4">
                                    <label class="form-check-label" for="razon4">Instalaciones y recursos</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="razon_matricula" value="Cercanía al hogar" id="razon5">
                                    <label class="form-check-label" for="razon5">Cercanía al hogar</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="razon_matricula" value="Actividades extracurriculares" id="razon6">
                                    <label class="form-check-label" for="razon6">Actividades extracurriculares</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="razon_matricula" value="Otro" id="razon7">
                                    <label class="form-check-label" for="razon7">Otro</label>
                                </div>
                                <div id="razonOtro" style="display: none;" class="mt-2">
                                    <input type="text" class="form-control" name="razon_otro" placeholder="Especifique...">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label required">5. ¿Qué aspecto consideró más importante al decidir?</label>
                                <select class="form-select" name="aspecto_importante" required>
                                    <option value="">Seleccionar...</option>
                                    <option value="Calidad educativa">Calidad educativa</option>
                                    <option value="Ambiente escolar">Ambiente escolar</option>
                                    <option value="Disciplina y normas">Disciplina y normas</option>
                                    <option value="Costo">Costo</option>
                                    <option value="Reputación del colegio">Reputación del colegio</option>
                                    <option value="Formación en valores">Formación en valores</option>
                                    <option value="Horarios">Horarios</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="form-label required">6. ¿Comparó con otros colegios antes de decidir?</label>
                                <select class="form-select" name="comparo_otros" required>
                                    <option value="">Seleccionar...</option>
                                    <option value="Sí">Sí</option>
                                    <option value="No">No</option>
                                </select>
                            </div>

                            <!-- Sección 3: Proceso de Matrícula -->
                            <h4 class="section-title">Proceso de Matrícula</h4>
                            
                            <div class="row mb-4">
                                <div class="col-12 col-md-6">
                                    <label class="form-label required">7. ¿Cómo califica el proceso de matrícula?</label>
                                    <select class="form-select" name="calificacion_proceso" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Muy insatisfecho">Muy insatisfecho</option>
                                        <option value="Insatisfecho">Insatisfecho</option>
                                        <option value="Neutral">Neutral</option>
                                        <option value="Satisfecho">Satisfecho</option>
                                        <option value="Muy satisfecho">Muy satisfecho</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label required">8. ¿El personal administrativo fue amable y resolutivo?</label>
                                    <select class="form-select" name="personal_amable" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Muy en desacuerdo">Muy en desacuerdo</option>
                                        <option value="En desacuerdo">En desacuerdo</option>
                                        <option value="Neutral">Neutral</option>
                                        <option value="De acuerdo">De acuerdo</option>
                                        <option value="Muy de acuerdo">Muy de acuerdo</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label required">9. ¿Tuvo alguna dificultad en el proceso de matrícula?</label>
                                <select class="form-select" name="tuvo_dificultad" id="dificultadSelect" required>
                                    <option value="">Seleccionar...</option>
                                    <option value="Sí">Sí</option>
                                    <option value="No">No</option>
                                </select>
                            </div>

                            <div id="dificultadDetalle" style="display: none;">
                                <div class="mb-4">
                                    <label class="form-label">10. Si respondió "Sí", ¿cuál fue la principal dificultad?</label>
                                    <select class="form-select" name="dificultad_tipo" id="dificultadTipo">
                                        <option value="">Seleccionar...</option>
                                        <option value="Entrega o revisión de documentos">Entrega o revisión de documentos</option>
                                        <option value="Atención o tiempos de espera">Atención o tiempos de espera</option>
                                        <option value="Falta de información clara">Falta de información clara</option>
                                        <option value="Otro">Otro</option>
                                    </select>
                                </div>
                                <div id="dificultadOtro" style="display: none;" class="mb-4">
                                    <input type="text" class="form-control" name="dificultad_otro" placeholder="Especifique la dificultad...">
                                </div>
                            </div>

                            <!-- Sección 4: Satisfacción General -->
                            <h4 class="section-title">Satisfacción General</h4>
                            
                            <div class="row mb-4">
                                <div class="col-12 col-md-6">
                                    <label class="form-label required">11. ¿Qué tan satisfecho está con la información recibida sobre el colegio?</label>
                                    <select class="form-select" name="satisfaccion_informacion" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Muy insatisfecho">Muy insatisfecho</option>
                                        <option value="Insatisfecho">Insatisfecho</option>
                                        <option value="Neutral">Neutral</option>
                                        <option value="Satisfecho">Satisfecho</option>
                                        <option value="Muy satisfecho">Muy satisfecho</option>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label required">12. ¿Recomendaría el colegio a otros padres?</label>
                                    <select class="form-select" name="recomendaria" required>
                                        <option value="">Seleccionar...</option>
                                        <option value="Definitivamente no">Definitivamente no</option>
                                        <option value="Probablemente no">Probablemente no</option>
                                        <option value="No estoy seguro">No estoy seguro</option>
                                        <option value="Probablemente sí">Probablemente sí</option>
                                        <option value="Definitivamente sí">Definitivamente sí</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Sección 5: Expectativas -->
                            <h4 class="section-title">Expectativas</h4>
                            
                            <div class="mb-4">
                                <label class="form-label required">13. ¿Qué expectativa tiene para el año escolar?</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="expectativa" value="Buena formación académica" id="exp1" required>
                                    <label class="form-check-label" for="exp1">Buena formación académica</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="expectativa" value="Atención personalizada" id="exp2">
                                    <label class="form-check-label" for="exp2">Atención personalizada</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="expectativa" value="Formación en valores" id="exp3">
                                    <label class="form-check-label" for="exp3">Formación en valores</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="expectativa" value="Más actividades extracurriculares" id="exp4">
                                    <label class="form-check-label" for="exp4">Más actividades extracurriculares</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="expectativa" value="Mejor comunicación con los padres" id="exp5">
                                    <label class="form-check-label" for="exp5">Mejor comunicación con los padres</label>
                                </div>
                            </div>

                            <!-- Sección 6: Comentarios Adicionales -->
                            <h4 class="section-title">Comentarios Adicionales</h4>
                            
                            <div class="mb-4">
                                <label class="form-label">14. Comentarios adicionales (opcional):</label>
                                <textarea class="form-control" name="comentarios_adicionales" rows="4" 
                                          placeholder="Si tiene algún comentario adicional, por favor compártalo aquí..."></textarea>
                            </div>

                            <div class="text-center">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i>Enviar Encuesta
                                </button>
                            </div>
                        </form>
                        
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Mostrar/ocultar campo "Otro" para razón de matrícula
        document.querySelectorAll('input[name="razon_matricula"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const razonOtro = document.getElementById('razonOtro');
                if (this.value === 'Otro') {
                    razonOtro.style.display = 'block';
                } else {
                    razonOtro.style.display = 'none';
                    document.querySelector('input[name="razon_otro"]').value = '';
                }
            });
        });

        // Mostrar/ocultar detalles de dificultad
        document.getElementById('dificultadSelect').addEventListener('change', function() {
            const dificultadDetalle = document.getElementById('dificultadDetalle');
            if (this.value === 'Sí') {
                dificultadDetalle.style.display = 'block';
            } else {
                dificultadDetalle.style.display = 'none';
                // Limpiar campos de dificultad
                document.getElementById('dificultadTipo').value = '';
                document.getElementById('dificultadOtro').style.display = 'none';
                document.querySelector('input[name="dificultad_otro"]').value = '';
            }
        });

        // Mostrar/ocultar campo "Otro" para dificultad
        document.getElementById('dificultadTipo').addEventListener('change', function() {
            const dificultadOtro = document.getElementById('dificultadOtro');
            if (this.value === 'Otro') {
                dificultadOtro.style.display = 'block';
            } else {
                dificultadOtro.style.display = 'none';
                document.querySelector('input[name="dificultad_otro"]').value = '';
            }
        });

        // Validación del formulario
        document.getElementById('encuestaForm').addEventListener('submit', function(e) {
            let valid = true;
            
            // Validar que se haya seleccionado una razón de matrícula
            const razonSeleccionada = document.querySelector('input[name="razon_matricula"]:checked');
            if (!razonSeleccionada) {
                valid = false;
                alert('Por favor, seleccione una razón de matrícula.');
            }
            
            // Validar que se haya seleccionado una expectativa
            const expectativaSeleccionada = document.querySelector('input[name="expectativa"]:checked');
            if (!expectativaSeleccionada) {
                valid = false;
                alert('Por favor, seleccione una expectativa.');
            }
            
            if (!valid) {
                e.preventDefault();
            }
        });

        // Prevenir envío múltiple
        let formSubmitted = false;
        document.getElementById('encuestaForm').addEventListener('submit', function(e) {
            if (formSubmitted) {
                e.preventDefault();
                return false;
            }
            formSubmitted = true;
        });
    </script>
</body>
</html>