<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
require_once '../../../core/sedes.php'; // ← NUEVO: Incluir funciones de sede
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: crear.php');
    exit;
}

// ← NUEVO: Obtener sede del usuario actual
$sede_usuario = obtenerSedeUsuario($_SESSION['usuario_id'], $pdo);

// Recoger datos del formulario
$documento = $_POST['documento'] ?? '';
$tipo_documento = $_POST['tipo_documento'] ?? '';
$nombres = $_POST['nombres'] ?? '';
$apellidos = $_POST['apellidos'] ?? '';
$sede = $_POST['sede'] ?? ''; // ← NUEVO: Campo sede

// ← NUEVO: Validar permisos de sede
if ($sede_usuario !== 'Todas') {
    // Si el usuario tiene sede específica, usar esa sede
    $sede = $sede_usuario;
} else {
    // Si es superadmin, validar que haya seleccionado sede
    if (empty($sede)) {
        $_SESSION['error'] = 'Debe seleccionar una sede';
        header('Location: crear.php');
        exit;
    }
}

// Validaciones básicas
if (empty($documento) || empty($nombres) || empty($apellidos)) {
    $_SESSION['error'] = 'Documento, nombres y apellidos son obligatorios';
    header('Location: crear.php');
    exit;
}

try {
    // Verificar si el estudiante ya existe
    $stmt = $pdo->prepare("SELECT documento FROM estudiantes WHERE documento = ?");
    $stmt->execute([$documento]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = 'El estudiante ya está registrado';
        header('Location: crear.php');
        exit;
    }
    
    // ← NUEVO: Insertar nuevo estudiante CON SEDE
    $stmt = $pdo->prepare("
        INSERT INTO estudiantes 
        (documento, tipo_documento, nombres, apellidos, sede) 
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$documento, $tipo_documento, $nombres, $apellidos, $sede]);
    
    $_SESSION['mensaje'] = 'Estudiante registrado correctamente en la sede: ' . $sede;
    
    // Redirigir según origen
    if (isset($_POST['redirigir_a_piar'])) {
        header('Location: ../anexos/crear.php?documento=' . urlencode($documento));
    } else {
        header('Location: listar.php');
    }
    exit;
    
} catch (PDOException $e) {
    $_SESSION['error'] = 'Error al registrar el estudiante: ' . $e->getMessage();
    header('Location: crear.php');
    exit;
}
?>