<!-- Sección 1: Encabezado -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">ACTA DE ACUERDO - Plan Individual de Ajustes Razonables - PIAR - ANEXO 3</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Fecha</label>
                <input type="date" class="form-control" name="fecha" 
                       value="<?= htmlspecialchars($anexo['fecha'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="col-md-5">
                <label class="form-label">Institución educativa</label>
                <input type="text" class="form-control" name="institucion_educativa" 
                       value="<?= htmlspecialchars($anexo['institucion_educativa'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Sede</label>
                <input type="text" class="form-control" name="sede" 
                       value="<?= htmlspecialchars($anexo['sede'] ?? '') ?>">
            </div>
        </div>
    </div>
</div>

<!-- Sección 2: Datos del estudiante - Actualizada -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Datos del estudiante</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nombre del estudiante</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($piar['nombres'] . ' ' . $piar['apellidos']) ?>" readonly>
            </div>
            <div class="col-md-3">
                <label class="form-label">Documento de Identificación</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($piar['documento']) ?>" readonly>
            </div>
            <div class="col-md-1">
                <label class="form-label">Edad</label>
                <input type="text" class="form-control" name="edad_estudiante" 
                       value="<?= htmlspecialchars($anexo['edad_estudiante'] ?? $piar['edad'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Grado</label>
                <input type="text" class="form-control" name="grado_estudiante" 
                       value="<?= htmlspecialchars($anexo['grado_estudiante'] ?? $piar['grado'] ?? '') ?>">
            </div>
        </div>
    </div>
</div>

<!-- Sección 3: Equipo directivo y docentes -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Nombres equipo directivos y de docentes</h5>
    </div>
    <div class="card-body">
        <div id="docentes-container">
            <?php if (!empty($docentes)): ?>
                <?php foreach ($docentes as $docente): ?>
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
                            <button type="button" class="btn btn-danger btn-sm remove-docente">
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
                        <button type="button" class="btn btn-danger btn-sm remove-docente">
                            <i class="bi bi-trash"></i> Eliminar
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <button type="button" id="add-docente" class="btn btn-primary mt-3">
            <i class="bi bi-plus"></i> Agregar docente
        </button>
    </div>
</div>

<!-- Sección 4: Familia del estudiante -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Nombres familia del estudiante</h5>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <!-- Familiar 1 -->
            <div class="col-md-6">
                <label class="form-label">Familiar/Acudiente 1</label>
                <input type="text" class="form-control" name="familiares[nombre][]" 
                       value="<?= !empty($familiares[0]) ? htmlspecialchars($familiares[0]['nombre']) : '' ?>" 
                       placeholder="Nombre completo">
            </div>
            <div class="col-md-6">
                <label class="form-label">Parentesco</label>
                <input type="text" class="form-control" name="familiares[parentesco][]" 
                       value="<?= !empty($familiares[0]) ? htmlspecialchars($familiares[0]['parentesco']) : '' ?>" 
                       placeholder="Ej: Madre, Padre, Abuelo/a, etc.">
            </div>
            
            <!-- Familiar 2 -->
            <div class="col-md-6">
                <label class="form-label">Familiar/Acudiente 2</label>
                <input type="text" class="form-control" name="familiares[nombre][]" 
                       value="<?= !empty($familiares[1]) ? htmlspecialchars($familiares[1]['nombre']) : '' ?>" 
                       placeholder="Nombre completo">
            </div>
            <div class="col-md-6">
                <label class="form-label">Parentesco</label>
                <input type="text" class="form-control" name="familiares[parentesco][]" 
                       value="<?= !empty($familiares[1]) ? htmlspecialchars($familiares[1]['parentesco']) : '' ?>" 
                       placeholder="Ej: Madre, Padre, Abuelo/a, etc.">
            </div>
        </div>
    </div>
</div>

<!-- Sección 5: Compromisos -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Compromisos específicos</h5>
    </div>
    <div class="card-body">
        <p class="small text-muted">Según el Decreto 1421 de 2017 la educación inclusiva es un proceso permanente que reconoce, valora y responde a la diversidad de características, intereses, posibilidades y expectativas de los estudiantes para promover su desarrollo, aprendizaje y participación, en un ambiente de aprendizaje común, sin discriminación o exclusión.</p>
        
        <p class="small text-muted">La inclusión solo es posible cuando se unen los esfuerzos del colegio, el estudiante y la familia. De ahí la importancia de formalizar con las firmas, la presente Acta Acuerdo.</p>
        
        <div class="mb-3">
            <p><strong>El Establecimiento Educativo ha realizado la valoración y definido los ajustes razonables que facilitarán al estudiante su proceso educativo.</strong></p>
            <p><strong>La Familia se compromete a cumplir y firmar los compromisos señalados en el PIAR y en las actas de acuerdo, para fortalecer los procesos escolares del estudiante y en particular a:</strong></p>
            <textarea class="form-control" name="compromisos_aula" rows="6"><?= htmlspecialchars($anexo['compromisos_aula'] ?? '') ?></textarea>
            <small class="text-muted">Incluya aquí los compromisos específicos para implementar en el aula que requieran ampliación o detalle adicional al incluido en el PIAR.</small>
        </div>
    </div>
</div>

<!-- Sección 6: Actividades en casa -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Actividades en casa</h5>
    </div>
    <div class="card-body">
        <p class="small text-muted">Y en casa apoyará con las siguientes actividades:</p>
        
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th width="30%">Nombre de la Actividad</th>
                        <th width="50%">Descripción de la estrategia</th>
                        <th width="15%">Frecuencia</th>
                        <th width="5%"></th>
                    </tr>
                </thead>
                <tbody id="actividades-container">
                    <?php if (!empty($actividades)): ?>
                        <?php foreach ($actividades as $actividad): ?>
                            <tr class="actividad-row">
                                <td>
                                    <textarea class="form-control form-control-sm" rows="2"
                                              name="actividades[nombre][]"><?= htmlspecialchars($actividad['nombre_actividad']) ?></textarea>
                                </td>
                                <td>
                                    <textarea class="form-control form-control-sm" rows="2"
                                              name="actividades[descripcion][]"><?= htmlspecialchars($actividad['descripcion']) ?></textarea>
                                </td>
                                <td>
                                    <select class="form-select form-select-sm" name="actividades[frecuencia][]">
                                        <option value="D" <?= $actividad['frecuencia'] == 'D' ? 'selected' : '' ?>>Diaria</option>
                                        <option value="S" <?= $actividad['frecuencia'] == 'S' ? 'selected' : '' ?>>Semanal</option>
                                        <option value="P" <?= $actividad['frecuencia'] == 'P' ? 'selected' : '' ?>>Permanente</option>
                                    </select>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-danger btn-sm remove-actividad">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="actividad-row">
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="actividades[nombre][]" placeholder="Nombre de la actividad"></textarea>
                            </td>
                            <td>
                                <textarea class="form-control form-control-sm" rows="2"
                                          name="actividades[descripcion][]" placeholder="Descripción"></textarea>
                            </td>
                            <td>
                                <select class="form-select form-select-sm" name="actividades[frecuencia][]">
                                    <option value="D">Diaria</option>
                                    <option value="S">Semanal</option>
                                    <option value="P">Permanente</option>
                                </select>
                            </td>
                            <td>
                                <button type="button" class="btn btn-danger btn-sm remove-actividad">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <button type="button" id="add-actividad" class="btn btn-primary mt-3">
            <i class="bi bi-plus"></i> Agregar actividad
        </button>
    </div>
</div>

<!-- Sección 7: Firmas -->
<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0">Firma de los Actores comprometidos</h5>
    </div>
    <div class="card-body">
        <!-- Botón para sincronizar automáticamente -->
        <div class="alert alert-info mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <span>¿Desea usar los mismos docentes de la sección "Nombres equipo directivos y de docentes"?</span>
                <button type="button" id="sincronizar-docentes" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-arrow-repeat"></i> Sincronizar automáticamente
                </button>
            </div>
        </div>
        
        <div class="row g-3">
            <!-- Estudiante -->
            <div class="col-md-6">
                <label class="form-label">Estudiante</label>
                <input type="text" class="form-control" name="firma_estudiante" 
                       value="<?= !empty($firmas['estudiante']) ? htmlspecialchars($firmas['estudiante'][0]['nombre']) : '' ?>">
            </div>
            
            <!-- Acudiente/Familia (2 fijos) -->
            <div class="col-md-6">
                <label class="form-label">Acudiente/Familiar 1</label>
                <input type="text" class="form-control mb-2" name="firma_acudiente[]" 
                       value="<?= !empty($firmas['acudiente'][0]) ? htmlspecialchars($firmas['acudiente'][0]['nombre']) : '' ?>"
                       placeholder="Nombre">
                <input type="text" class="form-control" name="parentesco_acudiente[]" 
                       value="<?= !empty($firmas['acudiente'][0]) ? htmlspecialchars($firmas['acudiente'][0]['parentesco']) : '' ?>" 
                       placeholder="Parentesco">
            </div>
            
            <div class="col-md-6">
                <label class="form-label">Acudiente/Familiar 2</label>
                <input type="text" class="form-control mb-2" name="firma_acudiente[]" 
                       value="<?= !empty($firmas['acudiente'][1]) ? htmlspecialchars($firmas['acudiente'][1]['nombre']) : '' ?>"
                       placeholder="Nombre">
                <input type="text" class="form-control" name="parentesco_acudiente[]" 
                       value="<?= !empty($firmas['acudiente'][1]) ? htmlspecialchars($firmas['acudiente'][1]['parentesco']) : '' ?>" 
                       placeholder="Parentesco">
            </div>
            
            <!-- Docentes (dinámicos con área) -->
            <div class="col-md-12 mt-3">
                <h6>Docentes</h6>
                <div id="firmas-docentes-container">
                    <?php if (!empty($firmas['docente'])): ?>
                        <?php foreach ($firmas['docente'] as $docente): ?>
                            <div class="row g-3 mb-2 docente-firma">
                                <div class="col-md-5">
                                    <input type="text" class="form-control" name="firmas_docente[nombre][]" 
                                           value="<?= htmlspecialchars($docente['nombre']) ?>" placeholder="Nombre">
                                </div>
                                <div class="col-md-5">
                                    <input type="text" class="form-control" name="firmas_docente[area][]" 
                                           value="<?= htmlspecialchars($docente['area']) ?>" placeholder="Área">
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-danger btn-sm remove-docente-firma">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="row g-3 mb-2 docente-firma">
                            <div class="col-md-5">
                                <input type="text" class="form-control" name="firmas_docente[nombre][]" placeholder="Nombre">
                            </div>
                            <div class="col-md-5">
                                <input type="text" class="form-control" name="firmas_docente[area][]" placeholder="Área">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-danger btn-sm remove-docente-firma">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <button type="button" id="add-firma-docente" class="btn btn-primary btn-sm mt-2">
                    <i class="bi bi-plus"></i> Agregar docente
                </button>
            </div>
            
            <!-- Firmas institucionales (fijas) -->
            <div class="col-md-4 mt-3">
                <label class="form-label">Orientador(a) Escolar</label>
                <input type="text" class="form-control" name="firma_orientador" 
                       value="<?= !empty($firmas['orientador']) ? htmlspecialchars($firmas['orientador'][0]['nombre']) : '' ?>">
                <input type="hidden" name="firma_orientador_area" value="Orientación Escolar">
            </div>
            
            <div class="col-md-4 mt-3">
                <label class="form-label">Coordinador(a)</label>
                <input type="text" class="form-control" name="firma_coordinador" 
                       value="<?= !empty($firmas['coordinador']) ? htmlspecialchars($firmas['coordinador'][0]['nombre']) : '' ?>">
                <input type="hidden" name="firma_coordinador_area" value="Coordinación">
            </div>
            
            <div class="col-md-4 mt-3">
                <label class="form-label">Rector(a)</label>
                <input type="text" class="form-control" name="firma_rector" 
                       value="<?= !empty($firmas['rector']) ? htmlspecialchars($firmas['rector'][0]['nombre']) : '' ?>">
                <input type="hidden" name="firma_rector_area" value="Rectoría">
            </div>
        </div>
    </div>
</div>