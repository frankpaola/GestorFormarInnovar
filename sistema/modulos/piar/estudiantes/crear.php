<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
require_once '../../../core/sedes.php'; // ← NUEVO: Incluir funciones de sede
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

// ← NUEVO: Obtener sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Registrar Nuevo Estudiante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../../../templates/navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Registro Rápido de Estudiante</h5>
                        <?php if ($sede_usuario !== 'Todas'): ?>
                            <small class="opacity-75">Sede: <?= $sede_usuario ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="guardar.php">
                            <input type="hidden" name="redirigir_a_piar" value="1">
                            
                            <div class="mb-3">
                                <label for="documento" class="form-label">Documento de Identidad*</label>
                                <input type="text" class="form-control" id="documento" name="documento" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="tipo_documento" class="form-label">Tipo de Documento*</label>
                                <select class="form-select" id="tipo_documento" name="tipo_documento" required>
                                    <option value="TI">Tarjeta de Identidad</option>
                                    <option value="CC">Cédula de Ciudadanía</option>
                                    <option value="RC">Registro Civil</option>
                                    <option value="otro">Otro</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="nombres" class="form-label">Nombres*</label>
                                <input type="text" class="form-control" id="nombres" name="nombres" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="apellidos" class="form-label">Apellidos*</label>
                                <input type="text" class="form-control" id="apellidos" name="apellidos" required>
                            </div>
                            
                            <!-- ← NUEVO: Campo de sede -->
                            <div class="mb-3">
                                <label for="sede" class="form-label">Sede*</label>
                                <select class="form-select" id="sede" name="sede" required>
                                    <?php if ($sede_usuario === 'Todas'): ?>
                                        <option value="">Seleccionar sede...</option>
                                        <option value="Fusagasugá">Fusagasugá</option>
                                        <option value="Girardot">Girardot</option>
                                    <?php else: ?>
                                        <!-- Si el usuario tiene sede específica, se asigna automáticamente -->
                                        <option value="<?= $sede_usuario ?>"><?= $sede_usuario ?></option>
                                    <?php endif; ?>
                                </select>
                                <?php if ($sede_usuario !== 'Todas'): ?>
                                    <div class="form-text">El estudiante se asignará automáticamente a su sede: <?= $sede_usuario ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="../anexos/crear.php" class="btn btn-secondary">Cancelar</a>
                                <button type="submit" class="btn btn-primary">Registrar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // ← NUEVO: Si el usuario no puede elegir sede, deshabilitar el campo
    document.addEventListener('DOMContentLoaded', function() {
        const sedeSelect = document.getElementById('sede');
        const sedeUsuario = '<?= $sede_usuario ?>';
        
        if (sedeUsuario !== 'Todas' && sedeSelect.options.length === 1) {
            sedeSelect.disabled = true;
        }
    });
    </script>
</body>
</html>