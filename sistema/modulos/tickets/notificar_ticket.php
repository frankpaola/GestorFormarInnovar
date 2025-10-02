<?php
// sistema/modulos/tickets/notificar_ticket.php

// Configuración de la base de datos
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gestion_educativa';

// Configuración de email
$email_config = [
    'smtp_server' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'email_user' => 'andrescortes0422@gmail.com',
    'email_password' => 'znrl xccm fsjq hcwr'
];

// URL del logo del colegio
$logo_url = "https://formarinnovargrupo.com/wp-content/uploads/2023/09/GFI-2023-arbol-2.png";

// Tiempos de respuesta según el tipo de ticket (EN DÍAS HÁBILES)
$tiempos_respuesta = [
    'sugerencia' => '10 días hábiles',
    'peticion' => '10 días hábiles',
    'queja' => '15 días hábiles',
    'reclamo' => '15 días hábiles',
    'felicitacion' => ''
];

// Obtener ticket_id desde argumentos de línea de comandos o GET
$ticket_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($argv[1]) ? (int)$argv[1] : 0);

if ($ticket_id == 0) {
    die("Error: Se requiere ticket_id");
}

// Conectar a MySQL
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener datos del ticket con información de sede
$query = "
    SELECT t.*, u.nombre_completo as destinatario, u.email as email_destinatario,
           u.telefono as telefono_destinatario, u.rol as rol_destinatario
    FROM tickets t
    JOIN usuarios u ON t.usuario_destino_id = u.id
    WHERE t.id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$result = $stmt->get_result();
$ticket = $result->fetch_assoc();

if (!$ticket) {
    die("Ticket no encontrado");
}

// Obtener el correo de rectoría de la misma sede
$query_rectoria = "
    SELECT email, nombre_completo 
    FROM usuarios 
    WHERE rol = 'rectoria' 
    AND sede = ? 
    AND email IS NOT NULL 
    AND email != ''
    LIMIT 1
";

$stmt_rectoria = $conn->prepare($query_rectoria);
$stmt_rectoria->bind_param("s", $ticket['sede']);
$stmt_rectoria->execute();
$result_rectoria = $stmt_rectoria->get_result();
$rectoria = $result_rectoria->fetch_assoc();

$email_rectoria = $rectoria['email'] ?? null;
$nombre_rectoria = $rectoria['nombre_completo'] ?? 'Rectoría';

// Obtener tiempo de respuesta según el tipo
$tipo_ticket = $ticket['tipo'];
$tiempo_respuesta = $tiempos_respuesta[$tipo_ticket] ?? '10 días hábiles';

// Función para enviar email
function enviarEmail($to, $subject, $html_body, $email_config, $cc = null) {
    require_once __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/PHPMailer.php';
    require_once __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/SMTP.php';
    require_once __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/Exception.php';
    
    $mail = new PHPMailer\PHPMailer\PHPMailer();
    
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
        
        // Agregar CC si se especifica
        if ($cc) {
            $mail->addCC($cc);
        }
        
        // Contenido del email
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html_body;
        
        // Enviar email
        return $mail->send();
    } catch (Exception $e) {
        error_log("Error al enviar email: " . $mail->ErrorInfo);
        return false;
    }
}

// Plantilla de email
function getEmailTemplate($content, $is_confirmation = false, $logo_url, $is_felicitacion = false) {
    $color_primary = "#2c5aa0";
    $color_success = "#2c5aa0";
    $color_felicitacion = "#2c5aa0";
    
    $header_color = $is_felicitacion ? $color_felicitacion : ($is_confirmation ? $color_success : $color_primary);
    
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
                background: " . ($is_felicitacion ? '#fce4ec' : '#fff3cd') . "; 
                padding: 20px; 
                border-radius: 8px; 
                margin: 20px 0; 
                border: 2px solid " . ($is_felicitacion ? '#f8bbd9' : '#ffeaa7') . ";
                font-size: 16px;
            }
            .button { 
                display: inline-block; 
                background: $header_color; 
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
                color: $header_color; 
                font-weight: bold; 
            }
            p, li {
                font-size: 16px;
                line-height: 1.6;
                margin: 8px 0;
            }
            .section {
                margin: 15px 0;
                padding: 15px;
                background: #fafafa;
                border-radius: 6px;
                border: 1px solid #eee;
            }
            .cc-notice {
                background: #e3f2fd;
                padding: 10px;
                border-radius: 5px;
                margin: 10px 0;
                font-size: 14px;
                text-align: center;
                border-left: 4px solid #2196f3;
            }
            .ley-notice {
                background: #fff3e0;
                padding: 15px;
                border-radius: 5px;
                margin: 20px 0;
                font-size: 14px;
                text-align: center;
                border-left: 4px solid #ff9800;
                font-style: italic;
            }
            .agradecimiento {
                background: linear-gradient(135deg, #e8f5e8, #c8e6c9);
                padding: 25px;
                border-radius: 8px;
                margin: 20px 0;
                text-align: center;
                border: 2px solid #2c5aa0;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <div class='logo-container'>
                    <img src='$logo_url' alt='Logo Colegio Formar Innovar' class='logo'>
                </div>
                <h1>Formar Innovar Colegio Campestre</h1>
                <p>Sistema de Comunicación Institucional</p>
            </div>
            
            <div class='content'>
                $content
            </div>
            
            <div class='footer'>
                <p>🏫 <strong>Formar Innovar Colegio Campestre</strong></p>
                <p style='margin-top: 15px; opacity: 0.8; font-size: 12px;'>
                    © En atención a lo dispuesto en la Ley 1755 de 2015, esta comunicación se ajusta a los términos legales establecidos.
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
}

// CONTENIDO PARA DESTINATARIO (DOCENTE/ADMIN) - SIN MENCIÓN DE COPIA A RECTORÍA
$content_destinatario = "
<h2>📩 Nuevo Ticket Recibido</h2>

<div class='info-box'>
    <p><span class='highlight'>🎫 Código:</span> {$ticket['codigo_ticket']}</p>
    <p><span class='highlight'>👤 Remitente:</span> {$ticket['nombre_padre']}</p>
    <p><span class='highlight'>📧 Email:</span> {$ticket['email_padre']}</p>
    <p><span class='highlight'>📞 Teléfono:</span> {$ticket['telefono_padre']}</p>
    <p><span class='highlight'>👨‍🎓 Estudiante:</span> {$ticket['nombre_estudiante']}</p>
    <p><span class='highlight'>📚 Grado:</span> {$ticket['grado_estudiante']}</p>
    <p><span class='highlight'>📋 Tipo:</span> " . ucfirst($ticket['tipo']) . "</p>
    <p><span class='highlight'>🏫 Sede:</span> {$ticket['sede']}</p>
    <p><span class='highlight'>👤 Destinatario:</span> <strong>{$ticket['destinatario']} ({$ticket['rol_destinatario']})</strong></p>
    " . ($ticket['tipo'] === 'felicitacion' ? 
    "<p><span class='highlight'>💌 Tipo de mensaje:</span> <strong style='color: #e91e63;'>Felicitación (no requiere respuesta)</strong></p>" :
    "<p><span class='highlight'>⏰ Tiempo de respuesta:</span> <strong style='color: #e74c3c;'>$tiempo_respuesta</strong></p>") . "
</div>

<div class='message-box'>
    <h4>💬 Mensaje del remitente:</h4>
    <p>{$ticket['mensaje']}</p>
</div>

" . ($ticket['tipo'] === 'felicitacion' ? "
<div style='text-align: center; margin: 25px 0;'>
    <div style='background: #fce4ec; padding: 20px; border-radius: 8px; border: 2px solid #f8bbd9;'>
        <h4 style='color: #e91e63;'>❤️ Mensaje de Felicitación</h4>
        <p>Este es un mensaje de felicitación. No requiere respuesta formal, pero será agradecido.</p>
    </div>
</div>
" : "
<div style='text-align: center; margin: 25px 0;'>
    <a href='http://localhost/GestorFormarInnovar/sistema/modulos/tickets/gestion_tickets.php' class='button'>
       📋 Responder en el Sistema
    </a>
    <p style='color: #555; font-size: 15px; margin-top: 12px;'>
        Por favor responda dentro del plazo establecido: <strong>$tiempo_respuesta</strong>
    </p>
</div>
") . "
";

// CONTENIDO PARA REMITENTE (PADRE) - CONFIRMACIÓN MEJORADA
$content_remitente = "
<h2>✅ Confirmación de Recepción</h2>

<div style='background: #d4edda; padding: 20px; border-radius: 8px; text-align: center; margin: 20px 0;'>
    <p style='font-size: 18px; margin: 0; font-weight: bold;'>
        " . ($ticket['tipo'] === 'felicitacion' ? '¡Felicitación enviada exitosamente!' : '¡Ticket creado exitosamente!') . "
    </p>
</div>

<div class='info-box'>
    <p><span class='highlight'>🎫 Código de ticket:</span> {$ticket['codigo_ticket']}</p>
    <p><span class='highlight'>📋 Asunto:</span> " . ucfirst($ticket['tipo']) . "</p>
    <p><span class='highlight'>👨‍🎓 Estudiante:</span> {$ticket['nombre_estudiante']} - {$ticket['grado_estudiante']}</p>
    <p><span class='highlight'>👤 Destinatario:</span> {$ticket['destinatario']} ({$ticket['rol_destinatario']})</p>
    <p><span class='highlight'>🏫 Sede:</span> {$ticket['sede']}</p>
    <p><span class='highlight'>📅 Fecha de envío:</span> {$ticket['fecha_creacion']}</p>
    " . ($ticket['tipo'] === 'felicitacion' ? 
    "<p><span class='highlight'>💌 Proceso:</span> <strong style='color: #e91e63;'>Será revisado y agradecido</strong></p>" :
    "<p><span class='highlight'>⏰ Tiempo estimado de respuesta:</span> <strong style='color: #2c5aa0;'>$tiempo_respuesta</strong></p>") . "
</div>

<div class='message-box'>
    <h4>📝 Su mensaje:</h4>
    <p>{$ticket['mensaje']}</p>
</div>

" . ($ticket['tipo'] === 'felicitacion' ? "
<div style='background: #fce4ec; padding: 20px; border-radius: 8px; margin: 20px 0;'>
    <h4>❤️ ¿Qué sigue con su felicitación?</h4>
    <p>• Su mensaje será compartido con el destinatario y el equipo directivo</p>
    <p>• Recibirá un mensaje de agradecimiento en las próximas horas</p>
    <p>• No requiere respuesta formal</p>
</div>
" : "
<div style='background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0;'>
    <h4>📨 ¿Qué sigue?</h4>
    <p>• Recibirá una respuesta de <strong>{$ticket['destinatario']}</strong> en un plazo máximo de <strong>$tiempo_respuesta</strong></p>
    <p>• Conservé el código: <strong>{$ticket['codigo_ticket']}</strong></p>
</div>
") . "

<p style='text-align: center; color: #666; font-size: 15px;'>
    Gracias por confiar en Formar Innovar Colegio Campestre. 🎓
</p>
";

// ENVIAR EMAILS PRINCIPALES
$html_destinatario = getEmailTemplate($content_destinatario, false, $logo_url);
$html_remitente = getEmailTemplate($content_remitente, true, $logo_url);

echo "Iniciando envío de emails...<br>";

// 1. ENVIAR AL DESTINATARIO PRINCIPAL
$envio1 = enviarEmail(
    $ticket['email_destinatario'], 
    "Nuevo Ticket #{$ticket['codigo_ticket']} - {$ticket['sede']}", 
    $html_destinatario, 
    $email_config
);

if ($envio1) {
    echo "✅ Email enviado al destinatario: {$ticket['email_destinatario']}<br>";
} else {
    echo "❌ Error enviando al destinatario<br>";
}

// 2. ENVIAR CONFIRMACIÓN AL REMITENTE (ESTE ES EL QUE FALLA)
$envio2 = enviarEmail(
    $ticket['email_padre'], 
    "Confirmación Ticket #{$ticket['codigo_ticket']}", 
    $html_remitente, 
    $email_config
);

if ($envio2) {
    echo "✅ Email de confirmación enviado al remitente: {$ticket['email_padre']}<br>";
} else {
    echo "❌ Error enviando confirmación al remitente<br>";
}

// 3. ENVIAR COPIA A RECTORÍA
$envio3 = true;
if ($email_rectoria) {
    $envio3 = enviarEmail(
        $email_rectoria,
        "[COPIA] Ticket #{$ticket['codigo_ticket']} - {$ticket['sede']} - Para: {$ticket['destinatario']}",
        $html_destinatario,
        $email_config
    );
    
    if ($envio3) {
        echo "✅ Copia enviada a rectoría: $email_rectoria<br>";
    } else {
        echo "❌ Error enviando copia a rectoría<br>";
    }
}

// 4. PROGRAMAR AGRADECIMIENTO PARA FELICITACIONES 
if ($ticket['tipo'] === 'felicitacion') {
    echo "Programando agradecimiento para felicitación...<br>";
    
    // Ejecutar en segundo plano después de 2 minutos
    $script_path = __DIR__ . '/notificar_agradecimiento.php';
    $command = "php \"$script_path\" $ticket_id > nul 2>&1";
    
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        pclose(popen("start /B " . $command, "r"));
    } else {
        shell_exec($command . " &");
    }
    
    echo "✅ Agradecimiento programado para enviarse en 2 minutos<br>";
}

echo "Proceso de notificación completado.<br>";
$conn->close();
?>