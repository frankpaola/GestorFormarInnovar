<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol('superusuario');

$atencionId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Obtener datos de la atención
$atencion = [];
$asistentes = [];
$firmas = [];

if ($atencionId > 0) {
    $stmt = $pdo->prepare("
        SELECT ap.*, e.nombres, e.apellidos 
        FROM atenciones_padres ap
        JOIN estudiantes e ON ap.estudiante_documento = e.documento
        WHERE ap.id = ?
    ");
    
    $stmt->execute([$atencionId]);
    $atencion = $stmt->fetch();

    if (!$atencion) {
        $_SESSION['error'] = "Atención no encontrada";
        header('Location: ' . BASE_URL . 'sistema/modulos/piar/citaciones_padres/atencion_padres.php');
        exit;
    }

    $stmtAsistentes = $pdo->prepare("SELECT * FROM atenciones_padres_asistentes WHERE atencion_id = ?");
    $stmtAsistentes->execute([$atencionId]);
    $asistentes = $stmtAsistentes->fetchAll();
    $stmtFirmas = $pdo->prepare("SELECT * FROM atenciones_padres_firmas WHERE atencion_id = ?");
    $stmtFirmas->execute([$atencionId]);
    $firmas = $stmtFirmas->fetchAll();
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Actualizar datos principales (todos los campos son opcionales)
        $stmt = $pdo->prepare("
            UPDATE atenciones_padres SET
            fecha = ?,
            hora = ?,
            grado = ?,
            motivo = ?,
            descripcion_motivo = ?,
            descripcion = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $_POST['fecha'] ?? null,
            $_POST['hora'] ?? null,
            $_POST['grado'] ?? null,
            $_POST['motivo'] ?? null,
            $_POST['descripcion_motivo'] ?? null,
            $_POST['descripcion'] ?? null,
            $atencionId
        ]);

        // Manejar asistentes (opcional)
        $pdo->prepare("DELETE FROM atenciones_padres_asistentes WHERE atencion_id = ?")->execute([$atencionId]);
        
        if (!empty($_POST['asistentes']['nombre'])) {
            $stmtAsistentes = $pdo->prepare("
                INSERT INTO atenciones_padres_asistentes 
                (atencion_id, nombre, rol) 
                VALUES (?, ?, ?)
            ");
            
            foreach ($_POST['asistentes']['nombre'] as $index => $nombre) {
                if (!empty($nombre) || !empty($_POST['asistentes']['rol'][$index])) {
                    $stmtAsistentes->execute([
                        $atencionId,
                        $nombre ?? '',
                        $_POST['asistentes']['rol'][$index] ?? ''
                    ]);
                }
            }
        }

        // Manejar firmas (opcional)
        $pdo->prepare("DELETE FROM atenciones_padres_firmas WHERE atencion_id = ?")->execute([$atencionId]);
        
        if (!empty($_POST['firmas']['nombre'])) {
            $stmtFirmas = $pdo->prepare("
                INSERT INTO atenciones_padres_firmas 
                (atencion_id, nombre, rol, nuip) 
                VALUES (?, ?, ?, ?)
            ");
            
            foreach ($_POST['firmas']['nombre'] as $index => $nombre) {
                if (!empty($nombre) || !empty($_POST['firmas']['rol'][$index]) || !empty($_POST['firmas']['nuip'][$index])) {
                    $stmtFirmas->execute([
                        $atencionId,
                        $nombre ?? '',
                        $_POST['firmas']['rol'][$index] ?? '',
                        $_POST['firmas']['nuip'][$index] ?? ''
                    ]);
                }
            }
        }

        $pdo->commit();
        $_SESSION['mensaje'] = 'Atención actualizada correctamente';
        header("Location: atencion_padres_form.php?id=$atencionId");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
        header("Location: atencion_padres_form.php?id=$atencionId");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Formulario de Atención a Padres</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .card-header { background-color: #f8f9fa; }
        .btn-outline-danger { border-color: transparent; color: #dc3545; }
        .btn-outline-danger:hover { background-color: #dc3545; color: white; }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-success"><?= $_SESSION['mensaje']; unset($_SESSION['mensaje']); ?></div>
        <?php endif; ?>

        <div class="card shadow mb-4">
            <div class="card-header">
                <h4 class="mb-0">Formulario de Atención a Padres</h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <!-- Información básica -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Estudiante</label>
                            <input type="text" class="form-control" 
                                   value="<?= htmlspecialchars($atencion['nombres'] . ' ' . $atencion['apellidos'] ?? '') ?>" 
                                   readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Fecha</label>
                            <input type="date" class="form-control" name="fecha" 
                                   value="<?= htmlspecialchars($atencion['fecha'] ?? date('Y-m-d')) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Hora</label>
                            <input type="time" class="form-control" name="hora" step="60" 
                                value="<?= htmlspecialchars(isset($atencion['hora']) ? substr($atencion['hora'], 0, 5) : date('H:i')) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Grado</label>
                            <input type="text" class="form-control" name="grado" 
                                   value="<?= htmlspecialchars($atencion['grado'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Motivo</label>
                            <select class="form-select" name="motivo">
                                <option value="">Seleccionar...</option>
                                <option value="Convivencia" <?= ($atencion['motivo'] ?? '') == 'Convivencia' ? 'selected' : '' ?>>Convivencia</option>
                                <option value="Académico" <?= ($atencion['motivo'] ?? '') == 'Académico' ? 'selected' : '' ?>>Académico</option>
                                <option value="Orientación Escolar" <?= ($atencion['motivo'] ?? '') == 'Orientación Escolar' ? 'selected' : '' ?>>Orientación Escolar</option>
                                <option value="Administrativo" <?= ($atencion['motivo'] ?? '') == 'Administrativo' ? 'selected' : '' ?>>Administrativo</option>
                            </select>
                        </div>
                    </div>

                    <!-- Descripción del motivo -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Descripción del Motivo</h5>
                        </div>
                        <div class="card-body">
                            <textarea class="form-control" name="descripcion_motivo" rows="3"><?= htmlspecialchars($atencion['descripcion_motivo'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Asistentes -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Asistentes</h5>
                                <button type="button" id="addAsistente" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus"></i> Agregar
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="asistentesContainer">
                                <?php if (!empty($asistentes)): ?>
                                    <?php foreach ($asistentes as $asistente): ?>
                                        <div class="row g-3 mb-3 asistente-row">
                                            <div class="col-md-6">
                                                <input type="text" class="form-control" name="asistentes[nombre][]" 
                                                       value="<?= htmlspecialchars($asistente['nombre']) ?>" placeholder="Nombre completo">
                                            </div>
                                            <div class="col-md-5">
                                                <input type="text" class="form-control" name="asistentes[rol][]" 
                                                       value="<?= htmlspecialchars($asistente['rol']) ?>" placeholder="Rol en la institución">
                                            </div>
                                            <div class="col-md-1 d-flex align-items-center">
                                                <button type="button" class="btn btn-outline-danger remove-row">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="row g-3 mb-3 asistente-row">
                                        <div class="col-md-6">
                                            <input type="text" class="form-control" name="asistentes[nombre][]" placeholder="Nombre completo">
                                        </div>
                                        <div class="col-md-5">
                                            <input type="text" class="form-control" name="asistentes[rol][]" placeholder="Rol en la institución">
                                        </div>
                                        <div class="col-md-1 d-flex align-items-center">
                                            <button type="button" class="btn btn-outline-danger remove-row">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Descripción de la reunión -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Descripción de la Reunión</h5>
                        </div>
                        <div class="card-body">
                            <textarea class="form-control" name="descripcion" rows="6"><?= htmlspecialchars($atencion['descripcion'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- Firmas -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Firmas de Constancia</h5>
                                <button type="button" id="addFirma" class="btn btn-sm btn-primary">
                                    <i class="bi bi-plus"></i> Agregar
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="firmasContainer">
                                <?php if (!empty($firmas)): ?>
                                    <?php foreach ($firmas as $firma): ?>
                                        <div class="row g-3 mb-3 firma-row">
                                            <div class="col-md-4">
                                                <input type="text" class="form-control" name="firmas[nombre][]" 
                                                       value="<?= htmlspecialchars($firma['nombre']) ?>" placeholder="Nombre completo">
                                            </div>
                                            <div class="col-md-3">
                                                <input type="text" class="form-control" name="firmas[rol][]" 
                                                       value="<?= htmlspecialchars($firma['rol']) ?>" placeholder="Rol">
                                            </div>
                                            <div class="col-md-3">
                                                <input type="text" class="form-control" name="firmas[nuip][]" 
                                                       value="<?= htmlspecialchars($firma['nuip']) ?>" placeholder="NUIP">
                                            </div>
                                            <div class="col-md-2 d-flex align-items-center">
                                                <button type="button" class="btn btn-outline-danger remove-row">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="row g-3 mb-3 firma-row">
                                        <div class="col-md-4">
                                            <input type="text" class="form-control" name="firmas[nombre][]" placeholder="Nombre completo">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" class="form-control" name="firmas[rol][]" placeholder="Rol">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" class="form-control" name="firmas[nuip][]" placeholder="NUIP">
                                        </div>
                                        <div class="col-md-2 d-flex align-items-center">
                                            <button type="button" class="btn btn-outline-danger remove-row">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de acción -->
                    <div class="d-flex justify-content-between">
                         <a href="<?= BASE_URL ?>sistema/modulos/piar/atencion_padres/atencion_padres.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver al listado
                        </a>
                        <div>
                            <a href="<?= BASE_URL ?>sistema/modulos/piar/atencion_padres/generar_pdf_padres.php?id=<?= $atencionId ?>" class="btn btn-info">
                                <i class="bi bi-file-earmark-pdf"></i> Generar PDF
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Guardar Cambios
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Agregar asistente
    document.getElementById('addAsistente').addEventListener('click', function() {
        const container = document.getElementById('asistentesContainer');
        const newRow = document.createElement('div');
        newRow.className = 'row g-3 mb-3 asistente-row';
        newRow.innerHTML = `
            <div class="col-md-6">
                <input type="text" class="form-control" name="asistentes[nombre][]" placeholder="Nombre completo">
            </div>
            <div class="col-md-5">
                <input type="text" class="form-control" name="asistentes[rol][]" placeholder="Rol en la institución">
            </div>
            <div class="col-md-1 d-flex align-items-center">
                <button type="button" class="btn btn-outline-danger remove-row">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        container.appendChild(newRow);
    });

    // Agregar firma
    document.getElementById('addFirma').addEventListener('click', function() {
        const container = document.getElementById('firmasContainer');
        const newRow = document.createElement('div');
        newRow.className = 'row g-3 mb-3 firma-row';
        newRow.innerHTML = `
            <div class="col-md-4">
                <input type="text" class="form-control" name="firmas[nombre][]" placeholder="Nombre completo">
            </div>
            <div class="col-md-3">
                <input type="text" class="form-control" name="firmas[rol][]" placeholder="Rol">
            </div>
            <div class="col-md-3">
                <input type="text" class="form-control" name="firmas[nuip][]" placeholder="NUIP">
            </div>
            <div class="col-md-2 d-flex align-items-center">
                <button type="button" class="btn btn-outline-danger remove-row">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        container.appendChild(newRow);
    });

    // Eliminar filas
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-row') || e.target.closest('.remove-row')) {
            const row = e.target.closest('.asistente-row, .firma-row');
            if (row) {
                const container = row.parentElement;
                if (container.querySelectorAll('.asistente-row, .firma-row').length > 1) {
                    row.remove();
                } else {
                    const inputs = row.querySelectorAll('input');
                    inputs.forEach(input => input.value = '');
                }
            }
        }
    });
    </script>
</body>
</html>