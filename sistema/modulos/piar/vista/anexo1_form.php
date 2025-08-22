<?php
$modoLectura = $modoLectura ?? false;
?>
<div class="card mb-4">
    <div class="card-header bg-primary text-white py-2">
        <h5 class="mb-0">INFORMACIÓN GENERAL DEL ESTUDIANTE</h5>
        <small class="d-block">(Información para la matrícula – Anexo 1 PIAR)</small>
    </div>
    <div class="card-body p-2">
        <!-- Tabla 1: Datos de diligenciamiento -->
        <table class="table table-sm table-bordered mb-3">
            <thead class="bg-light">
                <tr>
                    <th colspan="2" class="py-1">Datos de diligenciamiento</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Fecha de diligenciamiento</label>
                        <?php if ($modoLectura): ?>
                            <div class="form-control-plaintext"><?= htmlspecialchars($anexo['fecha_diligenciamiento'] ?? 'No especificado') ?></div>
                        <?php else: ?>
                            <input type="date" class="form-control form-control-sm" name="fecha_diligenciamiento" 
                                   value="<?= htmlspecialchars($anexo['fecha_diligenciamiento'] ?? '') ?>" >
                        <?php endif; ?>
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Lugar de diligenciamiento</label>
                        <?php if ($modoLectura): ?>
                            <div class="form-control-plaintext"><?= htmlspecialchars($anexo['lugar_diligenciamiento'] ?? 'No especificado') ?></div>
                        <?php else: ?>
                            <input type="text" class="form-control form-control-sm" name="lugar_diligenciamiento" 
                                   value="<?= htmlspecialchars($anexo['lugar_diligenciamiento'] ?? '') ?>">
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Nombre de la persona que diligencia</label>
                        <?php if ($modoLectura): ?>
                            <div class="form-control-plaintext"><?= htmlspecialchars($anexo['nombre_diligencia'] ?? 'No especificado') ?></div>
                        <?php else: ?>
                            <input type="text" class="form-control form-control-sm" name="nombre_diligencia" 
                                   value="<?= htmlspecialchars($anexo['nombre_diligencia'] ?? '') ?>">
                        <?php endif; ?>
                    </td>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Rol que desempeña en la SE o la IE</label>
                        <?php if ($modoLectura): ?>
                            <div class="form-control-plaintext"><?= htmlspecialchars($anexo['rol_diligencia'] ?? 'No especificado') ?></div>
                        <?php else: ?>
                            <input type="text" class="form-control form-control-sm" name="rol_diligencia" 
                                   value="<?= htmlspecialchars($anexo['rol_diligencia'] ?? '') ?>" >
                        <?php endif; ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Subtítulo -->
        <h6 class="mb-2 mt-3 border-bottom pb-1 small fw-bold">1) Información general del estudiante:</h6>

        <!-- Tabla 2: Datos personales -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Nombres</label>
                        <input type="text" class="form-control form-control-sm" 
                               value="<?= htmlspecialchars($piar['nombres'] ?? '') ?>" readonly>
                        <input type="hidden" name="nombres" value="<?= htmlspecialchars($piar['nombres'] ?? '') ?>">
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Apellidos</label>
                        <input type="text" class="form-control form-control-sm" 
                               value="<?= htmlspecialchars($piar['apellidos'] ?? '') ?>" readonly>
                        <input type="hidden" name="apellidos" value="<?= htmlspecialchars($piar['apellidos'] ?? '') ?>">
                    </td>
                </tr>
                <tr>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Lugar de nacimiento</label>
                        <input type="text" class="form-control form-control-sm" name="lugar_nacimiento" 
                               value="<?= htmlspecialchars($anexo['lugar_nacimiento'] ?? $piar['lugar_nacimiento'] ?? '') ?>">
                    </td>
                    <td class="py-1">
                        <div class="row g-1">
                            <div class="col-md-6">
                                <label class="form-label mb-0 small">Edad</label>
                                <input type="number" class="form-control form-control-sm" name="edad" 
                                       value="<?= htmlspecialchars($anexo['edad'] ?? $piar['edad'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label mb-0 small">Fecha de nacimiento</label>
                                <input type="date" class="form-control form-control-sm" name="fecha_nacimiento" 
                                       value="<?= htmlspecialchars($anexo['fecha_nacimiento'] ?? $piar['fecha_nacimiento'] ?? '') ?>">
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 3: Documentación -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="30%" class="py-1">
                        <label class="form-label mb-0 small">Tipo de documento</label>
                        <div class="d-flex flex-wrap gap-1">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo_identificacion" id="ti" 
                                       value="TI" <?= ($anexo['tipo_identificacion'] ?? $piar['tipo_documento'] ?? '') == 'TI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="ti">TI</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo_identificacion" id="cc" 
                                       value="CC" <?= ($anexo['tipo_identificacion'] ?? $piar['tipo_documento'] ?? '') == 'CC' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="cc">CC</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo_identificacion" id="rc" 
                                       value="RC" <?= ($anexo['tipo_identificacion'] ?? $piar['tipo_documento'] ?? '') == 'RC' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="rc">RC</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="tipo_identificacion" id="otro" 
                                       value="otro" <?= ($anexo['tipo_identificacion'] ?? $piar['tipo_documento'] ?? '') == 'otro' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="otro">Otro</label>
                            </div>
                        </div>
                        <div id="otro_tipo_container" class="mt-1" style="display: <?= ($anexo['tipo_identificacion'] ?? $piar['tipo_documento'] ?? '') == 'otro' ? 'block' : 'none' ?>;">
                            <input type="text" class="form-control form-control-sm" name="otro_tipo_identificacion" 
                                   placeholder="Especifique" value="<?= htmlspecialchars($anexo['otro_tipo_identificacion'] ?? $piar['otro_tipo_documento'] ?? '') ?>">
                        </div>
                    </td>
                    <td width="70%" class="py-1">
                        <label class="form-label mb-0 small">Número de identificación</label>
                        <input type="text" class="form-control form-control-sm" 
                               value="<?= htmlspecialchars($piar['documento'] ?? '') ?>" readonly>
                        <input type="hidden" name="numero_identificacion" value="<?= htmlspecialchars($piar['documento'] ?? '') ?>">
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 4: Ubicación -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Departamento donde vive</label>
                        <input type="text" class="form-control form-control-sm" name="departamento" 
                               value="<?= htmlspecialchars($anexo['departamento'] ?? $piar['departamento'] ?? '') ?>">
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Municipio</label>
                        <input type="text" class="form-control form-control-sm" name="municipio" 
                               value="<?= htmlspecialchars($anexo['municipio'] ?? $piar['municipio'] ?? '') ?>">
                    </td>
                </tr>
                <tr>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Dirección de vivienda</label>
                        <input type="text" class="form-control form-control-sm" name="direccion" 
                               value="<?= htmlspecialchars($anexo['direccion'] ?? $piar['direccion'] ?? '') ?>">
                    </td>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Barrio/vereda</label>
                        <input type="text" class="form-control form-control-sm" name="barrio_vereda" 
                               value="<?= htmlspecialchars($anexo['barrio_vereda'] ?? $piar['barrio'] ?? '') ?>">
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 5: Contacto -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Teléfono</label>
                        <input type="tel" class="form-control form-control-sm" name="telefono" 
                               value="<?= htmlspecialchars($anexo['telefono'] ?? $piar['telefono'] ?? '') ?>">
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Correo electrónico</label>
                        <input type="email" class="form-control form-control-sm" name="email" 
                               value="<?= htmlspecialchars($anexo['email'] ?? $piar['email'] ?? '') ?>">
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 6: Protección y grado -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Está en centro de protección?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="centro_proteccion" id="centro_no" 
                                       value="NO" <?= ($anexo['centro_proteccion'] ?? 'NO') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="centro_no">NO</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="centro_proteccion" id="centro_si" 
                                       value="SI" <?= ($anexo['centro_proteccion'] ?? 'NO') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="centro_si">SI</label>
                            </div>
                        </div>
                        <div id="centro_proteccion_donde" style="display: <?= ($anexo['centro_proteccion'] ?? 'NO') == 'SI' ? 'block' : 'none' ?>;">
                            <input type="text" class="form-control form-control-sm" name="centro_proteccion_nombre" 
                                   placeholder="Especifique el centro" value="<?= htmlspecialchars($anexo['centro_proteccion_nombre'] ?? '') ?>">
                        </div>
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Grado al que aspira ingresar</label>
                        <input type="text" class="form-control form-control-sm" name="grado_ingreso"
                               value="<?= htmlspecialchars($anexo['grado_ingreso'] ?? '') ?>">
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Nota registro civil -->
        <div class="alert alert-info py-1 px-2 mb-3 small">
            <strong>Nota:</strong> Si el estudiante no tiene registro civil debe iniciarse la gestión con la familia y la Registraduría
        </div>

        <!-- Tabla 7: Grupos y conflicto -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Se reconoce o pertenece a un grupo étnico?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="grupo_etnico" id="etnico_no" 
                                       value="NO" <?= ($anexo['grupo_etnico'] ?? 'NO') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="etnico_no">NO</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="grupo_etnico" id="etnico_si" 
                                       value="SI" <?= ($anexo['grupo_etnico'] ?? 'NO') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="etnico_si">SI</label>
                            </div>
                        </div>
                        <div id="grupo_etnico_cual" style="display: <?= ($anexo['grupo_etnico'] ?? 'NO') == 'SI' ? 'block' : 'none' ?>;">
                            <input type="text" class="form-control form-control-sm" name="grupo_etnico_nombre" 
                                   placeholder="Especifique el grupo étnico" value="<?= htmlspecialchars($anexo['grupo_etnico_nombre'] ?? '') ?>">
                        </div>
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Se reconoce como víctima del conflicto armado?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="victima_conflicto" id="conflicto_no" 
                                       value="NO" <?= ($anexo['victima_conflicto'] ?? 'NO') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="conflicto_no">NO</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="victima_conflicto" id="conflicto_si" 
                                       value="SI" <?= ($anexo['victima_conflicto'] ?? 'NO') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="conflicto_si">SI</label>
                            </div>
                        </div>
                        <div id="registro_victima" style="display: <?= ($anexo['victima_conflicto'] ?? 'NO') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">¿Cuenta con el respectivo registro?</label>
                            <div class="d-flex gap-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="registro_victima" id="registro_si" 
                                           value="SI" <?= ($anexo['registro_victima'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="registro_si">SI</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="registro_victima" id="registro_no" 
                                           value="NO" <?= ($anexo['registro_victima'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="registro_no">NO</label>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Subtítulo -->
        <h6 class="mb-2 mt-3 border-bottom pb-1 small fw-bold">2) Entorno Salud:</h6>

        <!-- Tabla 8: Sistema de salud -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Afiliación al sistema de salud?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="afiliacion_salud" id="afiliacion_si" 
                                       value="SI" <?= ($anexo['afiliacion_salud'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="afiliacion_si">SI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="afiliacion_salud" id="afiliacion_no" 
                                       value="NO" <?= ($anexo['afiliacion_salud'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="afiliacion_no">NO</label>
                            </div>
                        </div>
                        <div id="eps_container" style="display: <?= ($anexo['afiliacion_salud'] ?? '') == 'SI' ? 'block' : 'none' ?>;">
                            <div class="row g-1">
                                <div class="col-md-6">
                                    <label class="form-label mb-0 small">EPS</label>
                                    <input type="text" class="form-control form-control-sm" name="eps" 
                                           value="<?= htmlspecialchars($anexo['eps'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label mb-0 small">Régimen</label>
                                    <div class="d-flex gap-1">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="regimen_salud" id="regimen_contributivo" 
                                                   value="Contributivo" <?= ($anexo['regimen_salud'] ?? '') == 'Contributivo' ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="regimen_contributivo">Contributivo</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="regimen_salud" id="regimen_subsidiado" 
                                                   value="Subsidiado" <?= ($anexo['regimen_salud'] ?? '') == 'Subsidiado' ? 'checked' : '' ?>>
                                            <label class="form-check-label small" for="regimen_subsidiado">Subsidiado</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Lugar donde le atienden en caso de emergencia</label>
                        <input type="text" class="form-control form-control-sm" name="lugar_atencion_emergencia" 
                               value="<?= htmlspecialchars($anexo['lugar_atencion_emergencia'] ?? '') ?>">
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 9: Atención en salud -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿El niño está siendo atendido por el sector salud?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="atencion_salud" id="atencion_si" 
                                       value="SI" <?= ($anexo['atencion_salud'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="atencion_si">SI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="atencion_salud" id="atencion_no" 
                                       value="NO" <?= ($anexo['atencion_salud'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="atencion_no">NO</label>
                            </div>
                        </div>
                        <div id="frecuencia_atencion" style="display: <?= ($anexo['atencion_salud'] ?? '') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">Frecuencia de atención</label>
                            <input type="text" class="form-control form-control-sm" name="frecuencia_atencion" 
                                   value="<?= htmlspecialchars($anexo['frecuencia_atencion'] ?? '') ?>">
                        </div>
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Tiene diagnóstico médico?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="diagnostico_medico" id="diagnostico_si" 
                                       value="SI" <?= ($anexo['diagnostico_medico'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="diagnostico_si">SI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="diagnostico_medico" id="diagnostico_no" 
                                       value="NO" <?= ($anexo['diagnostico_medico'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="diagnostico_no">NO</label>
                            </div>
                        </div>
                        <div id="diagnostico_desc" style="display: <?= ($anexo['diagnostico_medico'] ?? '') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">¿Cuál diagnóstico?</label>
                            <input type="text" class="form-control form-control-sm" name="diagnostico_descripcion" 
                                   value="<?= htmlspecialchars($anexo['diagnostico_descripcion'] ?? '') ?>">
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 10: Terapias -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿El niño está asistiendo a terapias?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="terapias" id="terapias_si" 
                                       value="SI" <?= ($anexo['terapias'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="terapias_si">SI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="terapias" id="terapias_no" 
                                       value="NO" <?= ($anexo['terapias'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="terapias_no">NO</label>
                            </div>
                        </div>
                        <div id="terapias_container" style="display: <?= ($anexo['terapias'] ?? '') == 'SI' ? 'block' : 'none' ?>;">
                            <div class="row g-1 mb-1">
                                <div class="col-md-6">
                                    <input type="text" class="form-control form-control-sm" name="terapia1" 
                                           placeholder="Tipo de terapia" value="<?= htmlspecialchars($anexo['terapia1'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" class="form-control form-control-sm" name="frecuencia_terapia1" 
                                           placeholder="Frecuencia" value="<?= htmlspecialchars($anexo['frecuencia_terapia1'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="row g-1 mb-1">
                                <div class="col-md-6">
                                    <input type="text" class="form-control form-control-sm" name="terapia2" 
                                           placeholder="Tipo de terapia" value="<?= htmlspecialchars($anexo['terapia2'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" class="form-control form-control-sm" name="frecuencia_terapia2" 
                                           placeholder="Frecuencia" value="<?= htmlspecialchars($anexo['frecuencia_terapia2'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="row g-1">
                                <div class="col-md-6">
                                    <input type="text" class="form-control form-control-sm" name="terapia3" 
                                           placeholder="Tipo de terapia" value="<?= htmlspecialchars($anexo['terapia3'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" class="form-control form-control-sm" name="frecuencia_terapia3" 
                                           placeholder="Frecuencia" value="<?= htmlspecialchars($anexo['frecuencia_terapia3'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Actualmente recibe tratamiento médico por alguna enfermedad en particular?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tratamiento_medico" id="tratamiento_si" 
                                       value="SI" <?= ($anexo['tratamiento_medico'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="tratamiento_si">SI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tratamiento_medico" id="tratamiento_no" 
                                       value="NO" <?= ($anexo['tratamiento_medico'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="tratamiento_no">NO</label>
                            </div>
                        </div>
                        <div id="tratamiento_desc" style="display: <?= ($anexo['tratamiento_medico'] ?? '') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">¿Cuál tratamiento?</label>
                            <input type="text" class="form-control form-control-sm" name="tratamiento_descripcion" 
                                   placeholder="Ej: control de epilepsia, uso de oxígeno, insulina, etc." 
                                   value="<?= htmlspecialchars($anexo['tratamiento_descripcion'] ?? '') ?>">
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 11: Medicamentos y productos de apoyo -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Consume medicamentos?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="medicamentos" id="medicamentos_si" 
                                       value="SI" <?= ($anexo['medicamentos'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="medicamentos_si">SI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="medicamentos" id="medicamentos_no" 
                                       value="NO" <?= ($anexo['medicamentos'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="medicamentos_no">NO</label>
                            </div>
                        </div>
                        <div id="medicamentos_desc" style="display: <?= ($anexo['medicamentos'] ?? '') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">Detalle de medicamentos</label>
                            <textarea class="form-control form-control-sm" name="medicamentos_descripcion" 
                                      rows="2"><?= htmlspecialchars($anexo['medicamentos_descripcion'] ?? '') ?></textarea>
                            <small class="text-muted">Incluya nombre, frecuencia, horario y si debe consumirlo en horario de clases</small>
                        </div>
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Cuenta con productos de apoyo para favorecer su movilidad, comunicación e independencia?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="productos_apoyo" id="productos_no" 
                                       value="NO" <?= ($anexo['productos_apoyo'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="productos_no">NO</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="productos_apoyo" id="productos_si" 
                                       value="SI" <?= ($anexo['productos_apoyo'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="productos_si">SI</label>
                            </div>
                        </div>
                        <div id="productos_desc" style="display: <?= ($anexo['productos_apoyo'] ?? '') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">¿Cuáles productos de apoyo?</label>
                            <textarea class="form-control form-control-sm" name="productos_apoyo_descripcion" 
                                      rows="2"><?= htmlspecialchars($anexo['productos_apoyo_descripcion'] ?? '') ?></textarea>
                            <small class="text-muted">Ej: sillas de ruedas, bastones, tableros de comunicación, audífonos, etc.</small>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

                <!-- Subtítulo -->
        <h6 class="mb-2 mt-3 border-bottom pb-1 small fw-bold">3) Entorno Hogar:</h6>

        <!-- Tabla 12: Datos de padres -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Nombre de la madre</label>
                        <input type="text" class="form-control form-control-sm" name="nombre_madre" 
                               value="<?= htmlspecialchars($anexo['nombre_madre'] ?? '') ?>">
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Nombre del padre</label>
                        <input type="text" class="form-control form-control-sm" name="nombre_padre" 
                               value="<?= htmlspecialchars($anexo['nombre_padre'] ?? '') ?>">
                    </td>
                </tr>
                <tr>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Ocupación de la madre</label>
                        <input type="text" class="form-control form-control-sm" name="ocupacion_madre" 
                               value="<?= htmlspecialchars($anexo['ocupacion_madre'] ?? '') ?>">
                    </td>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Ocupación del padre</label>
                        <input type="text" class="form-control form-control-sm" name="ocupacion_padre" 
                               value="<?= htmlspecialchars($anexo['ocupacion_padre'] ?? '') ?>">
                    </td>
                </tr>
                <tr>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Nivel educativo alcanzado</label>
                        <select class="form-select form-select-sm" name="nivel_educativo_madre">
                            <option value="">Seleccionar...</option>
                            <option value="Prim" <?= ($anexo['nivel_educativo_madre'] ?? '') == 'Prim' ? 'selected' : '' ?>>Primaria</option>
                            <option value="Bto" <?= ($anexo['nivel_educativo_madre'] ?? '') == 'Bto' ? 'selected' : '' ?>>Bachillerato</option>
                            <option value="Téc" <?= ($anexo['nivel_educativo_madre'] ?? '') == 'Téc' ? 'selected' : '' ?>>Técnico</option>
                            <option value="Tecn" <?= ($anexo['nivel_educativo_madre'] ?? '') == 'Tecn' ? 'selected' : '' ?>>Tecnólogo</option>
                            <option value="Univ" <?= ($anexo['nivel_educativo_madre'] ?? '') == 'Univ' ? 'selected' : '' ?>>Universitario</option>
                        </select>
                    </td>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Nivel educativo alcanzado</label>
                        <select class="form-select form-select-sm" name="nivel_educativo_padre">
                            <option value="">Seleccionar...</option>
                            <option value="Prim" <?= ($anexo['nivel_educativo_padre'] ?? '') == 'Prim' ? 'selected' : '' ?>>Primaria</option>
                            <option value="Bto" <?= ($anexo['nivel_educativo_padre'] ?? '') == 'Bto' ? 'selected' : '' ?>>Bachillerato</option>
                            <option value="Téc" <?= ($anexo['nivel_educativo_padre'] ?? '') == 'Téc' ? 'selected' : '' ?>>Técnico</option>
                            <option value="Tecn" <?= ($anexo['nivel_educativo_padre'] ?? '') == 'Tecn' ? 'selected' : '' ?>>Tecnólogo</option>
                            <option value="Univ" <?= ($anexo['nivel_educativo_padre'] ?? '') == 'Univ' ? 'selected' : '' ?>>Universitario</option>
                        </select>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 13: Datos del cuidador -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="30%" class="py-1">
                        <label class="form-label mb-0 small">Nombre Cuidador</label>
                        <input type="text" class="form-control form-control-sm" name="nombre_cuidador" 
                               value="<?= htmlspecialchars($anexo['nombre_cuidador'] ?? '') ?>">
                    </td>
                    <td width="30%" class="py-1">
                        <label class="form-label mb-0 small">Parentesco con el estudiante</label>
                        <input type="text" class="form-control form-control-sm" name="parentesco_cuidador" 
                               value="<?= htmlspecialchars($anexo['parentesco_cuidador'] ?? '') ?>">
                    </td>
                    <td width="20%" class="py-1">
                        <label class="form-label mb-0 small">Nivel educativo</label>
                        <select class="form-select form-select-sm" name="nivel_educativo_cuidador">
                            <option value="">Seleccionar...</option>
                            <option value="Prim" <?= ($anexo['nivel_educativo_cuidador'] ?? '') == 'Prim' ? 'selected' : '' ?>>Primaria</option>
                            <option value="Bto" <?= ($anexo['nivel_educativo_cuidador'] ?? '') == 'Bto' ? 'selected' : '' ?>>Bachillerato</option>
                            <option value="Téc" <?= ($anexo['nivel_educativo_cuidador'] ?? '') == 'Téc' ? 'selected' : '' ?>>Técnico</option>
                            <option value="Tecn" <?= ($anexo['nivel_educativo_cuidador'] ?? '') == 'Tecn' ? 'selected' : '' ?>>Tecnólogo</option>
                            <option value="Univ" <?= ($anexo['nivel_educativo_cuidador'] ?? '') == 'Univ' ? 'selected' : '' ?>>Universitario</option>
                        </select>
                    </td>
                    <td width="20%" class="py-1">
                        <label class="form-label mb-0 small">Teléfono</label>
                        <input type="tel" class="form-control form-control-sm" name="telefono_cuidador" 
                               value="<?= htmlspecialchars($anexo['telefono_cuidador'] ?? '') ?>">
                    </td>
                </tr>
                <tr>
                    <td colspan="4" class="py-1">
                        <label class="form-label mb-0 small">Correo electrónico</label>
                        <input type="email" class="form-control form-control-sm" name="email_cuidador" 
                               value="<?= htmlspecialchars($anexo['email_cuidador'] ?? '') ?>">
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 14: Hermanos y convivencia -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="25%" class="py-1">
                        <label class="form-label mb-0 small">No. Hermanos</label>
                        <input type="number" class="form-control form-control-sm" name="num_hermanos" min="0" 
                               value="<?= htmlspecialchars($anexo['num_hermanos'] ?? '0') ?>">
                    </td>
                    <td width="25%" class="py-1">
                        <label class="form-label mb-0 small">Lugar que ocupa</label>
                        <input type="text" class="form-control form-control-sm" name="lugar_entre_hermanos" 
                               value="<?= htmlspecialchars($anexo['lugar_entre_hermanos'] ?? '') ?>">
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Quiénes apoyan la crianza del estudiante?</label>
                        <input type="text" class="form-control form-control-sm" name="apoyos_crianza" 
                               value="<?= htmlspecialchars($anexo['apoyos_crianza'] ?? '') ?>">
                    </td>
                </tr>
                <tr>
                    <td colspan="3" class="py-1">
                        <label class="form-label mb-0 small">Personas con quien vive</label>
                        <input type="text" class="form-control form-control-sm" name="personas_con_vive" 
                               value="<?= htmlspecialchars($anexo['personas_con_vive'] ?? '') ?>">
                    </td>
                </tr>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Está bajo protección?</label>
                        <div class="d-flex gap-2">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="bajo_proteccion" id="bajo_proteccion_si" 
                                       value="SI" <?= ($anexo['bajo_proteccion'] ?? 'NO') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="bajo_proteccion_si">SI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="bajo_proteccion" id="bajo_proteccion_no" 
                                       value="NO" <?= ($anexo['bajo_proteccion'] ?? 'NO') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="bajo_proteccion_no">NO</label>
                            </div>
                        </div>
                    </td>
                    <td colspan="2" class="py-1">
                        <label class="form-label mb-0 small">¿La familia recibe algún subsidio?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="subsidios_check" id="subsidios_si" 
                                       value="SI" <?= (!empty($anexo['subsidios'])) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="subsidios_si">SI</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="subsidios_check" id="subsidios_no" 
                                       value="NO" <?= (empty($anexo['subsidios'])) ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="subsidios_no">NO</label>
                            </div>
                        </div>
                        <div id="subsidios_container" style="display: <?= (!empty($anexo['subsidios'])) ? 'block' : 'none' ?>;">
                            <input type="text" class="form-control form-control-sm" name="subsidios" 
                                   placeholder="Ej: Prosperidad Social, ICBF, Fundaciones, ONG, etc." 
                                   value="<?= htmlspecialchars($anexo['subsidios'] ?? '') ?>">
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Subtítulo -->
        <h6 class="mb-2 mt-3 border-bottom pb-1 small fw-bold">4) Entorno Educativo:</h6>

        <!-- Información de la Trayectoria Educativa -->
        <h6 class="mb-2 mt-3 small fw-bold">Información de la Trayectoria Educativa</h6>

        <!-- Tabla 15: Vinculación anterior -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Ha estado vinculado en otra institución educativa, fundación o modalidad de educación inicial?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="vinculacion_anterior" id="vinculacion_no" 
                                       value="NO" <?= ($anexo['vinculacion_anterior'] ?? 'NO') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="vinculacion_no">NO</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="vinculacion_anterior" id="vinculacion_si" 
                                       value="SI" <?= ($anexo['vinculacion_anterior'] ?? 'NO') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="vinculacion_si">SI</label>
                            </div>
                        </div>
                        <div id="vinculacion_no_container" style="display: <?= ($anexo['vinculacion_anterior'] ?? 'NO') == 'NO' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">¿Por qué?</label>
                            <input type="text" class="form-control form-control-sm" name="vinculacion_anterior_porque" 
                                   value="<?= htmlspecialchars($anexo['vinculacion_anterior_porque'] ?? '') ?>">
                        </div>
                        <div id="vinculacion_si_container" style="display: <?= ($anexo['vinculacion_anterior'] ?? 'NO') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">¿Cuáles?</label>
                            <input type="text" class="form-control form-control-sm" name="vinculacion_anterior_donde" 
                                   value="<?= htmlspecialchars($anexo['vinculacion_anterior_donde'] ?? '') ?>">
                        </div>
                    </td>
                    <td width="50%" class="py-1">
                        <div class="row g-1">
                            <div class="col-md-6">
                                <label class="form-label mb-0 small">Último grado cursado</label>
                                <input type="text" class="form-control form-control-sm" name="ultimo_grado_cursado" 
                                       value="<?= htmlspecialchars($anexo['ultimo_grado_cursado'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label mb-0 small">¿Aprobó?</label>
                                <div class="d-flex gap-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="aprobo_ultimo_grado" id="aprobo_si" 
                                               value="SI" <?= ($anexo['aprobo_ultimo_grado'] ?? '') == 'SI' ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="aprobo_si">SI</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="aprobo_ultimo_grado" id="aprobo_no" 
                                               value="NO" <?= ($anexo['aprobo_ultimo_grado'] ?? '') == 'NO' ? 'checked' : '' ?>>
                                        <label class="form-check-label small" for="aprobo_no">NO</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-1">
                            <label class="form-label mb-0 small">Observaciones</label>
                            <textarea class="form-control form-control-sm" name="observaciones_educativas" rows="2"><?= htmlspecialchars($anexo['observaciones_educativas'] ?? '') ?></textarea>
                            <small class="text-muted">Incluir motivos del cambio de la modalidad o de la institución educativa</small>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Tabla 16: Informe pedagógico -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Se recibe informe pedagógico cualitativo que describa el proceso de desarrollo y aprendizaje del estudiante y/o PIAR?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="informe_pedagogico" id="informe_no" 
                                       value="NO" <?= ($anexo['informe_pedagogico'] ?? 'NO') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="informe_no">NO</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="informe_pedagogico" id="informe_si" 
                                       value="SI" <?= ($anexo['informe_pedagogico'] ?? 'NO') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="informe_si">SI</label>
                            </div>
                        </div>
                        <div id="institucion_proviene_container" style="display: <?= ($anexo['informe_pedagogico'] ?? 'NO') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">¿De qué institución o modalidad proviene el informe?</label>
                            <input type="text" class="form-control form-control-sm" name="institucion_proviene" 
                                   value="<?= htmlspecialchars($anexo['institucion_proviene'] ?? '') ?>">
                        </div>
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">¿Está asistiendo en la actualidad a programas complementarios?</label>
                        <div class="d-flex gap-2 mb-1">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="programas_complementarios" id="programas_no" 
                                       value="NO" <?= ($anexo['programas_complementarios'] ?? 'NO') == 'NO' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="programas_no">NO</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="programas_complementarios" id="programas_si" 
                                       value="SI" <?= ($anexo['programas_complementarios'] ?? 'NO') == 'SI' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="programas_si">SI</label>
                            </div>
                        </div>
                        <div id="programas_detalle_container" style="display: <?= ($anexo['programas_complementarios'] ?? 'NO') == 'SI' ? 'block' : 'none' ?>;">
                            <label class="form-label mb-0 small">¿Cuáles?</label>
                            <textarea class="form-control form-control-sm" name="programas_complementarios_detalle" rows="2"><?= htmlspecialchars($anexo['programas_complementarios_detalle'] ?? '') ?></textarea>
                            <small class="text-muted">Ejemplo: Deportes, danzas, música, pintura, recreación, otros cursos</small>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>

                <!-- Subtítulo -->
        <h6 class="mb-2 mt-3 border-bottom pb-1 small fw-bold">Información de la institución educativa en la que se matricula:</h6>

        <!-- Tabla 17: Datos de la institución -->
        <table class="table table-sm table-bordered mb-3">
            <tbody>
                <tr>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Nombre de la Institución educativa</label>
                        <input type="text" class="form-control form-control-sm" name="institucion_educativa" 
                               value="<?= htmlspecialchars($anexo['institucion_educativa'] ?? '') ?>">
                    </td>
                    <td width="50%" class="py-1">
                        <label class="form-label mb-0 small">Sede</label>
                        <input type="text" class="form-control form-control-sm" name="sede" 
                               value="<?= htmlspecialchars($anexo['sede'] ?? '') ?>">
                    </td>
                </tr>
                <tr>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Medio de transporte</label>
                        <select class="form-select form-select-sm" name="medio_transporte">
                            <option value="">Seleccionar...</option>
                            <option value="Caminando" <?= ($anexo['medio_transporte'] ?? '') == 'Caminando' ? 'selected' : '' ?>>Caminando</option>
                            <option value="Bicicleta" <?= ($anexo['medio_transporte'] ?? '') == 'Bicicleta' ? 'selected' : '' ?>>Bicicleta</option>
                            <option value="Transporte público" <?= ($anexo['medio_transporte'] ?? '') == 'Transporte público' ? 'selected' : '' ?>>Transporte público</option>
                            <option value="Vehículo particular" <?= ($anexo['medio_transporte'] ?? '') == 'Vehículo particular' ? 'selected' : '' ?>>Vehículo particular</option>
                            <option value="Transporte escolar" <?= ($anexo['medio_transporte'] ?? '') == 'Transporte escolar' ? 'selected' : '' ?>>Transporte escolar</option>
                            <option value="Otro" <?= ($anexo['medio_transporte'] ?? '') == 'Otro' ? 'selected' : '' ?>>Otro</option>
                        </select>
                    </td>
                    <td class="py-1">
                        <label class="form-label mb-0 small">Distancia y tiempo al hogar</label>
                        <input type="text" class="form-control form-control-sm" name="distancia_institucion" 
                               placeholder="Ej: 2 km (30 minutos)" 
                               value="<?= htmlspecialchars($anexo['distancia_institucion'] ?? '') ?>">
                    </td>
                </tr>
            </tbody>
        </table>

<!-- Sección de firmas -->
 <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
<div class="card mb-4">
    <div class="card-header bg-primary text-white py-2">
        <h5 class="mb-0">Firma y cargo de quienes realizan el proceso de valoración</h5>
    </div>
    <div class="card-body p-2">
        <!-- Docentes (dinámicos) -->
        <div class="mb-4">
            <h6 class="mb-3 border-bottom pb-2">Docentes</h6>
            <div id="docentes-container">
                <?php if (empty($firmasDocentes)): ?>
                    <div class="row g-2 mb-2 docente-firma">
                        <div class="col-md-5">
                            <input type="text" class="form-control form-control-sm" 
                                   name="firmas_docente[nombre][]" placeholder="Nombre completo">
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control form-control-sm" 
                                   name="firmas_docente[area][]" placeholder="Área">
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-sm w-100 remove-docente">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($firmasDocentes as $docente): ?>
                        <div class="row g-2 mb-2 docente-firma">
                            <div class="col-md-5">
                                <input type="text" class="form-control form-control-sm" 
                                       name="firmas_docente[nombre][]" 
                                       value="<?= htmlspecialchars($docente['nombre']) ?>" 
                                       placeholder="Nombre completo">
                            </div>
                            <div class="col-md-5">
                                <input type="text" class="form-control form-control-sm" 
                                       name="firmas_docente[area][]" 
                                       value="<?= htmlspecialchars($docente['area']) ?>" 
                                       placeholder="Área">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-danger btn-sm w-100 remove-docente">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="button" id="add-docente" class="btn btn-primary btn-sm mt-2">
                <i class="bi bi-plus-lg"></i> Agregar Docente
            </button>
        </div>

        <!-- Firmas obligatorias -->
        <div class="mb-3">
            <h6 class="mb-3 border-bottom pb-2">Firmas Obligatorias</h6>
            <div class="row g-3">
                <!-- Rector -->
                <div class="col-md-6">
                    <label class="form-label">Rector(a)</label>
                    <input type="text" class="form-control form-control-sm" 
                           name="firma_rector_nombre" 
                           value="<?= htmlspecialchars($firmaRector['nombre']) ?>" 
                           >
                </div>
                <!-- Coordinador -->
                <div class="col-md-6">
                    <label class="form-label">Coordinador(a)</label>
                    <input type="text" class="form-control form-control-sm" 
                           name="firma_coordinador_nombre" 
                           value="<?= htmlspecialchars($firmaCoordinador['nombre']) ?>" 
                           >
                </div>
                <!-- Orientador -->
                <div class="col-md-6">
                    <label class="form-label">Orientador(a) Escolar</label>
                    <input type="text" class="form-control form-control-sm" 
                           name="firma_orientador_nombre" 
                           value="<?= htmlspecialchars($firmaOrientador['nombre']) ?>" 
                           >
                </div>
            </div>
        </div>
    </div>
</div>

        <script>
        // Mostrar/ocultar campos condicionales
        document.querySelectorAll('input[name="centro_proteccion"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('centro_proteccion_donde').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="grupo_etnico"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('grupo_etnico_cual').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="victima_conflicto"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('registro_victima').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="tipo_identificacion"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('otro_tipo_container').style.display = 
                    this.value === 'otro' ? 'block' : 'none';
            });
        });

        // Inicializar campos condicionales al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            // Disparar eventos para campos ya seleccionados
            const centroProteccion = document.querySelector('input[name="centro_proteccion"]:checked');
            if (centroProteccion) centroProteccion.dispatchEvent(new Event('change'));
            
            const grupoEtnico = document.querySelector('input[name="grupo_etnico"]:checked');
            if (grupoEtnico) grupoEtnico.dispatchEvent(new Event('change'));
            
            const victimaConflicto = document.querySelector('input[name="victima_conflicto"]:checked');
            if (victimaConflicto) victimaConflicto.dispatchEvent(new Event('change'));
            
            const tipoIdentificacion = document.querySelector('input[name="tipo_identificacion"]:checked');
            if (tipoIdentificacion) tipoIdentificacion.dispatchEvent(new Event('change'));
        });

        // Manejar campos condicionales de salud
        document.querySelectorAll('input[name="afiliacion_salud"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('eps_container').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="atencion_salud"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('frecuencia_atencion').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="diagnostico_medico"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('diagnostico_desc').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="terapias"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('terapias_container').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="tratamiento_medico"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('tratamiento_desc').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="medicamentos"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('medicamentos_desc').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="productos_apoyo"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('productos_desc').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

                // Manejar campo condicional de subsidios
        document.querySelectorAll('input[name="subsidios_check"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('subsidios_container').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
                if (this.value === 'NO') {
                    document.querySelector('input[name="subsidios"]').value = '';
                }
            });
        });

        // Manejar campos condicionales de educación
        document.querySelectorAll('input[name="vinculacion_anterior"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('vinculacion_no_container').style.display = 
                    this.value === 'NO' ? 'block' : 'none';
                document.getElementById('vinculacion_si_container').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="informe_pedagogico"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('institucion_proviene_container').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        document.querySelectorAll('input[name="programas_complementarios"]').forEach(radio => {
            radio.addEventListener('change', function() {
                document.getElementById('programas_detalle_container').style.display = 
                    this.value === 'SI' ? 'block' : 'none';
            });
        });

        // Disparar eventos para campos de salud ya seleccionados
        const afiliacionSalud = document.querySelector('input[name="afiliacion_salud"]:checked');
        if (afiliacionSalud) afiliacionSalud.dispatchEvent(new Event('change'));
        
        const atencionSalud = document.querySelector('input[name="atencion_salud"]:checked');
        if (atencionSalud) atencionSalud.dispatchEvent(new Event('change'));
        
        const diagnosticoMedico = document.querySelector('input[name="diagnostico_medico"]:checked');
        if (diagnosticoMedico) diagnosticoMedico.dispatchEvent(new Event('change'));
        
        const terapias = document.querySelector('input[name="terapias"]:checked');
        if (terapias) terapias.dispatchEvent(new Event('change'));
        
        const tratamientoMedico = document.querySelector('input[name="tratamiento_medico"]:checked');
        if (tratamientoMedico) tratamientoMedico.dispatchEvent(new Event('change'));
        
        const medicamentos = document.querySelector('input[name="medicamentos"]:checked');
        if (medicamentos) medicamentos.dispatchEvent(new Event('change'));
        
        const productosApoyo = document.querySelector('input[name="productos_apoyo"]:checked');
        if (productosApoyo) productosApoyo.dispatchEvent(new Event('change'));

        const subsidiosCheck = document.querySelector('input[name="subsidios_check"]:checked');
        if (subsidiosCheck) subsidiosCheck.dispatchEvent(new Event('change'));

        const vinculacionAnterior = document.querySelector('input[name="vinculacion_anterior"]:checked');
        if (vinculacionAnterior) vinculacionAnterior.dispatchEvent(new Event('change'));
        
        const informePedagogico = document.querySelector('input[name="informe_pedagogico"]:checked');
        if (informePedagogico) informePedagogico.dispatchEvent(new Event('change'));
        
        const programasComplementarios = document.querySelector('input[name="programas_complementarios"]:checked');
        if (programasComplementarios) programasComplementarios.dispatchEvent(new Event('change'));


// Manejo de docentes dinámicos
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('docentes-container');
    
    // Agregar docente
    document.getElementById('add-docente').addEventListener('click', function() {
        const newDocente = document.createElement('div');
        newDocente.className = 'row g-2 mb-2 docente-firma';
        newDocente.innerHTML = `
            <div class="col-md-5">
                <input type="text" class="form-control form-control-sm" 
                       name="firmas_docente[nombre][]" placeholder="Nombre completo" >
            </div>
            <div class="col-md-5">
                <input type="text" class="form-control form-control-sm" 
                       name="firmas_docente[area][]" placeholder="Área" >
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm w-100 remove-docente">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        container.appendChild(newDocente);
    });

    // Eliminar docente
    container.addEventListener('click', function(e) {
        if (e.target && (e.target.classList.contains('remove-docente') || 
                         e.target.closest('.remove-docente'))) {
            const btn = e.target.classList.contains('remove-docente') ? 
                       e.target : e.target.closest('.remove-docente');
            const docenteFirma = btn.closest('.docente-firma');
            
            if (document.querySelectorAll('.docente-firma').length > 1) {
                docenteFirma.remove();
            } else {
                // Limpiar campos si es el último
                const inputs = docenteFirma.querySelectorAll('input');
                inputs.forEach(input => input.value = '');
            }
        }
    });
});
        
        </script>
</div>