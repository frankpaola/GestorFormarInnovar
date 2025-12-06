<?php
// descargar_archivo.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria','docente']);

if (!isset($_GET['archivo']) || empty($_GET['archivo'])) {
    header('HTTP/1.0 400 Bad Request');
    exit('Archivo no especificado');
}

$nombre_archivo = basename($_GET['archivo']);
$ruta_archivo = __DIR__ . '/../../uploads/novedades/' . $nombre_archivo;

// Verificar que el archivo existe y es seguro
if (!file_exists($ruta_archivo)) {
    header('HTTP/1.0 404 Not Found');
    exit('Archivo no encontrado');
}

// Verificar que el archivo está dentro del directorio permitido
$directorio_permitido = realpath(__DIR__ . '/../../uploads/novedades/');
$ruta_real_archivo = realpath($ruta_archivo);

if (strpos($ruta_real_archivo, $directorio_permitido) !== 0) {
    header('HTTP/1.0 403 Forbidden');
    exit('Acceso denegado');
}

// Obtener información del archivo
$extension = strtolower(pathinfo($nombre_archivo, PATHINFO_EXTENSION));

// Mapear extensiones a tipos MIME
$tipos_mime = [
    'pdf' => 'application/pdf',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
];

$tipo_mime = $tipos_mime[$extension] ?? 'application/octet-stream';

// Configurar headers según si es vista o descarga
if (isset($_GET['vista']) && $_GET['vista'] == '1') {
    // Para vista previa de imágenes
    header('Content-Type: ' . $tipo_mime);
    header('Content-Disposition: inline; filename="' . $nombre_archivo . '"');
} else {
    // Para descarga
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $tipo_mime);
    header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
}

header('Content-Length: ' . filesize($ruta_archivo));

// Limpiar buffer de salida y enviar archivo
ob_clean();
flush();
readfile($ruta_archivo);
exit;
?>