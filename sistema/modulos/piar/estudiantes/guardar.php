<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: crear.php');
    exit;
}

// Recoger datos del formulario
$documento = $_POST['documento'] ?? '';
$tipo_documento = $_POST['tipo_documento'] ?? '';
$nombres = $_POST['nombres'] ?? '';
$apellidos = $_POST['apellidos'] ?? '';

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
    
    // Insertar nuevo estudiante (solo datos básicos)
    $stmt = $pdo->prepare("
        INSERT INTO estudiantes 
        (documento, tipo_documento, nombres, apellidos) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$documento, $tipo_documento, $nombres, $apellidos]);
    
    $_SESSION['mensaje'] = 'Estudiante registrado correctamente';
    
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