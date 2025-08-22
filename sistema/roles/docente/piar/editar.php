<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol('docente');

if (!isset($_GET['id'])) {
    header('Location: ver.php');
    exit;
}

$piarId = $_GET['id'];

// Obtener información del PIAR
$stmt = $pdo->prepare("
    SELECT p.*, e.nombres, e.apellidos 
    FROM piars p
    JOIN estudiantes e ON p.estudiante_documento = e.documento
    WHERE p.id = ?
");
$stmt->execute([$piarId]);
$piar = $stmt->fetch();

if (!$piar) {
    $_SESSION['error'] = "PIAR no encontrado";
    header('Location: ver.php');
    exit;
}

// Obtener anexos existentes (nueva estructura)
$anexosExistentes = [];
$tablasAnexos = ['piar_anexo1', 'piar_anexo2', 'piar_anexo3'];

foreach ($tablasAnexos as $tabla) {
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM $tabla WHERE piar_id = ? LIMIT 1");
        $stmt->execute([$piarId]);
        if ($stmt->fetch()) {
            $anexosExistentes[] = str_replace('piar_', '', $tabla);
        }
    } catch (PDOException $e) {
        // Ignora errores de tablas que no existan
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Editar PIAR - Docente</title>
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
        .view-btn {
            background-color: #17a2b8;
            border-color: #17a2b8;
        }
    </style>
</head>
<body>
    <?php include $_SERVER['DOCUMENT_ROOT'].'/piarApp/includes/navbar_docente.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Editar PIAR - Docente</h2>
            <a href="ver.php" class="btn btn-outline-secondary">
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
                    <!-- Anexo 1 - Solo visualización para docentes -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 <?= !in_array('anexo1', $anexosExistentes) ? 'disabled-card' : '' ?>">
                            <div class="card-body text-center">
                                <h5 class="card-title">ANEXO 1</h5>
                                <p class="card-text">Información general</p>
                                <?php if (in_array('anexo1', $anexosExistentes)): ?>
                                    <a href="anexo1.php?id=<?= $piarId ?>" class="btn btn-info view-btn">
                                        <i class="bi bi-eye"></i> Ver
                                    </a>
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
                    
                    <!-- Anexo 2 - Editar si existe -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title">ANEXO 2</h5>
                                <p class="card-text">Plan de ajustes</p>
                                <?php if (in_array('anexo2', $anexosExistentes)): ?>
                                    <a href="anexo2.php?id=<?= $piarId ?>" class="btn btn-success">
                                        <i class="bi bi-pencil"></i> Editar
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary disabled-btn" disabled>
                                        No disponible
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Anexo 3 - Editar si existe -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <h5 class="card-title">ANEXO 3</h5>
                                <p class="card-text">Acta de acuerdo</p>
                                <?php if (in_array('anexo3', $anexosExistentes)): ?>
                                    <a href="anexo3.php?id=<?= $piarId ?>" class="btn btn-success">
                                        <i class="bi bi-pencil"></i> Editar
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary disabled-btn" disabled>
                                        No disponible
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                

            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>