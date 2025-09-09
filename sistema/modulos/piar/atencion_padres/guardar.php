<?php
require_once '../../includes/auth.php';
require_once '../../includes/db.php';
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: crear.php');
    exit;
}

// Validar datos básicos
$required = ['estudiante_documento', 'fecha', 'hora', 'grado', 'motivo', 'descripcion'];
foreach ($required as $field) {
    if (empty($_POST[$field])) {
        $_SESSION['error'] = 'Todos los campos obligatorios deben ser completados';
        header('Location: crear.php?documento=' . urlencode($_POST['estudiante_documento']));
        exit;
    }
}

try {
    $pdo->beginTransaction();
    
    // Insertar datos principales
    $stmt = $pdo->prepare("
        INSERT INTO atencion_padres 
        (estudiante_documento, fecha, hora, grado, motivo, descripcion) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $_POST['estudiante_documento'],
        $_POST['fecha'],
        $_POST['hora'],
        $_POST['grado'],
        $_POST['motivo'],
        $_POST['descripcion']
    ]);
    $atencionId = $pdo->lastInsertId();
    
    // Insertar asistentes
    if (!empty($_POST['asistentes']['nombre'])) {
        $stmtAsistentes = $pdo->prepare("
            INSERT INTO atencion_padres_asistentes 
            (atencion_id, nombre, rol) 
            VALUES (?, ?, ?)
        ");
        
        foreach ($_POST['asistentes']['nombre'] as $index => $nombre) {
            $rol = $_POST['asistentes']['rol'][$index] ?? '';
            if (!empty($nombre)) {
                $stmtAsistentes->execute([$atencionId, $nombre, $rol]);
            }
        }
    }
    
    // Insertar firmas
    if (!empty($_POST['firmas']['nombre'])) {
        $stmtFirmas = $pdo->prepare("
            INSERT INTO atencion_padres_firmas 
            (atencion_id, nombre, rol, nuip) 
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($_POST['firmas']['nombre'] as $index => $nombre) {
            $rol = $_POST['firmas']['rol'][$index] ?? '';
            $nuip = $_POST['firmas']['nuip'][$index] ?? '';
            if (!empty($nombre)) {
                $stmtFirmas->execute([$atencionId, $nombre, $rol, $nuip]);
            }
        }
    }
    
    $pdo->commit();
    $_SESSION['mensaje'] = 'Acta de atención a padres guardada correctamente';
    header('Location: listar.php');
    exit;
    
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['error'] = 'Error al guardar el acta: ' . $e->getMessage();
    header('Location: crear.php?documento=' . urlencode($_POST['estudiante_documento']));
    exit;
}