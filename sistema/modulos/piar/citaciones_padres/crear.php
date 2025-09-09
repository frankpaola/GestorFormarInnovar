<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// Obtener estudiantes con PIARs existentes
$estudiantes = $pdo->query("
    SELECT DISTINCT e.documento, e.nombres, e.apellidos 
    FROM estudiantes e
    JOIN piars p ON e.documento = p.estudiante_documento
    ORDER BY e.nombres
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $documento = $_POST['documento'];
    $bimestre = $_POST['bimestre'];
    $año = $_POST['año'];
    
    try {
        // Obtener el PIAR correspondiente
        $stmtPiar = $pdo->prepare("
            SELECT id FROM piars 
            WHERE estudiante_documento = ? AND bimestre = ? AND año = ?
        ");
        $stmtPiar->execute([$documento, $bimestre, $año]);
        $piar = $stmtPiar->fetch();
        
        if (!$piar) {
            throw new Exception("No existe un PIAR para esta combinación");
        }
        
        // Verificar si ya existe una citación para este PIAR
        $stmtVerificar = $pdo->prepare("
            SELECT id FROM citaciones_padres 
            WHERE estudiante_documento = ? AND piar_id = ?
        ");
        $stmtVerificar->execute([$documento, $piar['id']]);
        
        if ($stmtVerificar->rowCount() > 0) {
            throw new Exception("Ya existe una citación para este estudiante en el bimestre $bimestre del año $año");
        }
        
        // Crear la citación básica con campos vacíos pero con fecha actual
        $stmt = $pdo->prepare("
            INSERT INTO citaciones_padres 
            (estudiante_documento, piar_id, ciudad, fecha, padre1_nombre, asunto, contenido, firmante_nombre, firmante_rol) 
            VALUES (?, ?, '', CURDATE(), '', '', '', '', '')
        ");
        $stmt->execute([$documento, $piar['id']]);
        $citacionId = $pdo->lastInsertId();
        
        $_SESSION['mensaje'] = 'Citación creada correctamente';
        header("Location: " . BASE_URL . "sistema/modulos/piar/vista/citacion_padres_form.php?id=$citacionId");
        exit;
    } catch (PDOException $e) {
        // Capturar error de duplicado
        if ($e->errorInfo[1] == 1062) {
            $_SESSION['error'] = 'Error: Ya existe una citación para este estudiante en el bimestre y año seleccionados';
        } else {
            $_SESSION['error'] = 'Error al crear la citación: ' . $e->getMessage();
        }
        header('Location: crear.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
        header('Location: crear.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Crear Nueva Citación</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Crear Nueva Citación</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger">
                                <?= $_SESSION['error'] ?>
                                <?php unset($_SESSION['error']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" id="formCitacion">
                            <div class="mb-3">
                                <label for="documento" class="form-label">Estudiante*</label>
                                <select class="form-select" id="documento" name="documento" required>
                                    <option value="">Seleccionar estudiante...</option>
                                    <?php foreach ($estudiantes as $est): ?>
                                        <option value="<?= $est['documento'] ?>">
                                            <?= htmlspecialchars($est['nombres'] . ' ' . $est['apellidos']) ?>
                                            (<?= $est['documento'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="año" class="form-label">Año*</label>
                                    <select class="form-select" id="año" name="año" required>
                                        <option value="">Seleccionar año...</option>
                                        <?php 
                                        $años = $pdo->query("SELECT DISTINCT año FROM piars ORDER BY año DESC")->fetchAll();
                                        foreach ($años as $a): ?>
                                            <option value="<?= $a['año'] ?>"><?= $a['año'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="bimestre" class="form-label">Bimestre*</label>
                                    <select class="form-select" id="bimestre" name="bimestre" required>
                                        <option value="">Seleccionar bimestre...</option>
                                        <option value="1">Bimestre 1</option>
                                        <option value="2">Bimestre 2</option>
                                        <option value="3">Bimestre 3</option>
                                        <option value="4">Bimestre 4</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-3">
                                <a href="<?= BASE_URL ?>sistema/modulos/piar/citaciones_padres/citaciones_padres.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Crear Citación</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $(document).ready(function() {
        // Verificar disponibilidad al cambiar cualquier campo
        $('#documento, #año, #bimestre').change(function() {
            const documento = $('#documento').val();
            const bimestre = $('#bimestre').val();
            const año = $('#año').val();
            
            if (documento && bimestre && año) {
                $.ajax({
                    url: 'verificar_citacion.php',
                    method: 'POST',
                    data: {
                        documento: documento,
                        bimestre: bimestre,
                        año: año
                    },
                    success: function(response) {
                        if (response.existe_piar) {
                            if (response.existe_citacion) {
                                alert('¡Atención! Ya existe una citación para este estudiante en el bimestre ' + 
                                      bimestre + ' del año ' + año);
                                $('button[type="submit"]').prop('disabled', true);
                            } else {
                                $('button[type="submit"]').prop('disabled', false);
                            }
                        } else {
                            alert('No existe un PIAR para esta combinación');
                            $('button[type="submit"]').prop('disabled', true);
                        }
                    }
                });
            }
        });
    });
    </script>
</body>
</html>