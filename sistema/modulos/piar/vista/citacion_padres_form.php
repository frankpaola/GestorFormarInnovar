<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

verificarRol('superusuario');

$citacionId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Obtener datos de la citación
$citacion = [];
$piarInfo = [];

if ($citacionId > 0) {
    $stmt = $pdo->prepare("
        SELECT cp.*, e.nombres, e.apellidos, p.bimestre, p.año
        FROM citaciones_padres cp
        JOIN estudiantes e ON cp.estudiante_documento = e.documento
        JOIN piars p ON cp.piar_id = p.id
        WHERE cp.id = ?
    ");
    $stmt->execute([$citacionId]);
    $citacion = $stmt->fetch();

    if (!$citacion) {
        $_SESSION['error'] = "Citación no encontrada";
        header('Location: ' . BASE_URL . 'sistema/modulos/piar/citaciones_padres/citaciones_padres.php');
        exit;
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Actualizar datos principales (todos los campos son opcionales)
        $stmt = $pdo->prepare("
            UPDATE citaciones_padres SET
                ciudad = ?,
                fecha = ?,
                padre1_nombre = ?,
                padre2_nombre = ?,
                asunto = ?,
                contenido = ?,
                firmante_nombre = ?,
                firmante_rol = ?
            WHERE id = ?
        ");
        
        $stmt->execute([
            $_POST['ciudad'] ?? '',
            $_POST['fecha'] ?? '',
            $_POST['padre1_nombre'] ?? '',
            $_POST['padre2_nombre'] ?? '',
            $_POST['asunto'] ?? '',
            $_POST['contenido'] ?? '',
            $_POST['firmante_nombre'] ?? '',
            $_POST['firmante_rol'] ?? '',
            $citacionId
        ]);

        $pdo->commit();
        $_SESSION['mensaje'] = 'Citación actualizada correctamente';
        header("Location: " . BASE_URL . "sistema/modulos/piar/vista/citacion_padres_form.php?id=$citacionId");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = 'Error al guardar: ' . $e->getMessage();
        header("Location: " . BASE_URL . "sistema/modulos/piar/vista/citacion_padres_form.php?id=$citacionId");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $citacionId ? 'Editar' : 'Crear' ?> Citación a Padres</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                <h4 class="mb-0">Formulario de Citación a Padres</h4>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="id" value="<?= $citacionId ?>">
                    
                    <!-- Información básica -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Estudiante</label>
                            <input type="text" class="form-control" 
                                   value="<?= htmlspecialchars($citacion['nombres'] . ' ' . $citacion['apellidos'] ?? '') ?>" 
                                   readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Bimestre</label>
                            <input type="text" class="form-control" 
                                   value="<?= htmlspecialchars($citacion['bimestre'] ?? '') ?>" readonly>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Año</label>
                            <input type="text" class="form-control" 
                                   value="<?= htmlspecialchars($citacion['año'] ?? '') ?>" readonly>
                        </div>
                    </div>

                    <!-- Datos de la citación -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label class="form-label">Ciudad</label>
                            <input type="text" class="form-control" name="ciudad" 
                                   value="<?= htmlspecialchars($citacion['ciudad'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fecha</label>
                            <input type="date" class="form-control" name="fecha" 
                                   value="<?= htmlspecialchars($citacion['fecha'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- Acudientes -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Acudientes Citados</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Padre/Acudiente 1</label>
                                    <input type="text" class="form-control" name="padre1_nombre" 
                                           value="<?= htmlspecialchars($citacion['padre1_nombre'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Padre/Acudiente 2</label>
                                    <input type="text" class="form-control" name="padre2_nombre" 
                                           value="<?= htmlspecialchars($citacion['padre2_nombre'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Asunto y contenido -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Contenido de la Citación</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label">Asunto</label>
                                <input type="text" class="form-control" name="asunto" 
                                       value="<?= htmlspecialchars($citacion['asunto'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contenido</label>
                                <textarea class="form-control" name="contenido" rows="6"><?= 
                                    htmlspecialchars($citacion['contenido'] ?? '') 
                                ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Firmante -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Firmante</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nombre del Firmante</label>
                                    <input type="text" class="form-control" name="firmante_nombre" 
                                           value="<?= htmlspecialchars($citacion['firmante_nombre'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Rol/Cargo</label>
                                    <input type="text" class="form-control" name="firmante_rol" 
                                           value="<?= htmlspecialchars($citacion['firmante_rol'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de acción -->
                    <div class="d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>sistema/modulos/piar/citaciones_padres/citaciones_padres.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Volver al listado
                        </a>
                        <div>
                            <?php if ($citacionId > 0): ?>
                                <a href="<?= BASE_URL ?>sistema/modulos/piar/citaciones_padres/generar_pdf.php?id=<?= $citacionId ?>" class="btn btn-info">
                                    <i class="fas fa-file-pdf"></i> Generar PDF
                                </a>
                            <?php endif; ?>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar Cambios
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>