<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if (!isset($_GET['id'])) {
    header('Location: ../piar.php');
    exit;
}

$piarId = $_GET['id'];

// Obtener información del PIAR
$stmt = $pdo->prepare("SELECT p.*, e.nombres, e.apellidos FROM piars p JOIN estudiantes e ON p.estudiante_documento = e.documento WHERE p.id = ?");
$stmt->execute([$piarId]);
$piar = $stmt->fetch();

if (!$piar) {
    $_SESSION['error'] = "PIAR no encontrado";
    header('Location: ../piar.php');
    exit;
}

// Verificar anexos existentes (nueva estructura)
$anexosExistentes = [];
$tablasAnexos = ['piar_anexo1', 'piar_anexo2', 'piar_anexo3'];

foreach ($tablasAnexos as $tabla) {
    $stmt = $pdo->prepare("SELECT 1 FROM $tabla WHERE piar_id = ? LIMIT 1");
    $stmt->execute([$piarId]);
    if ($stmt->fetch()) {
        $anexosExistentes[] = str_replace('piar_', '', $tabla);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Editar PIAR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .disabled-card {
            opacity: 0.6;
            pointer-events: none;
        }
        .disabled-btn {
            pointer-events: none;
            background-color: #6c757d;
            border-color: #6c757d;
        }
    </style>
</head>
<body>
    <?php include '../../../templates/navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Editar PIAR</h2>
            <a href="../../../roles/admin/piar/piar.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Volver
            </a>
        </div>
        
        <div class="card shadow mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <?= htmlspecialchars($piar['nombres'] . ' ' . $piar['apellidos']) ?>
                    - Bimestre <?= $piar['bimestre'] ?> de <?= $piar['año'] ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php 
                    // Definir qué anexos están disponibles según el bimestre
                    $anexosDisponibles = ['anexo2', 'anexo3']; // Siempre disponibles
                    if ($piar['bimestre'] == 1) {
                        array_unshift($anexosDisponibles, 'anexo1'); // Añadir anexo1 solo para bimestre 1
                    }
                    
                    foreach (['anexo1', 'anexo2', 'anexo3'] as $anexo): 
                        // Determinar si el anexo está disponible para este bimestre
                        $disponible = in_array($anexo, $anexosDisponibles) || in_array($anexo, $anexosExistentes);
                        $existe = in_array($anexo, $anexosExistentes);
                    ?>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 <?= !$disponible ? 'disabled-card' : '' ?>">
                            <div class="card-body text-center">
                                <h5 class="card-title"><?= strtoupper($anexo) ?></h5>
                                <p class="card-text">
                                    <?= $anexo == 'anexo1' ? 'Información general' : 
                                       ($anexo == 'anexo2' ? 'Plan de ajustes' : 'Acta de acuerdo') ?>
                                </p>
                                <?php if ($disponible): ?>
                                    <div class="d-grid gap-2">
                                        <a href="<?= $anexo ?>.php?id=<?= $piarId ?>" 
                                           class="btn btn-<?= $existe ? 'success' : 'primary' ?>">
                                            <?= $existe ? 'Editar' : 'Crear' ?>
                                        </a>
                                        <?php if ($existe): ?>
                                            <button onclick="confirmarEliminarAnexo('<?= $anexo ?>', <?= $piarId ?>)" 
                                                    class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash"></i> Eliminar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <button class="btn btn-secondary disabled-btn" disabled>
                                        No disponible
                                    </button>
                                    <small class="text-muted d-block mt-2">
                                        Solo para primer bimestre
                                    </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="text-center mt-4">
                    <a href="generar_pdf.php?id=<?= $piarId ?>" class="btn btn-lg btn-success" target="_blank">
                        <i class="bi bi-file-earmark-pdf"></i> Generar PDF Completo
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function confirmarEliminarAnexo(anexo, piarId) {
        if (confirm(`¿Está seguro de eliminar el ${anexo.toUpperCase()}?\n\nEsta acción no se puede deshacer.`)) {
            window.location.href = `eliminar_anexo.php?anexo=${anexo}&id=${piarId}`;
        }
    }
    </script>
</body>
</html>