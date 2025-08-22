<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/piarApp/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/piarApp/includes/db.php';
verificarRol('docente');

$piarId = intval($_GET['id'] ?? 0);

// Obtener datos PIAR (igual que en superusuario)
$stmt = $pdo->prepare("SELECT p.*, e.* FROM piars p JOIN estudiantes e ON p.estudiante_documento = e.documento WHERE p.id = ?");
$stmt->execute([$piarId]);
$piar = $stmt->fetch();

if (!$piar) {
    $_SESSION['error'] = "PIAR no encontrado";
    header('Location: ver.php');
    exit;
}

// Obtener datos del anexo 1 (igual estructura que superusuario)
$stmtAnexo = $pdo->prepare("SELECT * FROM piar_anexo1 WHERE piar_id = ?");
$stmtAnexo->execute([$piarId]);
$anexo = $stmtAnexo->fetch() ?: [];

// Obtener firmas (igual que superusuario)
$firmasDocentes = [];
$firmaRector = ['nombre' => '', 'area' => 'Rector(a)'];
$firmaCoordinador = ['nombre' => '', 'area' => 'Coordinador(a)'];
$firmaOrientador = ['nombre' => '', 'area' => 'Orientador(a) Escolar'];

if (!empty($anexo['id'])) {
    $stmtFirmas = $pdo->prepare("SELECT * FROM piar_anexo1_firmas WHERE anexo1_id = ?");
    $stmtFirmas->execute([$anexo['id']]);
    
    while ($firma = $stmtFirmas->fetch()) {
        switch ($firma['tipo']) {
            case 'docente': $firmasDocentes[] = $firma; break;
            case 'rector': $firmaRector = $firma; break;
            case 'coordinador': $firmaCoordinador = $firma; break;
            case 'orientador': $firmaOrientador = $firma; break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anexo 1 - Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/piarApp/assets/css/styles.css">
    <style>
        .form-control-plaintext {
            padding: 0.375rem 0;
            margin-bottom: 0;
            background-color: transparent;
            border: solid transparent;
            border-width: 1px 0;
        }
        .data-group {
            margin-bottom: 1rem;
            padding: 0.5rem;
            border-bottom: 1px solid #dee2e6;
        }
        .data-label {
            font-weight: 600;
            color: #495057;
        }
    </style>
</head>
<body>
    <?php include $_SERVER['DOCUMENT_ROOT'].'/piarApp/includes/navbar_docente.php'; ?>
    
    <main class="container py-4">
        <h1 class="mb-4">Anexo 1 - Información del Estudiante</h1>
        
        <?php if (empty($anexo)): ?>
            <div class="alert alert-warning">El Anexo 1 no ha sido diligenciado aún.</div>
        <?php else: ?>
            <!-- Mostrar datos en modo lectura -->
            <div class="card">
                <div class="card-body">
                    <?php 
                    // Incluir formulario pero en modo solo lectura
                    $modoLectura = true;
                    include $_SERVER['DOCUMENT_ROOT'].'/piarApp/includes/anexo1_form.php'; 
                    ?>
                </div>
            </div>
        <?php endif; ?>
        
        <div class="mt-3">
            <a href="ver.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>