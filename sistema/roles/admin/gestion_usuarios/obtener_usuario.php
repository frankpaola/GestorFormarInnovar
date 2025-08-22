<?php
require_once '../../../core/auth.php';
require_once '../../../core/db.php';
verificarRol('superusuario');

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de usuario no proporcionado']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, username, nombre_completo, rol FROM usuarios WHERE id = ?");
$stmt->execute([$_GET['id']]);
$usuario = $stmt->fetch();

if (!$usuario) {
    http_response_code(404);
    echo json_encode(['error' => 'Usuario no encontrado']);
    exit;
}

echo json_encode($usuario);
?>