<?php
// sistema/core/auth.php
session_start();

// Función para cargar paths.php de forma compatible
function cargarConfiguracionPaths() {
    $rutas_posibles = [
        dirname(__DIR__) . '/config/paths.php',
        $_SERVER['DOCUMENT_ROOT'] . '/GestorFormarInnovar/sistema/config/paths.php', // Ruta absoluta
        'C:/xampp/htdocs/GestorFormarInnovar/sistema/config/paths.php' // Ruta directa
    ];
    
    foreach ($rutas_posibles as $ruta) {
        if (file_exists($ruta)) {
            require_once $ruta;
            return true;
        }
    }
    define('BASE_URL', '/GestorFormarInnovar/');
    define('BASE_DIR', $_SERVER['DOCUMENT_ROOT'] . '/GestorFormarInnovar/');
    return false;
}

// Cargar configuración
cargarConfiguracionPaths();

function estaAutenticado() {
    return isset($_SESSION['usuario_id']);
}

function verificarRol($rolesRequeridos) {
    if (!estaAutenticado()) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
    
    if (!is_array($rolesRequeridos)) {
        $rolesRequeridos = [$rolesRequeridos];
    }
    
    if (!in_array($_SESSION['usuario_rol'], $rolesRequeridos)) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

function autenticarUsuario($username, $password) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    $usuario = $stmt->fetch();
    
    if ($usuario && password_verify($password, $usuario['password'])) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_rol'] = $usuario['rol'];
        $_SESSION['usuario_nombre'] = $usuario['nombre_completo'];
        $_SESSION['usuario_sede'] = $usuario['sede']; // Agregar sede a la sesión
        return true;
    }
    
    return false;
}

function redirigirSegunRol() {
    if (!defined('BASE_URL')) {
        define('BASE_URL', '/GestorFormarInnovar/');
    }
    
    switch ($_SESSION['usuario_rol']) {
        case 'superusuario':
            header('Location: ' . BASE_URL . 'sistema/modulos/dashboard/admin.php');
            break;
        case 'director_grado':
            header('Location: ' . BASE_URL . 'sistema/modulos/dashboard/director.php');
            break;
        case 'docente':
            header('Location: ' . BASE_URL . 'sistema/modulos/dashboard/docente.php');
            break;
        case 'coordinador':
            header('Location: ' . BASE_URL . 'sistema/modulos/dashboard/coordinador.php');
            break;
        case 'rectoria':
            header('Location: ' . BASE_URL . 'sistema/modulos/dashboard/rectoria.php');
            break;
        case 'gerencia':
            header('Location: ' . BASE_URL . 'sistema/modulos/dashboard/gerencia.php');
            break;
        case 'orientador':
            header('Location: ' . BASE_URL . 'sistema/modulos/dashboard/orientador.php');
            break;
        case 'secretaria':
            header('Location: ' . BASE_URL . 'sistema/modulos/dashboard/secretaria.php');
            break;
        default:
            header('Location: ' . BASE_URL . 'index.php');
    }
    exit;
}

// Función para obtener el rol actual del usuario
function obtenerRolActual() {
    return $_SESSION['usuario_rol'] ?? null;
}

// Función para obtener la sede actual del usuario
function obtenerSedeActual() {
    return $_SESSION['usuario_sede'] ?? null;
}

// Función para verificar si el usuario tiene acceso a todas las sedes
function tieneAccesoTodasSedes() {
    $rol = obtenerRolActual();
    return in_array($rol, ['superusuario', 'gerencia', 'secretaria']);
}
?>