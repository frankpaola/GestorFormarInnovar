<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// Procesar formulario si se envió
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $documento = $_POST['documento'];
    $bimestre = $_POST['bimestre'];
    $anio = $_POST['anio'];
    
    // Validar si ya existe PIAR para este periodo
    $stmt = $pdo->prepare("SELECT id FROM piars WHERE estudiante_documento = ? AND bimestre = ? AND año = ?");
    $stmt->execute([$documento, $bimestre, $anio]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = "Ya existe un PIAR para este estudiante en el bimestre $bimestre del año $anio";
        header('Location: ../../../roles/admin/piar/piar.php');
        exit;
    }
    
    // Crear nuevo PIAR
    try {
        $stmt = $pdo->prepare("INSERT INTO piars (estudiante_documento, bimestre, año, creado_por) VALUES (?, ?, ?, ?)");
        $stmt->execute([$documento, $bimestre, $anio, $_SESSION['usuario_id']]);
        $piarId = $pdo->lastInsertId();
        
        $_SESSION['mensaje'] = "PIAR creado correctamente";
        header("Location: editar.php?id=$piarId");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error al crear el PIAR: " . $e->getMessage();
        header('Location: ../../../roles/admin/piar/piar.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Crear Nuevo PIAR</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../../../templates/navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Crear Nuevo PIAR</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="documento" class="form-label">Documento del Estudiante</label>
                                <select class="form-select" id="documento" name="documento" required>
                                    <option value="">Seleccionar estudiante...</option>
                                    <?php
                                    $stmt = $pdo->query("SELECT documento, nombres, apellidos FROM estudiantes ORDER BY nombres");
                                    while ($estudiante = $stmt->fetch()):
                                    ?>
                                        <option value="<?= $estudiante['documento'] ?>">
                                            <?= htmlspecialchars($estudiante['nombres'] . ' ' . $estudiante['apellidos']) ?> 
                                            (<?= $estudiante['documento'] ?>)
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <div class="form-text">
                                    Si el estudiante no está en la lista, <a href="../estudiantes/crear.php">regístrelo primero</a>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="bimestre" class="form-label">Bimestre</label>
                                    <select class="form-select" id="bimestre" name="bimestre" required>
                                        <option value="1">Bimestre 1</option>
                                        <option value="2">Bimestre 2</option>
                                        <option value="3">Bimestre 3</option>
                                        <option value="4">Bimestre 4</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="anio" class="form-label">Año</label>
                                    <input type="number" class="form-control" id="anio" name="anio" 
                                           min="<?= date('Y')-1 ?>" max="<?= date('Y')+1 ?>" 
                                           value="<?= date('Y') ?>" required>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="../../../roles/admin/piar/piar.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Crear PIAR</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>