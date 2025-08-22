<?php
// Detectar si estamos en local (XAMPP) o producción
$es_local = (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) || 
            (strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false);

if ($es_local) {
    // XAMPP - Local
    define('BASE_URL', '/GestorFormarInnovar/');
    define('BASE_DIR', $_SERVER['DOCUMENT_ROOT'] . '/GestorFormarInnovar/');
} else {
    // Producción (cPanel)
    define('BASE_URL', '/');
    define('BASE_DIR', $_SERVER['DOCUMENT_ROOT'] . '/');
}

// Definir rutas importantes (ARCHIVOS - server side)
define('CORE_DIR', BASE_DIR . 'sistema/core/');
define('TEMPLATES_DIR', BASE_DIR . 'sistema/templates/');
define('VISTA_PIAR_DIR', BASE_DIR . 'sistema/modulos/piar/vista/');
define('ANEXOS_DIR', BASE_DIR . 'sistema/modulos/piar/anexos/');

// Definir URLs importantes (NAVEGADOR - client side)
define('ASSETS_URL', BASE_URL . 'assets/');
define('ANEXOS_URL', BASE_URL . 'sistema/modulos/piar/anexos/');
define('ROLES_URL', BASE_URL . 'sistema/roles/');
define('PIAR_URL', BASE_URL . 'sistema/roles/admin/piar/');

// Función para debug de rutas
function debug_ruta($ruta) {
    if (file_exists($ruta)) {
        return "✓ " . $ruta;
    } else {
        return "✗ " . $ruta . " (NO EXISTE)";
    }
}
?>