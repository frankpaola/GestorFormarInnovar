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

// Obtener datos del anexo 3
$stmtAnexo = $pdo->prepare("SELECT * FROM piar_anexo3 WHERE piar_id = ?");
$stmtAnexo->execute([$piarId]);
$anexo = $stmtAnexo->fetch() ?: [];

// Obtener docentes
$docentes = [];
if (!empty($anexo['id'])) {
    $stmtDocentes = $pdo->prepare("SELECT * FROM piar_anexo3_docentes WHERE anexo3_id = ?");
    $stmtDocentes->execute([$anexo['id']]);
    $docentes = $stmtDocentes->fetchAll();
}

// Obtener familiares
$familiares = [];
if (!empty($anexo['id'])) {
    $stmtFamiliares = $pdo->prepare("SELECT * FROM piar_anexo3_familiares WHERE anexo3_id = ?");
    $stmtFamiliares->execute([$anexo['id']]);
    $familiares = $stmtFamiliares->fetchAll();
}

// Obtener actividades
$actividades = [];
if (!empty($anexo['id'])) {
    $stmtActividades = $pdo->prepare("SELECT * FROM piar_anexo3_actividades WHERE anexo3_id = ? ORDER BY id");
    $stmtActividades->execute([$anexo['id']]);
    $actividades = $stmtActividades->fetchAll();
}

// Obtener firmas
$firmas = [
    'estudiante' => [],
    'acudiente' => [],
    'docente' => [],
    'directivo' => []
];
if (!empty($anexo['id'])) {
    $stmtFirmas = $pdo->prepare("SELECT * FROM piar_anexo3_firmas WHERE anexo3_id = ? ORDER BY orden");
    $stmtFirmas->execute([$anexo['id']]);
    while ($firma = $stmtFirmas->fetch()) {
        $firmas[$firma['rol']][] = $firma;
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Datos principales del Anexo 3
        $datosAnexo = [
            'piar_id' => $piarId,
            'fecha' => $_POST['fecha'] ?? date('Y-m-d'),
            'institucion_educativa' => $_POST['institucion_educativa'] ?? '',
            'sede' => $_POST['sede'] ?? '',
            'compromisos_aula' => $_POST['compromisos_aula'] ?? '',
            'edad_estudiante' => $_POST['edad_estudiante'] ?? '',
            'grado_estudiante' => $_POST['grado_estudiante'] ?? ''
        ];

        if ($anexo) {
            // Actualizar registro existente
            $sql = "UPDATE piar_anexo3 SET 
                    fecha = :fecha,
                    institucion_educativa = :institucion_educativa,
                    sede = :sede,
                    compromisos_aula = :compromisos_aula,
                    edad_estudiante = :edad_estudiante,
                    grado_estudiante = :grado_estudiante
                    WHERE piar_id = :piar_id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($datosAnexo);
            $anexoId = $anexo['id'];
        } else {
            // Insertar nuevo registro
            $sql = "INSERT INTO piar_anexo3 (
                    piar_id, fecha, institucion_educativa,
                    sede, compromisos_aula, edad_estudiante, grado_estudiante
                    ) VALUES (
                    :piar_id, :fecha, :institucion_educativa,
                    :sede, :compromisos_aula, :edad_estudiante, :grado_estudiante
                    )";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($datosAnexo);
            $anexoId = $pdo->lastInsertId();
        }

        // Eliminar e insertar docentes
        $stmtDelete = $pdo->prepare("DELETE FROM piar_anexo3_docentes WHERE anexo3_id = ?");
        $stmtDelete->execute([$anexoId]);
        
        if (!empty($_POST['docentes']['nombre'])) {
            $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_docentes (anexo3_id, nombre, cargo) VALUES (?, ?, ?)");
            
            foreach ($_POST['docentes']['nombre'] as $index => $nombre) {
                $cargo = $_POST['docentes']['cargo'][$index] ?? '';
                if (!empty($nombre)) {
                    $stmtInsert->execute([$anexoId, trim($nombre), trim($cargo)]);
                }
            }
        }

        // Eliminar e insertar familiares
        $stmtDelete = $pdo->prepare("DELETE FROM piar_anexo3_familiares WHERE anexo3_id = ?");
        $stmtDelete->execute([$anexoId]);
        
        if (!empty($_POST['familiares']['nombre'])) {
            $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_familiares (anexo3_id, nombre, parentesco) VALUES (?, ?, ?)");
            
            foreach ($_POST['familiares']['nombre'] as $index => $nombre) {
                $parentesco = $_POST['familiares']['parentesco'][$index] ?? '';
                if (!empty($nombre)) {
                    $stmtInsert->execute([$anexoId, trim($nombre), trim($parentesco)]);
                }
            }
        }

        // Eliminar e insertar actividades
        $stmtDelete = $pdo->prepare("DELETE FROM piar_anexo3_actividades WHERE anexo3_id = ?");
        $stmtDelete->execute([$anexoId]);
        
        if (!empty($_POST['actividades']['nombre'])) {
            $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_actividades (anexo3_id, nombre_actividad, descripcion, frecuencia) VALUES (?, ?, ?, ?)");
            
            foreach ($_POST['actividades']['nombre'] as $index => $nombre) {
                $descripcion = $_POST['actividades']['descripcion'][$index] ?? '';
                $frecuencia = $_POST['actividades']['frecuencia'][$index] ?? '';
                if (!empty($nombre)) {
                    $stmtInsert->execute([$anexoId, trim($nombre), trim($descripcion), $frecuencia]);
                }
            }
        }

        // Eliminar e insertar firmas
$stmtDelete = $pdo->prepare("DELETE FROM piar_anexo3_firmas WHERE anexo3_id = ?");
$stmtDelete->execute([$anexoId]);

// Firmas del estudiante
if (!empty($_POST['firma_estudiante'])) {
    $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_firmas (anexo3_id, nombre, rol, orden) VALUES (?, ?, 'estudiante', 1)");
    $stmtInsert->execute([$anexoId, trim($_POST['firma_estudiante'])]);
}

// Firmas de acudientes (2 fijos)
if (!empty($_POST['firma_acudiente'])) {
    foreach ($_POST['firma_acudiente'] as $index => $nombre) {
        if (!empty($nombre) && $index < 2) {
            $parentesco = $_POST['parentesco_acudiente'][$index] ?? '';
            $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_firmas (anexo3_id, nombre, rol, parentesco, orden) VALUES (?, ?, 'acudiente', ?, ?)");
            $stmtInsert->execute([$anexoId, trim($nombre), trim($parentesco), $index + 1]);
        }
    }
}

// Firmas de docentes (dinámicas con área)
if (!empty($_POST['firmas_docente']['nombre'])) {
    foreach ($_POST['firmas_docente']['nombre'] as $index => $nombre) {
        if (!empty($nombre)) {
            $area = $_POST['firmas_docente']['area'][$index] ?? '';
            $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_firmas (anexo3_id, nombre, rol, area, orden) VALUES (?, ?, 'docente', ?, ?)");
            $stmtInsert->execute([$anexoId, trim($nombre), trim($area), $index + 1]);
        }
    }
}

// Firmas institucionales (fijas)
if (!empty($_POST['firma_orientador'])) {
    $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_firmas (anexo3_id, nombre, rol, area, orden) VALUES (?, ?, 'orientador', ?, 1)");
    $stmtInsert->execute([$anexoId, trim($_POST['firma_orientador']), 'Orientador(a) Escolar']);
}

if (!empty($_POST['firma_coordinador'])) {
    $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_firmas (anexo3_id, nombre, rol, area, orden) VALUES (?, ?, 'coordinador', ?, 1)");
    $stmtInsert->execute([$anexoId, trim($_POST['firma_coordinador']), 'Coordinador(a)']);
}

if (!empty($_POST['firma_rector'])) {
    $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo3_firmas (anexo3_id, nombre, rol, area, orden) VALUES (?, ?, 'rector', ?, 1)");
    $stmtInsert->execute([$anexoId, trim($_POST['firma_rector']), 'Rector(a)']);
}

        $pdo->commit();
        $_SESSION['mensaje'] = "Anexo 3 guardado correctamente";
        header("Location: anexo3.php?id=$piarId");
        exit;
    } catch (PDOException $e) {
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
    <title>Acta de Acuerdo - Anexo 3 PIAR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <main class="container py-4">
        <h1 class="mb-4">Acta de Acuerdo - Anexo 3 PIAR</h1>
        
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-success"><?= $_SESSION['mensaje'] ?></div>
            <?php unset($_SESSION['mensaje']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <form method="post">
            <?php include VISTA_PIAR_DIR . 'anexo3_form.php'; ?>
            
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
// Función para docentes que elaboran
document.getElementById('add-docente').addEventListener('click', function() {
    const container = document.getElementById('docentes-container');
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
            <button type="button" class="btn btn-danger btn-sm remove-docente">
                <i class="bi bi-trash"></i> Eliminar
            </button>
        </div>
    `;
    container.appendChild(newRow);
});

// Función para actividades
document.getElementById('add-actividad').addEventListener('click', function() {
    const container = document.getElementById('actividades-container');
    const newRow = document.createElement('tr');
    newRow.className = 'actividad-row';
    newRow.innerHTML = `
        <td>
            <textarea class="form-control form-control-sm" rows="2"
                      name="actividades[nombre][]" placeholder="Nombre de la actividad" required></textarea>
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
    `;
    container.appendChild(newRow);
});

// Función para firmas de docentes
document.getElementById('add-firma-docente').addEventListener('click', function() {
    const container = document.getElementById('firmas-docentes-container');
    const newRow = document.createElement('div');
    newRow.className = 'row g-3 mb-2 firma-docente-row';
    newRow.innerHTML = `
        <div class="col-md-5">
            <input type="text" class="form-control" 
                   name="firmas_docente[nombre][]" placeholder="Nombre" required>
        </div>
        <div class="col-md-5">
            <input type="text" class="form-control" 
                   name="firmas_docente[area][]" placeholder="Área">
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-danger btn-sm remove-firma-docente">
                <i class="bi bi-trash"></i>
            </button>
        </div>
    `;
    container.appendChild(newRow);
});

// Manejo de todos los botones de eliminar (delegación de eventos)
document.addEventListener('click', function(e) {
    // Para docentes que elaboran
    if (e.target.classList.contains('remove-docente') || e.target.closest('.remove-docente')) {
        const row = e.target.closest('.docente-row');
        if (row) row.remove();
    }
    
    // Para actividades
    if (e.target.classList.contains('remove-actividad') || e.target.closest('.remove-actividad')) {
        const row = e.target.closest('.actividad-row');
        if (row) row.remove();
    }
    
    // Para firmas de docentes
    if (e.target.classList.contains('remove-firma-docente') || e.target.closest('.remove-firma-docente')) {
        const row = e.target.closest('.firma-docente-row');
        if (row) row.remove();
    }
});

// Función para sincronizar docentes automáticamente
document.getElementById('sincronizar-docentes').addEventListener('click', function() {
    const docentesElaboran = [];
    
    // Obtener todos los docentes de la sección "Nombres equipo directivos y de docentes"
    document.querySelectorAll('#docentes-container .docente-row').forEach(row => {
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
    const firmasDocentesContainer = document.getElementById('firmas-docentes-container');
    firmasDocentesContainer.innerHTML = '';
    
    // Agregar los docentes sincronizados
    docentesElaboran.forEach((docente, index) => {
        const newRow = document.createElement('div');
        newRow.className = 'row g-3 mb-2 firma-docente-row';
        newRow.innerHTML = `
            <div class="col-md-5">
                <input type="text" class="form-control" 
                       name="firmas_docente[nombre][]" 
                       value="${docente.nombre}" 
                       placeholder="Nombre">
            </div>
            <div class="col-md-5">
                <input type="text" class="form-control" 
                       name="firmas_docente[area][]" 
                       value="${docente.cargo}" 
                       placeholder="Área">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm remove-firma-docente">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        firmasDocentesContainer.appendChild(newRow);
    });
    
    // Si no hay docentes, agregar una fila vacía
    if (docentesElaboran.length === 0) {
        const emptyRow = document.createElement('div');
        emptyRow.className = 'row g-3 mb-2 firma-docente-row';
        emptyRow.innerHTML = `
            <div class="col-md-5">
                <input type="text" class="form-control" 
                       name="firmas_docente[nombre][]" placeholder="Nombre">
            </div>
            <div class="col-md-5">
                <input type="text" class="form-control" 
                       name="firmas_docente[area][]" placeholder="Área">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm remove-firma-docente">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        firmasDocentesContainer.appendChild(emptyRow);
    }
    
    // Mostrar mensaje de éxito
    alert('Docentes sincronizados correctamente');
});

// También actualiza el manejo de eventos para los botones de eliminar de firmas
document.addEventListener('click', function(e) {
    // Para firmas de docentes (nuevo selector)
    if (e.target.classList.contains('remove-firma-docente') || e.target.closest('.remove-firma-docente')) {
        const row = e.target.closest('.firma-docente-row');
        if (row) row.remove();
    }
});
</script>
</body>
</html>