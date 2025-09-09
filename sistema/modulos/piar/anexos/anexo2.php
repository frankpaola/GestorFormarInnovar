<?php
require_once '../../../config/paths.php';
if (!file_exists(CORE_DIR . 'auth.php')) {
    die("Error: No se encuentra auth.php en " . CORE_DIR . 'auth.php');
}
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol(['superusuario', 'director_grado','docente', 'coordinador','orientador','rectoria','gerencia']);

$piarId = intval($_GET['id']);

// Obtener datos PIAR y estudiante
$stmt = $pdo->prepare("SELECT p.*, e.* FROM piars p JOIN estudiantes e ON p.estudiante_documento = e.documento WHERE p.id = ?");
$stmt->execute([$piarId]);
$piar = $stmt->fetch();

if (!$piar) {
    $_SESSION['error'] = "PIAR no encontrado";
    header('Location: ../piar.php');
    exit;
}

// Obtener datos del anexo 2
$stmtAnexo = $pdo->prepare("SELECT * FROM piar_anexo2 WHERE piar_id = ?");
$stmtAnexo->execute([$piarId]);
$anexo = $stmtAnexo->fetch() ?: [];

// Obtener docentes que elaboran
$docentesElaboran = [];
if (!empty($anexo['id'])) {
    $stmtDocentes = $pdo->prepare("SELECT * FROM piar_anexo2_docentes WHERE anexo2_id = ?");
    $stmtDocentes->execute([$anexo['id']]);
    $docentesElaboran = $stmtDocentes->fetchAll();
}

$areasAprendizaje = [];
if (!empty($anexo['id'])) {
    $stmtAreas = $pdo->prepare("SELECT * FROM piar_anexo2_areas WHERE anexo2_id = ?");
    $stmtAreas->execute([$anexo['id']]);
    $areasAprendizaje = $stmtAreas->fetchAll();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Datos principales del Anexo 2
        $datosAnexo = [
            'piar_id' => $piarId,
            'fecha_elaboracion' => $_POST['fecha_elaboracion'] ?? null,
            'institucion_educativa' => $_POST['institucion_educativa'] ?? null,
            'sede' => $_POST['sede'] ?? null,
            'jornada' => $_POST['jornada'] ?? null,
            'caracteristicas_estudiante' => $_POST['caracteristicas_estudiante'] ?? null,
            'habilidades_aprendizajes' => $_POST['habilidades_aprendizajes'] ?? null,
            'edad_estudiante' => $_POST['edad_estudiante'] ?? null,
            'grado_estudiante' => $_POST['grado_estudiante'] ?? null
        ];

        if ($anexo) {
            // Actualizar registro existente
            $sql = "UPDATE piar_anexo2 SET 
                    fecha_elaboracion = :fecha_elaboracion,
                    institucion_educativa = :institucion_educativa,
                    sede = :sede,
                    jornada = :jornada,
                    caracteristicas_estudiante = :caracteristicas_estudiante,
                    habilidades_aprendizajes = :habilidades_aprendizajes,
                    edad_estudiante = :edad_estudiante,
                    grado_estudiante = :grado_estudiante
                    WHERE piar_id = :piar_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($datosAnexo);
            $anexoId = $anexo['id'];
        } else {
            // Insertar nuevo registro
            $sql = "INSERT INTO piar_anexo2 (
                    piar_id, fecha_elaboracion, institucion_educativa,
                    sede, jornada, caracteristicas_estudiante, habilidades_aprendizajes,
                    edad_estudiante, grado_estudiante
                    ) VALUES (
                    :piar_id, :fecha_elaboracion, :institucion_educativa,
                    :sede, :jornada, :caracteristicas_estudiante, :habilidades_aprendizajes,
                    :edad_estudiante, :grado_estudiante
                    )";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($datosAnexo);
            $anexoId = $pdo->lastInsertId();
        }

        // Eliminar e insertar docentes
        $stmtDelete = $pdo->prepare("DELETE FROM piar_anexo2_docentes WHERE anexo2_id = ?");
        $stmtDelete->execute([$anexoId]);
        
        if (!empty($_POST['docentes']['nombre'])) {
            $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo2_docentes (anexo2_id, nombre, cargo) VALUES (?, ?, ?)");
            
            foreach ($_POST['docentes']['nombre'] as $index => $nombre) {
                $cargo = $_POST['docentes']['cargo'][$index] ?? '';
                if (!empty($nombre)) {
                    $stmtInsert->execute([$anexoId, trim($nombre), trim($cargo)]);
                }
            }
        }

        // 1. ELIMINAR ÁREAS EXISTENTES
        $stmtDelAreas = $pdo->prepare("DELETE FROM piar_anexo2_areas WHERE anexo2_id = ?");
        $stmtDelAreas->execute([$anexoId]);
        
        // 2. GUARDAR ÁREAS DINÁMICAS (NO OBLIGATORIAS)
        if (!empty($_POST['areas']['nombre'])) {
            foreach ($_POST['areas']['nombre'] as $index => $nombre) {
                $areaData = [
                    'anexo2_id' => $anexoId,
                    'area_nombre' => $nombre,
                    'objetivos' => $_POST['areas']['objetivos'][$index] ?? '',
                    'barreras' => $_POST['areas']['barreras'][$index] ?? '',
                    'ajustes' => $_POST['areas']['ajustes'][$index] ?? '',
                    'evaluacion' => $_POST['areas']['evaluacion'][$index] ?? '',
                    'es_obligatoria' => 0
                ];
                
                $stmtArea = $pdo->prepare("INSERT INTO piar_anexo2_areas 
                    (anexo2_id, area_nombre, objetivos, barreras, ajustes, evaluacion, es_obligatoria)
                    VALUES (:anexo2_id, :area_nombre, :objetivos, :barreras, :ajustes, :evaluacion, :es_obligatoria)");
                $stmtArea->execute($areaData);
            }
        }
        
        // 3. GUARDAR ÁREAS OBLIGATORIAS (OTRAS)
        if (!empty($_POST['areas_obligatorias']['nombre'])) {
            foreach ($_POST['areas_obligatorias']['nombre'] as $index => $nombre) {
                $areaData = [
                    'anexo2_id' => $anexoId,
                    'area_nombre' => $nombre,
                    'objetivos' => $_POST['areas_obligatorias']['objetivos'][$index] ?? '',
                    'barreras' => $_POST['areas_obligatorias']['barreras'][$index] ?? '',
                    'ajustes' => $_POST['areas_obligatorias']['ajustes'][$index] ?? '',
                    'evaluacion' => $_POST['areas_obligatorias']['evaluacion'][$index] ?? '',
                    'es_obligatoria' => 1
                ];
                
                $stmtArea = $pdo->prepare("INSERT INTO piar_anexo2_areas 
                    (anexo2_id, area_nombre, objetivos, barreras, ajustes, evaluacion, es_obligatoria)
                    VALUES (:anexo2_id, :area_nombre, :objetivos, :barreras, :ajustes, :evaluacion, :es_obligatoria)");
                $stmtArea->execute($areaData);
            }
        }

        // 4. PROCESAR RECOMENDACIONES
        $stmtDeleteRec = $pdo->prepare("DELETE FROM piar_anexo2_recomendaciones WHERE anexo2_id = ?");
        $stmtDeleteRec->execute([$anexoId]);

        $actores = [
            'FAMILIA, CUIDADORES O CON QUIENES VIVE',
            'DOCENTES',
            'DIRECTIVOS',
            'ADMINISTRATIVOS',
            'PARES (Sus compañeros)'
        ];

        $stmtInsertRec = $pdo->prepare("INSERT INTO piar_anexo2_recomendaciones 
            (anexo2_id, actor, acciones, estrategias) VALUES (?, ?, ?, ?)");

        foreach ($actores as $actor) {
            $acciones = $_POST['recomendaciones'][$actor]['acciones'] ?? '';
            $estrategias = $_POST['recomendaciones'][$actor]['estrategias'] ?? '';
            
            $stmtInsertRec->execute([
                $anexoId,
                $actor,
                trim($acciones),
                trim($estrategias)
            ]);
        }

        // 5. PROCESAR FIRMAS
        $stmtDeleteFirmas = $pdo->prepare("DELETE FROM piar_anexo2_firmas WHERE anexo2_id = ?");
        $stmtDeleteFirmas->execute([$anexoId]);

        // Firmas de docentes (dinámicas)
        if (!empty($_POST['firmas_docente']['nombre'])) {
            $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo2_firmas 
                (anexo2_id, nombre, area, tipo, orden) VALUES (?, ?, ?, 'docente', ?)");
            
            foreach ($_POST['firmas_docente']['nombre'] as $index => $nombre) {
                $area = $_POST['firmas_docente']['area'][$index] ?? '';
                if (!empty($nombre) || !empty($area)) {
                    $stmtInsert->execute([
                        $anexoId, 
                        trim($nombre),
                        trim($area),
                        $index + 1
                    ]);
                }
            }
        }

        // Firmas institucionales
        $firmasInstitucionales = [
            ['orientador', $_POST['firma_orientador'] ?? '', 'Orientador(a) Escolar'],
            ['coordinador', $_POST['firma_coordinador'] ?? '', 'Coordinador(a)'],
            ['rector', $_POST['firma_rector'] ?? '', 'Rector(a)']
        ];

        $stmtInsertInst = $pdo->prepare("INSERT INTO piar_anexo2_firmas 
            (anexo2_id, nombre, area, tipo, orden) VALUES (?, ?, ?, ?, ?)");

        foreach ($firmasInstitucionales as $index => $firma) {
            $ordenBase = !empty($_POST['firmas_docente']['nombre']) ? count($_POST['firmas_docente']['nombre']) : 0;
            $stmtInsertInst->execute([
                $anexoId, 
                trim($firma[1]),
                $firma[2],
                $firma[0],
                $ordenBase + $index + 1
            ]);
        }

        $pdo->commit();
        $_SESSION['exito'] = "Anexo 2 guardado correctamente";
        header("Location: " . BASE_URL . "sistema/modulos/piar/anexos/anexo2.php?id=$piarId");
        exit;
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error al guardar: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anexo 2 - Plan de Ajustes Razonables</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <main class="container py-4">
        <h1 class="mb-4">Anexo 2 - Plan de Ajustes Razonables</h1>
        
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-success"><?= $_SESSION['mensaje'] ?></div>
            <?php unset($_SESSION['mensaje']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <form method="post">
            <?php include VISTA_PIAR_DIR . 'anexo2_form.php'; ?>
            
 <div class="d-flex justify-content-between mt-4">
    <?php
    // Determinar la URL de retorno según el rol
    $url_volver = '';
    switch ($_SESSION['usuario_rol']) {
        case 'superusuario':
        case 'admin':
            $url_volver = BASE_URL . 'sistema/modulos/piar/anexos/editar.php?id=' . $piarId;
            break;
        case 'docente':
            $url_volver = BASE_URL . 'sistema/roles/docente/piar/ver.php?id=' . $piarId;
            break;
        case 'director_grado':
            $url_volver = BASE_URL . 'sistema/roles/director_grado/piar/ver.php?id=' . $piarId;
            break;
        default:
            $url_volver = BASE_URL . 'sistema/modulos/dashboard/';
    }
    ?>
    
    <a href="<?= $url_volver ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1"></i> Guardar
    </button>
</div>
        </form>
    </main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Función para docentes que elaboran (nuevo ID)
document.getElementById('add-elaborante').addEventListener('click', function() {
    const container = document.getElementById('elaboran-container');
    const newRow = document.createElement('div');
    newRow.className = 'row g-3 docente-row mb-2';
    newRow.innerHTML = `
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
    `;
    container.appendChild(newRow);
});

// Función para agregar nuevas áreas (filas en la tabla)
document.getElementById('add-area').addEventListener('click', function() {
    const tbody = document.querySelector('#areas-container');
    const newRow = document.createElement('tr');
    newRow.className = 'area-row';
    newRow.innerHTML = `
        <td>
            <textarea class="form-control form-control-sm" rows="2"
                      name="areas[nombre][]" placeholder="Ej: Matemáticas" required></textarea>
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
    `;
    
    // Insertar antes de las filas de "Otras"
    const otrasRows = document.querySelectorAll('.otras-row');
    if (otrasRows.length > 0) {
        tbody.insertBefore(newRow, otrasRows[0]);
    } else {
        tbody.appendChild(newRow);
    }
});

// Eliminar área (usando delegación de eventos)
document.getElementById('areas-container').addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-area') || e.target.closest('.remove-area')) {
        const row = e.target.closest('tr');
        if (row && row.classList.contains('area-row')) {
            // Solo eliminar si no es la última fila de área dinámica
            const allAreaRows = document.querySelectorAll('.area-row');
            if (allAreaRows.length > 1) {
                row.remove();
            } else {
                // Si es la última, limpiar los campos pero mantener la fila
                const inputs = row.querySelectorAll('input, textarea');
                inputs.forEach(input => input.value = '');
            }
        }
    }
});

// Eliminar docentes que elaboran
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('remove-elaborante')) {
        e.target.closest('.docente-row').remove();
    }
});

// Función para firmas de docentes
document.addEventListener('DOMContentLoaded', function() {
    const container = document.getElementById('docentes-container');
    
    // Agregar docente
    document.getElementById('add-docente').addEventListener('click', function() {
        const newRow = document.createElement('div');
        newRow.className = 'row g-3 mb-3 docente-firma';
        newRow.innerHTML = `
            <div class="col-md-5">
                <input type="text" class="form-control" 
                       name="firmas_docente[nombre][]" placeholder="Nombre y firma">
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
        `;
        container.appendChild(newRow);
    });

    // Eliminar docente (delegación de eventos)
    container.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-docente') || e.target.closest('.remove-docente')) {
            const row = e.target.closest('.docente-firma');
            const allRows = container.querySelectorAll('.docente-firma');
            
            if (allRows.length > 1) {
                row.remove();
            } else {
                // Limpiar campos si es el último
                const inputs = row.querySelectorAll('input');
                inputs.forEach(input => input.value = '');
            }
        }
    });
});

// Función para sincronizar docentes automáticamente
document.getElementById('sincronizar-docentes').addEventListener('click', function() {
    const docentesElaboran = [];
    
    // Obtener todos los docentes de la sección "Docentes que elaboran"
    document.querySelectorAll('#elaboran-container .docente-row').forEach(row => {
        const nombreInput = row.querySelector('input[name="docentes[nombre][]"]');
        const cargoInput = row.querySelector('input[name="docentes[cargo][]"]');
        
        if (nombreInput.value.trim() || cargoInput.value.trim()) {
            docentesElaboran.push({
                nombre: nombreInput.value.trim(),
                cargo: cargoInput.value.trim()
            });
        }
    });
    
    // Limpiar la sección de firmas de docentes
    const docentesContainer = document.getElementById('docentes-container');
    docentesContainer.innerHTML = '';
    
    // Agregar los docentes sincronizados
    docentesElaboran.forEach((docente, index) => {
        const newRow = document.createElement('div');
        newRow.className = 'row g-3 mb-3 docente-firma';
        newRow.innerHTML = `
            <div class="col-md-5">
                <input type="text" class="form-control" 
                       name="firmas_docente[nombre][]" 
                       value="${docente.nombre}" 
                       placeholder="Nombre y firma">
            </div>
            <div class="col-md-5">
                <input type="text" class="form-control" 
                       name="firmas_docente[area][]" 
                       value="${docente.cargo}" 
                       placeholder="Área">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm remove-docente">
                    <i class="bi bi-trash"></i> Eliminar
                </button>
            </div>
        `;
        docentesContainer.appendChild(newRow);
    });
    
    // Si no hay docentes, agregar una fila vacía
    if (docentesElaboran.length === 0) {
        const emptyRow = document.createElement('div');
        emptyRow.className = 'row g-3 mb-3 docente-firma';
        emptyRow.innerHTML = `
            <div class="col-md-5">
                <input type="text" class="form-control" 
                       name="firmas_docente[nombre][]" placeholder="Nombre y firma">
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
        `;
        docentesContainer.appendChild(emptyRow);
    }
    
    // Mostrar mensaje de éxito
    alert('Docentes sincronizados correctamente');
});

// También puedes agregar sincronización automática al guardar
document.querySelector('form').addEventListener('submit', function(e) {
    // Opcional: Validar que las secciones estén sincronizadas
    const elaboranCount = document.querySelectorAll('#elaboran-container .docente-row').length;
    const firmasCount = document.querySelectorAll('#docentes-container .docente-firma').length;
    
    if (elaboranCount !== firmasCount) {
        if (!confirm('Las secciones de docentes no están sincronizadas. ¿Desea continuar de todos modos?')) {
            e.preventDefault();
        }
    }
});
</script>
</body>
</html>