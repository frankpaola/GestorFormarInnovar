<!-- Sección 1: Encabezado -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Plan Individual de Ajustes Razonables - PIAR - ANEXO 2</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Fecha de elaboración</label>
                <input type="date" class="form-control" name="fecha_elaboracion" 
                       value="<?= htmlspecialchars($anexo['fecha_elaboracion'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Institución educativa</label>
                <input type="text" class="form-control" name="institucion_educativa" 
                       value="<?= htmlspecialchars($anexo['institucion_educativa'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sede</label>
                <input type="text" class="form-control" name="sede" 
                       value="<?= htmlspecialchars($anexo['sede'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Jornada</label>
                <select class="form-select" name="jornada">
                    <option value="">Seleccionar...</option>
                    <option value="Mañana" <?= ($anexo['jornada'] ?? '') == 'Mañana' ? 'selected' : '' ?>>Mañana</option>
                    <option value="Tarde" <?= ($anexo['jornada'] ?? '') == 'Tarde' ? 'selected' : '' ?>>Tarde</option>
                    <option value="Noche" <?= ($anexo['jornada'] ?? '') == 'Noche' ? 'selected' : '' ?>>Diurna</option>
                    <option value="Única" <?= ($anexo['jornada'] ?? '') == 'Única' ? 'selected' : '' ?>>Única</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Sección 2: Docentes que elaboran -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Docentes que elaboran y cargo</h5>
    </div>
    <div class="card-body">
        <div id="elaboran-container">
            <?php if (!empty($docentesElaboran)): ?>
                <?php foreach ($docentesElaboran as $docente): ?>
                    <div class="row g-3 docente-row mb-2">
                        <div class="col-md-5">
                            <input type="text" class="form-control" name="docentes[nombre][]" 
                                   value="<?= htmlspecialchars($docente['nombre']) ?>" placeholder="Nombre del docente">
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control" name="docentes[cargo][]" 
                                   value="<?= htmlspecialchars($docente['cargo']) ?>" placeholder="Cargo">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-sm remove-elaborante">
                                <i class="bi bi-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="row g-3 docente-row mb-2">
                    <div class="col-md-5">
                        <input type="text" class="form-control" name="docentes[nombre][]" placeholder="Nombre del docente">
                    </div>
                    <div class="col-md-5">
                        <input type="text" class="form-control" name="docentes[cargo][]" placeholder="Cargo">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger btn-sm remove-elaborante">
                            <i class="bi bi-trash"></i> Eliminar
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <button type="button" id="add-elaborante" class="btn btn-primary mt-3">
            <i class="bi bi-plus"></i> Agregar docente
        </button>
    </div>
</div>

<!-- Sección 3: Datos del estudiante -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Datos del estudiante</h5>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label">Nombre del estudiante</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($piar['nombres'] . ' ' . $piar['apellidos']) ?>" readonly>
            </div>
            <div class="col-md-4">
                <label class="form-label">Documento de identificación</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($piar['documento']) ?>" readonly>
            </div>
            <div class="col-md-2">
                <label class="form-label">Edad</label>
                <input type="text" class="form-control" name="edad_estudiante" 
                       value="<?= htmlspecialchars($anexo['edad_estudiante'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Grado</label>
                <input type="text" class="form-control" name="grado_estudiante" 
                       value="<?= htmlspecialchars($anexo['grado_estudiante'] ?? '') ?>">
            </div>
        </div>

        <div class="mb-4">
            <h6>1. Características del Estudiante:</h6>
            <div class="mb-3">
                <label class="form-label">Descripción general del estudiante con énfasis en gustos e intereses o aspectos que le desagradan, expectativas del estudiante y la familia.</label>
                <textarea class="form-control" name="caracteristicas_estudiante" rows="4"><?= htmlspecialchars($anexo['caracteristicas_estudiante'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Descripción en términos de lo que hace, puede hacer o requiere apoyo el estudiante para favorecer su proceso educativo. Indique las habilidades, competencias, cualidades, aprendizajes con las que cuenta el estudiante para el grado en el que fue matriculado.</label>
                <textarea class="form-control" name="habilidades_aprendizajes" rows="4"><?= htmlspecialchars($anexo['habilidades_aprendizajes'] ?? '') ?></textarea>
            </div>
        </div>
    </div>
</div>

<!-- Sección 4: Ajustes Razonables por Área -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">1. Ajustes Razonables</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th width="20%">ÁREAS/APRENDIZAJES</th>
                        <th width="20%">OBJETIVOS/PROPÓSITOS</th>
                        <th width="20%">BARRERAS QUE SE EVIDENCIAN</th>
                        <th width="20%">AJUSTES RAZONABLES</th>
                        <th width="20%">EVALUACIÓN DE LOS AJUSTES</th>
                    </tr>
                </thead>
                <tbody id="areas-container">
                    <!-- Áreas dinámicas (no obligatorias) -->
                    <?php 
                    // Filtrar áreas no obligatorias
                    $areasDinamicas = array_filter($areasAprendizaje, function($area) {
                        return !$area['es_obligatoria'];
                    });
                    
                    if (!empty($areasDinamicas)): ?>
                        <?php foreach ($areasDinamicas as $area): ?>
                            <tr class="area-row">
                                <td>
                                    <textarea class="form-control form-control-sm" rows="2"
                                              name="areas[nombre][]"><?= htmlspecialchars($area['area_nombre']) ?></textarea>
                                </td>
                                <td>
                                    <textarea class="form-control form-control-sm" rows="2"
                                              name="areas[objetivos][]"><?= htmlspecialchars($area['objetivos']) ?></textarea>
                                </td>
                                <td>
                                    <textarea class="form-control form-control-sm" rows="2"
                                              name="areas[barreras][]"><?= htmlspecialchars($area['barreras']) ?></textarea>
                                </td>
                                <td>
                                    <textarea class="form-control form-control-sm" rows="2"
                                              name="areas[ajustes][]"><?= htmlspecialchars($area['ajustes']) ?></textarea>
                                </td>
                                <td>
                                    <textarea class="form-control form-control-sm" rows="2"
                                              name="areas[evaluacion][]"><?= htmlspecialchars($area['evaluacion']) ?></textarea>
                                    <button type="button" class="btn btn-danger btn-sm mt-1 remove-area">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="area-row">
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="areas[nombre][]" placeholder="Ej: Matemáticas"></textarea>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="areas[objetivos][]"></textarea>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="areas[barreras][]"></textarea>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="areas[ajustes][]"></textarea>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="areas[evaluacion][]"></textarea>
                                <button type="button" class="btn btn-danger btn-sm mt-1 remove-area">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endif; ?>
                    
                    <!-- Área Otras (obligatoria) - Una fila por cada habilidad -->
                    <?php 
                    $habilidadesOtras = [
                        'Convivencia' => '',
                        'Socialización' => '',
                        'Participación' => '',
                        'Autonomía' => '',
                        'Autocontrol' => ''
                    ];
                    
                    foreach ($habilidadesOtras as $habilidad => $descripcion): 
                        // Buscar si ya existe datos para esta habilidad
                        $datosHabilidad = array_filter($areasAprendizaje, function($area) use ($habilidad) {
                            return $area['es_obligatoria'] && strpos($area['objetivos'], $habilidad) !== false;
                        });
                        $datosHabilidad = reset($datosHabilidad) ?: [
                            'barreras' => '', 
                            'ajustes' => '', 
                            'evaluacion' => ''
                        ];
                    ?>
                        <tr class="otras-row">
                            <td class="table-secondary">
                                <strong>Otras</strong>
                                <input type="hidden" name="areas_obligatorias[nombre][]" value="Otras">
                            </td>
                            <td class="table-secondary">
                                <strong><?= $habilidad ?>:</strong> <?= $descripcion ?>
                                <input type="hidden" name="areas_obligatorias[objetivos][]" value="<?= $habilidad ?>">
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="areas_obligatorias[barreras][]"><?= htmlspecialchars($datosHabilidad['barreras']) ?></textarea>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="areas_obligatorias[ajustes][]"><?= htmlspecialchars($datosHabilidad['ajustes']) ?></textarea>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="areas_obligatorias[evaluacion][]"><?= htmlspecialchars($datosHabilidad['evaluacion']) ?></textarea>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <button type="button" id="add-area" class="btn btn-primary mt-3">
            <i class="bi bi-plus"></i> Agregar área
        </button>
    </div>
</div>


<!-- Sección 5: Recomendaciones para el Plan de Mejoramiento -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Recomendaciones para el Plan de Mejoramiento Institucional</h5>
        <a href="anexo2.php?id=<?= $piarId ?>&generar_ia=1" 
           class="btn btn-warning btn-sm" 
           onclick="return confirm('¿Generar recomendaciones automáticamente con IA? Esto reemplazará las recomendaciones actuales.')">
            <i class="bi bi-robot"></i> Generar con IA
        </a>
    </div>
    <div class="card-body">
        <?php
        $actores = [
            'FAMILIA, CUIDADORES O CON QUIENES VIVE',
            'DOCENTES',
            'DIRECTIVOS',
            'ADMINISTRATIVOS',
            'PARES (Sus compañeros)'
        ];
        
        // Obtener recomendaciones existentes de la base de datos
        $recomendaciones = [];
        if (!empty($anexo['id'])) {
            $stmtRec = $pdo->prepare("SELECT * FROM piar_anexo2_recomendaciones WHERE anexo2_id = ?");
            $stmtRec->execute([$anexo['id']]);
            while ($row = $stmtRec->fetch()) {
                $recomendaciones[$row['actor']] = $row;
            }
        }
        
        // Procesar recomendaciones generadas por IA si existen - VERSIÓN MEJORADA
        if (isset($_SESSION['recomendaciones_ia_texto'])) {
            $textoIA = $_SESSION['recomendaciones_ia_texto'];
            
            // MEJOR PROCESAMIENTO - más robusto
            $lineas = explode("\n", $textoIA);
            $actorActual = '';
            $modoActual = ''; // 'acciones' o 'estrategias'
            
            foreach ($lineas as $linea) {
                $linea = trim($linea);
                if (empty($linea)) continue;
                
                // Buscar inicio de actor
                foreach ($actores as $actor) {
                    if (strpos($linea, $actor) !== false) {
                        $actorActual = $actor;
                        $modoActual = '';
                        // Inicializar ambos campos para este actor
                        if (!isset($recomendaciones[$actorActual])) {
                            $recomendaciones[$actorActual] = ['acciones' => '', 'estrategias' => ''];
                        }
                        continue 2;
                    }
                }
                
                // Si estamos procesando un actor
                if ($actorActual) {
                    // Detectar cambio de modo
                    if (strpos($linea, 'ACCIONES:') !== false) {
                        $modoActual = 'acciones';
                        $contenido = trim(str_replace('ACCIONES:', '', $linea));
                        if (!empty($contenido)) {
                            $recomendaciones[$actorActual]['acciones'] = $contenido;
                        }
                        continue;
                    } elseif (strpos($linea, 'ESTRATEGIAS:') !== false) {
                        $modoActual = 'estrategias';
                        $contenido = trim(str_replace('ESTRATEGIAS:', '', $linea));
                        if (!empty($contenido)) {
                            $recomendaciones[$actorActual]['estrategias'] = $contenido;
                        }
                        continue;
                    }
                    
                    // Si es contenido, agregarlo al modo actual
                    if ($modoActual === 'acciones' && !empty($linea)) {
                        if (!empty($recomendaciones[$actorActual]['acciones'])) {
                            $recomendaciones[$actorActual]['acciones'] .= " " . $linea;
                        } else {
                            $recomendaciones[$actorActual]['acciones'] = $linea;
                        }
                    } elseif ($modoActual === 'estrategias' && !empty($linea)) {
                        if (!empty($recomendaciones[$actorActual]['estrategias'])) {
                            $recomendaciones[$actorActual]['estrategias'] .= " " . $linea;
                        } else {
                            $recomendaciones[$actorActual]['estrategias'] = $linea;
                        }
                    } elseif (empty($modoActual)) {
                        // Si no hay modo definido pero hay contenido, asignar a acciones
                        if (empty($recomendaciones[$actorActual]['acciones'])) {
                            $recomendaciones[$actorActual]['acciones'] = $linea;
                        } else {
                            $recomendaciones[$actorActual]['estrategias'] = $linea;
                        }
                    }
                }
            }
            
            // GARANTIZAR que todos los actores tengan ambos campos
            foreach ($actores as $actor) {
                if (!isset($recomendaciones[$actor])) {
                    $recomendaciones[$actor] = ['acciones' => '', 'estrategias' => ''];
                } else {
                    if (!isset($recomendaciones[$actor]['acciones'])) {
                        $recomendaciones[$actor]['acciones'] = '';
                    }
                    if (!isset($recomendaciones[$actor]['estrategias'])) {
                        $recomendaciones[$actor]['estrategias'] = '';
                    }
                }
            }
            
            unset($_SESSION['recomendaciones_ia_texto']);
        }
        ?>
        
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th width="30%">ACTORES</th>
                        <th width="35%">ACCIONES</th>
                        <th width="35%">ESTRATEGIAS A IMPLEMENTAR</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($actores as $actor): ?>
                        <?php 
                        $datos = $recomendaciones[$actor] ?? ['acciones' => '', 'estrategias' => ''];
                        ?>
                        <tr>
                            <td class="table-secondary">
                                <strong><?= $actor ?></strong>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="4"
                                          name="recomendaciones[<?= htmlspecialchars($actor) ?>][acciones]"
                                          placeholder="Acciones específicas y concretas..."><?= htmlspecialchars($datos['acciones']) ?></textarea>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="4"
                                          name="recomendaciones[<?= htmlspecialchars($actor) ?>][estrategias]"
                                          placeholder="Estrategias prácticas a implementar..."><?= htmlspecialchars($datos['estrategias']) ?></textarea>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="alert alert-info mt-3">
            <small>
                <i class="bi bi-lightbulb"></i> 
                <strong>Consejo:</strong> Complete primero las secciones de "Características del estudiante" 
                y "Ajustes Razonables", luego haga clic en "Generar con IA" para obtener recomendaciones 
                automáticas personalizadas.
            </small>
        </div>
    </div>
</div>

<!-- Sección 6: Firmas -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Firma y cargo de quienes realizan el proceso de valoración</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">Si existen varios docentes a cargo en un mismo curso, es importante que cada uno aporte una valoración del desempeño del estudiante en su respectiva área y los ajustes planteados</p>
        
        <!-- Botón para sincronizar automáticamente -->
        <div class="alert alert-info mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <span>¿Desea usar los mismos docentes de la sección "Docentes que elaboran"?</span>
                <button type="button" id="sincronizar-docentes" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-repeat"></i> Sincronizar automáticamente
                </button>
            </div>
        </div>
        <?php
        // Obtener firmas existentes
        $firmasDocentes = [];
        $firmaOrientador = ['nombre' => '', 'area' => 'Orientación Escolar'];
        $firmaCoordinador = ['nombre' => '', 'area' => 'Coordinación'];
        $firmaRector = ['nombre' => '', 'area' => 'Rectoría'];

        if (!empty($anexo['id'])) {
            $stmtFirmas = $pdo->prepare("SELECT * FROM piar_anexo2_firmas WHERE anexo2_id = ? ORDER BY orden");
            $stmtFirmas->execute([$anexo['id']]);
            
            while ($firma = $stmtFirmas->fetch()) {
                switch ($firma['tipo']) {
                    case 'docente':
                        $firmasDocentes[] = $firma;
                        break;
                    case 'orientador':
                        $firmaOrientador = $firma;
                        break;
                    case 'coordinador':
                        $firmaCoordinador = $firma;
                        break;
                    case 'rector':
                        $firmaRector = $firma;
                        break;
                }
            }
        }
        ?>

        <!-- Docentes (dinámicos) -->
        <div class="mb-4">
            <h6 class="mb-3 border-bottom pb-2">Docentes</h6>
            <div id="docentes-container">
                <?php if (empty($firmasDocentes)): ?>
                    <div class="row g-3 mb-3 docente-firma">
                        <div class="col-md-5">
                            <input type="text" class="form-control" 
                                   name="firmas_docente[nombre][]" placeholder="Nombre">
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control" 
                                   name="firmas_docente[area][]" placeholder="Área">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-sm remove-docente">
                                <i class="bi bi-trash"></i> Eliminar
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($firmasDocentes as $docente): ?>
                        <div class="row g-3 mb-3 docente-firma">
                            <div class="col-md-5">
                                <input type="text" class="form-control" 
                                       name="firmas_docente[nombre][]" 
                                       value="<?= htmlspecialchars($docente['nombre']) ?>" 
                                       placeholder="Nombre y firma">
                            </div>
                            <div class="col-md-5">
                                <input type="text" class="form-control" 
                                       name="firmas_docente[area][]" 
                                       value="<?= htmlspecialchars($docente['area']) ?>" 
                                       placeholder="Área">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-danger btn-sm remove-docente">
                                    <i class="bi bi-trash"></i> Eliminar
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" id="add-docente" class="btn btn-primary mt-3">
                <i class="bi bi-plus"></i> Agregar docente
            </button>
        </div>

        <!-- Firmas institucionales (siempre visibles) -->
        <div class="mb-3">
            <h6 class="mb-3 border-bottom pb-2">Firmas Institucionales</h6>
            <div class="row g-3">
                <!-- Orientador -->
                <div class="col-md-6">
                    <label class="form-label">Orientador(a) Escolar</label>
                    <input type="text" class="form-control" 
                           name="firma_orientador" 
                           value="<?= htmlspecialchars($firmaOrientador['nombre']) ?>">
                </div>
                <!-- Coordinador -->
                <div class="col-md-6">
                    <label class="form-label">Coordinador(a)</label>
                    <input type="text" class="form-control" 
                           name="firma_coordinador" 
                           value="<?= htmlspecialchars($firmaCoordinador['nombre']) ?>">
                </div>
                <!-- Rector -->
                <div class="col-md-6">
                    <label class="form-label">Rector(a)</label>
                    <input type="text" class="form-control" 
                           name="firma_rector" 
                           value="<?= htmlspecialchars($firmaRector['nombre']) ?>">
                </div>
            </div>
        </div>
    </div>
</div>