<?php if (!isset($no_navbar)): ?>
<?php
$paths_file = $_SERVER['DOCUMENT_ROOT'] . '/GestorFormarInnovar/sistema/config/paths.php';
if (file_exists($paths_file)) {
    require_once $paths_file;
} else {
    $alternate_paths = [
        $_SERVER['DOCUMENT_ROOT'] . '/sistema/config/paths.php',
        dirname(__FILE__) . '/../../../config/paths.php',
        '../../config/paths.php',
        '../config/paths.php'
    ];
    foreach ($alternate_paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            break;
        }
    }
}
?>

<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #2b2d42, #3f37c9); box-shadow: 0 2px 10px rgba(0,0,0,.1);">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand fw-bold fs-4" href="<?= BASE_URL ?>sistema/modulos/dashboard/admin.php">
            <i class="fas fa-lightbulb me-2"></i>Gestor Formar Innovar
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                
                <!-- Módulos -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="modulesDropdown" role="button">
                        <i class="fas fa-th-large me-1"></i>Módulos
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="modulesDropdown">
                        
                        <!-- Módulo PIAR -->
                        <li class="dropdown-submenu">
                            <a class="dropdown-item dropdown-toggle" href="<?= BASE_URL ?>sistema/modulos/piar/dashboard/admin/dashboard.php">
                                <i class="fas fa-tasks me-2"></i>Módulo PIAR
                            </a>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="<?= BASE_URL ?>sistema/roles/admin/piar/piar.php">
                                        <i class="fas fa-edit me-2"></i>Gestión PIAR
                                    </a>
                                </li>
                                <!-- Atención a Padres -->
                                <li class="dropdown-submenu">
                                    <a class="dropdown-item dropdown-toggle" href="#">
                                        <i class="fas fa-people-arrows me-2"></i>Atención a Padres
                                    </a>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="<?= BASE_URL ?>sistema/modulos/piar/citaciones_padres/citaciones_padres.php">
                                                <i class="fas fa-envelope-open-text me-2"></i>Citaciones
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="<?= BASE_URL ?>sistema/modulos/piar/atencion_padres/atencion_padres.php">
                                                <i class="fas fa-file-alt me-2"></i>Actas
                                            </a>
                                        </li>
                                    </ul>
                                </li>
                            </ul>
                        </li>

                        <!-- Tickets -->
                        <li>
                            <a class="dropdown-item disabled" href="#">
                                <i class="fas fa-ticket-alt me-2"></i>Módulo de Tickets
                                <span class="badge bg-secondary ms-2">Próximamente</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- Gestión (solo usuarios) -->
                <?php if ($_SESSION['usuario_rol'] === 'superusuario'): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="managementDropdown" role="button">
                        <i class="fas fa-cogs me-1"></i>Gestión
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="managementDropdown">
                        <li>
                            <a class="dropdown-item" href="<?= BASE_URL ?>sistema/roles/admin/gestion_usuarios/gestion_usuarios.php">
                                <i class="fas fa-users-cog me-2"></i>Gestión de Usuarios
                            </a>
                        </li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>

            <!-- Usuario -->
            <div class="d-flex align-items-center">
                <div class="navbar-text me-3 text-white">
                    <i class="fas fa-user-circle me-1"></i> <?= $_SESSION['usuario_nombre'] ?>
                    <span class="badge rounded-pill bg-<?= $_SESSION['usuario_rol'] === 'superusuario' ? 'primary' : 'success' ?> ms-2">
                        <?= ucfirst($_SESSION['usuario_rol']) ?>
                    </span>
                </div>
                <a class="btn btn-outline-light rounded-pill px-3" href="<?= BASE_URL ?>logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i> Salir
                </a>
            </div>
        </div>
    </div>
</nav>

<style>
/* Hover principal */
.nav-item.dropdown:hover > .dropdown-menu {
    display: block;
}

/* Submenús */
.dropdown-submenu {
    position: relative;
}
.dropdown-submenu > .dropdown-menu {
    top: 0;
    left: 100%;
    margin-left: .1rem;
    margin-right: .1rem;
    display: none;
}
.dropdown-submenu:hover > .dropdown-menu {
    display: block;
}

/* Estética */
.dropdown-menu {
    border-radius: 8px;
    box-shadow: 0 5px 15px rgba(0,0,0,.1);
}
.dropdown-item:hover {
    background-color: #4361ee;
    color: white;
}
</style>

<?php endif; ?>
