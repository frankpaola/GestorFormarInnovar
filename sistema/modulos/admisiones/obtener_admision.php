<?php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria']);

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    $sql = "SELECT *, DATE_FORMAT(fecha_matricula, '%d/%m/%Y') as fecha_matricula_formateada FROM admisiones WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $admision = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admision) {
        header('Content-Type: application/json');
        echo json_encode($admision);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Admisión no encontrada']);
    }
} else {
    http_response_code(400);
    echo json_encode(['error' => 'ID no proporcionado']);
}
?>