<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

header('Content-Type: application/json');

$documento = $_POST['documento'] ?? '';
$bimestre = $_POST['bimestre'] ?? '';
$año = $_POST['año'] ?? '';

// Verificar si existe el PIAR
$stmtPiar = $pdo->prepare("
    SELECT id FROM piars 
    WHERE estudiante_documento = ? AND bimestre = ? AND año = ?
");
$stmtPiar->execute([$documento, $bimestre, $año]);

echo json_encode([
    'existe_piar' => $stmtPiar->rowCount() > 0
]);
?>