<?php
require_once '../../core/auth.php';
require_once '../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia','secretaria']);

// Obtener lista de usuarios CON SEDE
$stmt = $pdo->prepare("SELECT id, username, nombre_completo, email, telefono, rol, sede FROM usuarios ORDER BY creado_en DESC");
$stmt->execute();
$usuarios = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Gestión de Usuarios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gestión de Usuarios</h2>
            <button type="button" class="btn btn-primary" onclick="mostrarModalNuevoUsuario()">
                <i class="bi bi-plus-lg"></i> Nuevo Usuario
            </button>
        </div>
        
        <div class="card shadow">
            <div class="card-body">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Usuario</th>
                            <th>Nombre Completo</th>
                            <th>Email</th>
                            <th>Teléfono</th>
                            <th>Rol</th>
                            <th>Sede</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td><?= $usuario['id'] ?></td>
                            <td><?= htmlspecialchars($usuario['username']) ?></td>
                            <td><?= htmlspecialchars($usuario['nombre_completo']) ?></td>
                            <td><?= htmlspecialchars($usuario['email'] ?? '') ?></td>
                            <td><?= htmlspecialchars($usuario['telefono'] ?? '') ?></td>
                            <td>
                                <span class="badge bg-<?= 
                                    $usuario['rol'] === 'superusuario' ? 'primary' : 
                                    ($usuario['rol'] === 'docente' ? 'success' :
                                    ($usuario['rol'] === 'director_grado' ? 'info' :
                                    ($usuario['rol'] === 'coordinador' ? 'warning' :
                                    ($usuario['rol'] === 'orientador' ? 'secondary' :
                                    ($usuario['rol'] === 'rectoria' ? 'danger' :
                                    ($usuario['rol'] === 'secretaria' ? 'secondary' : 'dark'))))))
                                ?>">
                                    <?= ucfirst(str_replace('_', ' ', $usuario['rol'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?= 
                                    $usuario['sede'] === 'Todas' ? 'primary' : 
                                    ($usuario['sede'] === 'Fusagasugá' ? 'success' : 'info')
                                ?>">
                                    <?= htmlspecialchars($usuario['sede']) ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm btn-warning" onclick="editarUsuario(<?= $usuario['id'] ?>)">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                <button class="btn btn-sm btn-danger" onclick="confirmarEliminar(<?= $usuario['id'] ?>)">
                                    <i class="bi bi-trash"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal para crear/editar usuario -->
    <div class="modal fade" id="modalUsuario" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalUsuarioTitulo">Crear Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formUsuario" method="POST" action="guardar_usuario.php">
                    <input type="hidden" id="usuario_id" name="usuario_id" value="">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Nombre de Usuario *</label>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nombre_completo" class="form-label">Nombre Completo *</label>
                                    <input type="text" class="form-control" id="nombre_completo" name="nombre_completo" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telefono" class="form-label">Teléfono *</label>
                                    <input type="tel" class="form-control" id="telefono" name="telefono" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="rol" class="form-label">Rol *</label>
                                    <select class="form-select" id="rol" name="rol" required onchange="actualizarOpcionesSede()">
                                        <option value="">Seleccionar rol...</option>
                                        <option value="superusuario">Superusuario</option>
                                        <option value="docente">Docente</option>
                                        <option value="director_grado">Director de Grado</option>
                                        <option value="coordinador">Coordinador</option>
                                        <option value="orientador">Orientador</option>
                                        <option value="rectoria">Rectoría</option>
                                        <option value="gerencia">Gerencia</option>
                                        <option value="secretaria">Secretaría</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="sede" class="form-label">Sede *</label>
                                    <select class="form-select" id="sede" name="sede" required>
                                        <option value="">Seleccionar sede...</option>
                                        <option value="Fusagasugá">Fusagasugá</option>
                                        <option value="Girardot">Girardot</option>
                                        <option value="Todas" id="opcion_todas" style="display:none;">Todas las sedes</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Contraseña *</label>
                                    <input type="password" class="form-control" id="password" name="password">
                                    <div class="form-text">Dejar en blanco para no cambiar (solo edición)</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Función para mostrar modal de nuevo usuario
    function mostrarModalNuevoUsuario() {
        // Resetear el formulario
        document.getElementById('formUsuario').reset();
        document.getElementById('usuario_id').value = '';
        document.getElementById('modalUsuarioTitulo').textContent = 'Crear Nuevo Usuario';
        
        // Mostrar el modal
        const modal = new bootstrap.Modal(document.getElementById('modalUsuario'));
        modal.show();
    }

    // Función para actualizar opciones de sede según el rol
    function actualizarOpcionesSede() {
        const rol = document.getElementById('rol').value;
        const opcionTodas = document.getElementById('opcion_todas');
        const sedeSelect = document.getElementById('sede');
        
        if (rol === 'superusuario' || rol === 'gerencia' || rol === 'secretaria') {
            opcionTodas.style.display = 'block';
        } else {
            opcionTodas.style.display = 'none';
            // Si estaba seleccionada "Todas", cambiar a Fusagasugá
            if (sedeSelect.value === 'Todas') {
                sedeSelect.value = 'Fusagasugá';
            }
        }
    }

    // Función para abrir modal de edición
    function editarUsuario(id) {
        fetch(`obtener_usuario.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                document.getElementById('usuario_id').value = data.id;
                document.getElementById('username').value = data.username;
                document.getElementById('nombre_completo').value = data.nombre_completo;
                document.getElementById('email').value = data.email || '';
                document.getElementById('telefono').value = data.telefono || '';
                document.getElementById('rol').value = data.rol;
                document.getElementById('sede').value = data.sede;
                document.getElementById('modalUsuarioTitulo').textContent = 'Editar Usuario';
                
                // Hacer el campo de contraseña opcional en edición
                document.getElementById('password').required = false;
                
                const modal = new bootstrap.Modal(document.getElementById('modalUsuario'));
                modal.show();
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar los datos del usuario');
            });
    }

    // Función para confirmar eliminación
    function confirmarEliminar(id) {
        if (confirm('¿Está seguro de eliminar este usuario?')) {
            window.location.href = `eliminar_usuario.php?id=${id}`;
        }
    }
    </script>
</body>
</html>