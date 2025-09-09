<?php
// sistema/modulos/tickets/notificar_respuesta.php

// Configuración de la base de datos
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gestion_educativa';

// Configuración de email
$email_config = [
    'smtp_server' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'email_user' => '',
    'email_password' => ''
];

// URL del logo del colegio
$logo_url = "https://formarinnovargrupo.com/wp-content/uploads/2023/09/GFI-2023-arbol-2.png";

// Obtener ticket_id desde argumentos de línea de comandos o GET
$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($argv[1]) ? (int)$argv[1] : 0);

if ($ticket_id == 0) {
    die("Error: Se requiere ticket_id");
}

// Conectar to MySQL
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener ticket con la última respuesta
$query = "
    SELECT t.*, u.nombre_completo as destinatario, 
           tr.mensaje as ultima_respuesta, tr.fecha_respuesta,
           ur.nombre_completo as nombre_respondedor, ur.rol as rol_respondedor
    FROM tickets t
    JOIN usuarios u ON t.usuario_destino_id = u.id
    JOIN ticket_respuestas tr ON t.id = tr.ticket_id
    JOIN usuarios ur ON tr.usuario_id = ur.id
    WHERE t.id = ?
    ORDER BY tr.fecha_respuesta DESC
    LIMIT 1
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$result = $stmt->get_result();
$ticket = $result->fetch_assoc();

if (!$ticket) {
    die("Ticket no encontrado o sin respuestas");
}

// Verificar si las columnas de token existen, si no, crearlas
$check_columns = $conn->query("SHOW COLUMNS FROM tickets LIKE 'token_calificacion'");
if ($check_columns->num_rows == 0) {
    // Agregar columnas si no existen
    $conn->query("ALTER TABLE tickets 
        ADD COLUMN token_calificacion VARCHAR(64) NULL,
        ADD COLUMN fecha_expiracion_calificacion TIMESTAMP NULL");
}

// Generar token único para calificación
$token_calificacion = bin2hex(random_bytes(32));

// Guardar token en la base de datos
$stmt_token = $conn->prepare("
    UPDATE tickets 
    SET token_calificacion = ?, fecha_expiracion_calificacion = DATE_ADD(NOW(), INTERVAL 7 DAY)
    WHERE id = ?
");
$stmt_token->bind_param("si", $token_calificacion, $ticket_id);
if (!$stmt_token->execute()) {
    // Si falla, continuar sin token pero registrar error
    error_log("Error al guardar token de calificación: " . $conn->error);
    $token_calificacion = null;
}

// Función para enviar email
function enviarEmail($to, $subject, $html_body, $email_config) {
    // Verificar si PHPMailer está disponible
    $phpmailer_path = __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/PHPMailer.php';
    if (!file_exists($phpmailer_path)) {
        error_log("PHPMailer no encontrado en: $phpmailer_path");
        return false;
    }
    
    require_once $phpmailer_path;
    require_once __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/SMTP.php';
    require_once __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/Exception.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Configuración del servidor SMTP
        $mail->isSMTP();
        $mail->Host = $email_config['smtp_server'];
        $mail->SMTPAuth = true;
        $mail->Username = $email_config['email_user'];
        $mail->Password = $email_config['email_password'];
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $email_config['smtp_port'];
        $mail->CharSet = 'UTF-8';
        
        // Remitente y destinatario
        $mail->setFrom($email_config['email_user'], 'Formar Innovar Colegio Campestre');
        $mail->addAddress($to);
        
        // Contenido del email
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html_body;
        
        // Enviar email
        if ($mail->send()) {
            error_log("Email enviado exitosamente to: $to");
            return true;
        } else {
            error_log("Error al enviar email: " . $mail->ErrorInfo);
            return false;
        }
    } catch (Exception $e) {
        error_log("Error en PHPMailer: " . $e->getMessage());
        return false;
    }
}

// Plantilla de email
function getEmailTemplate($content, $is_confirmation = false, $logo_url) {
    $color_primary = "#2c5aa0";
    $color_success = "#2c5aa0";
    
    $header_color = $is_confirmation ? $color_success : $color_primary;
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <style>
            body { 
                font-family: 'Arial', sans-serif; 
                margin: 0; 
                padding: 20px; 
                background: #f8f9fa; 
                line-height: 1.6;
                font-size: 16px;
            }
            .container { 
                max-width: 750px; 
                margin: 0 auto; 
                background: white; 
                border-radius: 12px; 
                overflow: hidden; 
                box-shadow: 0 4px 15px rgba(0,0,0,0.1);
                border: 2px solid #e0e0e0;
            }
            .header { 
                background: $header_color; 
                padding: 25px; 
                text-align: center; 
                color: white;
            }
            .logo-container {
                text-align: center;
                margin-bottom: 15px;
            }
            .logo {
                max-width: 100px;
                height: auto;
                border-radius: 8px;
            }
            .header h1 {
                margin: 10px 0 5px 0;
                font-size: 24px;
                font-weight: bold;
            }
            .header p {
                margin: 0;
                font-size: 16px;
                opacity: 0.9;
            }
            .content { 
                padding: 30px; 
                color: #333; 
                font-size: 16px;
                border: 1px solid #f0f0f0;
                margin: 20px;
                border-radius: 8px;
                background: #ffffff;
            }
            .content h2 {
                color: $header_color;
                font-size: 20px;
                margin-top: 0;
                margin-bottom: 20px;
                text-align: center;
                border-bottom: 2px solid $header_color;
                padding-bottom: 10px;
            }
            .info-box { 
                background: #f8f9fa; 
                padding: 20px; 
                border-radius: 8px; 
                margin: 20px 0; 
                border-left: 4px solid $color_primary;
                font-size: 16px;
                border: 1px solid #e9ecef;
            }
            .message-box { 
                background: #fff3cd; 
                padding: 20px; 
                border-radius: 8px; 
                margin: 20px 0; 
                border: 2px solid #ffeaa7;
                font-size: 16px;
            }
            .button { 
                display: inline-block; 
                background: $color_primary; 
                color: white !important; 
                padding: 14px 28px; 
                text-decoration: none; 
                border-radius: 6px; 
                font-weight: bold; 
                margin: 20px 0; 
                font-size: 16px;
                border: none;
                cursor: pointer;
                transition: all 0.3s ease;
            }
            .button:hover {
                background: #1e3a8a;
                transform: translateY(-2px);
                box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            }
            .footer { 
                background: #343a40; 
                color: white; 
                padding: 20px; 
                text-align: center; 
                font-size: 14px;
            }
            .highlight { 
                color: $color_primary; 
                font-weight: bold; 
            }
            p, li {
                font-size: 16px;
                line-height: 1.6;
                margin: 8px 0;
            }
            .rating-section {
                background: #e8f5e8;
                border: 2px solid #4caf50;
                border-radius: 8px;
                padding: 20px;
                margin: 20px 0;
                text-align: center;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <div class='logo-container'>
                    <img src='$logo_url' alt='Logo Colegio Formar Innovar' class='logo'>
                </div>
                <h1>Formar Innovar Colegio Campestre </h1>
                <p>Sistema de Comunicación Institucional</p>
            </div>
            
            <div class='content'>
                $content
            </div>
            
            <div class='footer'>
                <p>🏫 <strong>Formar Innovar Colegio Campestre</strong></p>
                <p style='margin-top: 15px; opacity: 0.8; font-size: 12px;'>
                    © 2025 Todos los derechos reservados. Mensaje automático.
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
}

// Construir contenido del email
$content_respuesta = "
<h2>📩 Respuesta a su Ticket</h2>

<div style='background: #d4edda; color: #155724; padding: 20px; border-radius: 8px; text-align: center; margin: 20px 0;'>
    <p style='font-size: 18px; margin: 0; font-weight: bold;'>
        Hemos respondido a su {$ticket['tipo']} exitosamente
    </p>
</div>

<div class='info-box'>
    <p><span class='highlight'>🎫 Código de ticket:</span> {$ticket['codigo_ticket']}</p>
    <p><span class='highlight'>📋 Asunto:</span> {$ticket['tipo']}</p>
    <p><span class='highlight'>👨‍🎓 Estudiante:</span> {$ticket['nombre_estudiante']} - {$ticket['grado_estudiante']}</p>
    <p><span class='highlight'>👤 Respondido por:</span> {$ticket['nombre_respondedor']} ({$ticket['rol_respondedor']})</p>
    <p><span class='highlight'>📅 Fecha de respuesta:</span> {$ticket['fecha_respuesta']}</p>
    <p><span class='highlight'>📊 Estado:</span> <span style='color: #28a745; font-weight: bold;'>{$ticket['estado']}</span></p>
</div>

<div class='message-box'>
    <h4>💬 Respuesta recibida:</h4>
    <div style='background: white; padding: 20px; border-radius: 6px; border-left: 4px solid #2c5aa0;'>
        {$ticket['ultima_respuesta']}
    </div>
</div>";

// Agregar sección de calificación solo si se generó el token
if ($token_calificacion) {
    $url_calificacion = "http://localhost/GestorFormarInnovar/sistema/modulos/tickets/calificar.php?token=$token_calificacion";
    $content_respuesta .= "
    <div class='rating-section'>
        <h4>⭐ Califique nuestra atención</h4>
        <p>Su opinión es muy importante para nosotros. Por favor, califique la atención recibida:</p>
        <a href='$url_calificacion' class='button'>
            📝 Calificar Atención
        </a>
        <p style='font-size: 14px; color: #666; margin-top: 10px;'>
            Este enlace estará disponible por 7 días.
        </p>
    </div>";
}

$content_respuesta .= "
<p style='text-align: center; color: #666; font-size: 15px;'>
    Gracias por confiar en Formar Innovar Colegio Campestre. 🎓
</p>";

// Enviar email
$html_respuesta = getEmailTemplate($content_respuesta, true, $logo_url);
$envio = enviarEmail($ticket['email_padre'], "Respuesta a su Ticket #{$ticket['codigo_ticket']}", $html_respuesta, $email_config);

if ($envio) {
    echo "Notificación de respuesta enviada para ticket #{$ticket['codigo_ticket']}";
    // Registrar envío exitoso
    error_log("Email enviado exitosamente para ticket #{$ticket['codigo_ticket']} a {$ticket['email_padre']}");
    exit(0); // Éxito
} else {
    echo "Error al enviar notificación";
    error_log("Error al enviar email para ticket #{$ticket['codigo_ticket']} a {$ticket['email_padre']}");
    exit(1); // Error
}

$conn->close();
?>