<?php
// sistema/modulos/tickets/notificar_agradecimiento.php

// Esperar 2 minutos (120 segundos)
sleep(20);

// Configuración
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'gestion_educativa';
$email_config = [
    'smtp_server' => 'smtp.gmail.com',
    'smtp_port' => 587,
    'email_user' => 'andrescortes0422@gmail.com',
    'email_password' => 'znrl xccm fsjq hcwr'
];
$logo_url = "https://formarinnovargrupo.com/wp-content/uploads/2023/09/GFI-2023-arbol-2.png";

// Obtener ticket_id desde argumentos
$ticket_id = $argv[1] ?? 0;
if ($ticket_id == 0) die("Error: ticket_id requerido");

// Conectar a MySQL
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) die("Error de conexión: " . $conn->connect_error);

// Obtener datos del ticket
$query = "SELECT t.*, u.nombre_completo as destinatario FROM tickets t JOIN usuarios u ON t.usuario_destino_id = u.id WHERE t.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $ticket_id);
$stmt->execute();
$result = $stmt->get_result();
$ticket = $result->fetch_assoc();

if (!$ticket) die("Ticket no encontrado");

// Incluir PHPMailer
require_once __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/SMTP.php';
require_once __DIR__ . '/../../../vendor/phpmailer/phpmailer/src/Exception.php';

// Función para enviar email
function enviarEmail($to, $subject, $html_body, $email_config) {
    $mail = new PHPMailer\PHPMailer\PHPMailer();
    try {
        $mail->isSMTP();
        $mail->Host = $email_config['smtp_server'];
        $mail->SMTPAuth = true;
        $mail->Username = $email_config['email_user'];
        $mail->Password = $email_config['email_password'];
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $email_config['smtp_port'];
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($email_config['email_user'], 'Formar Innovar Colegio Campestre');
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html_body;
        return $mail->send();
    } catch (Exception $e) {
        error_log("Error al enviar email de agradecimiento: " . $mail->ErrorInfo);
        return false;
    }
}

// Plantilla actualizada con el nuevo diseño
function getEmailTemplateAgradecimiento($ticket, $logo_url) {
    $color_primary = "#2c5aa0";
    $color_felicitacion = "#2c5aa0";
    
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
                font-size: 14px;
            }
            .container { 
                max-width: 650px; 
                margin: 0 auto; 
                background: white; 
                border-radius: 10px; 
                overflow: hidden; 
                box-shadow: 0 3px 10px rgba(0,0,0,0.1);
                border: 1px solid #d0d0d0;
            }
            .header { 
                background: $color_felicitacion; 
                padding: 20px; 
                text-align: center; 
                color: white;
            }
            .logo-container {
                text-align: center;
                margin-bottom: 10px;
            }
            .logo {
                max-width: 80px;
                height: auto;
                border-radius: 6px;
            }
            .header h1 {
                margin: 8px 0 4px 0;
                font-size: 20px;
                font-weight: bold;
            }
            .header p {
                margin: 0;
                font-size: 14px;
                opacity: 0.9;
            }
            .content { 
                padding: 25px; 
                color: #333; 
                font-size: 14px;
            }
            .agradecimiento-principal {
                background: linear-gradient(135deg, #f0f7ff, #e6f2ff);
                padding: 20px;
                border-radius: 8px;
                margin: 0 0 20px 0;
                text-align: center;
                border-left: 4px solid $color_felicitacion;
            }
            .info-compacta {
                background: #f8f9fa;
                padding: 15px;
                border-radius: 6px;
                margin: 15px 0;
                border: 1px solid #e9ecef;
                font-size: 13px;
            }
            .info-line {
                display: flex;
                justify-content: space-between;
                margin: 8px 0;
                padding: 5px 0;
                border-bottom: 1px solid #eee;
            }
            .info-label {
                font-weight: bold;
                color: #555;
                min-width: 120px;
            }
            .info-value {
                color: #333;
                text-align: right;
                flex: 1;
            }
            .mensaje-original {
                background: #fff9f0;
                padding: 15px;
                border-radius: 6px;
                margin: 15px 0;
                border-left: 3px solid #ffa726;
                font-style: italic;
                font-size: 13px;
            }
            .firma {
                text-align: center;
                margin-top: 25px;
                padding-top: 15px;
                border-top: 1px solid #e0e0e0;
            }
            .footer { 
                background: #343a40; 
                color: white; 
                padding: 15px; 
                text-align: center; 
                font-size: 12px;
            }
            .highlight { 
                color: $color_felicitacion; 
                font-weight: bold; 
            }
            .icono-pequeno {
                font-size: 16px;
                margin-right: 5px;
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
                <p>Mensaje de Agradecimiento</p>
            </div>
            
            <div class='content'>
                <div class='agradecimiento-principal'>
                    <h3 style='color: #2c5aa0; margin: 0 0 10px 0; font-size: 18px;'>¡Gracias por su valioso mensaje!</h3>
                    <p style='margin: 0; font-size: 14px;'>
                        Apreciad@ <strong>{$ticket['nombre_padre']}</strong>, queremos expresarle nuestro más sincero 
                        agradecimiento por sus palabras de felicitación. Su reconocimiento nos motiva a continuar 
                        con entusiasmo en la formación integral de nuestros estudiantes.
                    </p>
                </div>

                <div class='info-compacta'>
                    <div class='info-line'>
                        <span class='info-label'><span class='icono-pequeno'>👤</span> Remitente</span>
                        <span class='info-value'>{$ticket['nombre_padre']}</span>
                    </div>
                    <div class='info-line'>
                        <span class='info-label'><span class='icono-pequeno'>👨‍🎓</span> Estudiante</span>
                        <span class='info-value'>{$ticket['nombre_estudiante']}</span>
                    </div>
                    <div class='info-line'>
                        <span class='info-label'><span class='icono-pequeno'>📚</span> Grado</span>
                        <span class='info-value'>{$ticket['grado_estudiante']}</span>
                    </div>
                    <div class='info-line'>
                        <span class='info-label'><span class='icono-pequeno'>🏫</span> Sede</span>
                        <span class='info-value'>{$ticket['sede']}</span>
                    </div>
                    <div class='info-line'>
                        <span class='info-label'><span class='icono-pequeno'>📨</span> Destinatario</span>
                        <span class='info-value'>{$ticket['destinatario']}</span>
                    </div>
                </div>

                <div class='mensaje-original'>
                    <strong style='color: #e65100;'>📝 Su mensaje de felicitación:</strong><br>
                    \"{$ticket['mensaje']}\"
                </div>

                <div style='background: #f0f8ff; padding: 15px; border-radius: 6px; margin: 15px 0; text-align: center;'>
                    <p style='margin: 0; font-size: 13px; color: #2c5aa0;'>
                        <strong>🏆 Su confianza es nuestro mayor logro</strong><br>
                        Seguiremos comprometidos con la excelencia educativa y la formación de calidad.
                    </p>
                </div>

                <div class='firma'>
                    <p style='margin: 0 0 8px 0; color: #666;'>Con profundo agradecimiento,</p>
                    <strong style='color: #2c5aa0; font-size: 15px;'>El Equipo Directivo y Docente</strong><br>
                    <span style='color: #888; font-size: 13px;'>Formar Innovar Colegio Campestre</span>
                    <div style='margin-top: 10px; font-size: 24px; color: #2c5aa0;'>✨</div>
                </div>
            </div>
            
            <div class='footer'>
                <p>© " . date('Y') . " Formar Innovar Colegio Campestre</p>
                <p style='margin-top: 10px; opacity: 0.8; font-size: 11px;'>
                    En atención a lo dispuesto en la Ley 1755 de 2015
                </p>
            </div>
        </div>
    </body>
    </html>";
}

// CONTENIDO MEJORADO PARA EL AGRADECIMIENTO
$html_agradecimiento = getEmailTemplateAgradecimiento($ticket, $logo_url);

// ENVIAR AGRADECIMIENTO COMO CORREO COMPLETAMENTE NUEVO
$asunto_nuevo = "❤️ Agradecimiento por su Felicitación - {$ticket['nombre_padre']}";

$envio = enviarEmail(
    $ticket['email_padre'], 
    $asunto_nuevo, 
    $html_agradecimiento, 
    $email_config
);

if ($envio) {
    echo "✅ Correo de agradecimiento enviado exitosamente a {$ticket['email_padre']}";
    // Registrar en el historial del ticket
    $conn->query("
        INSERT INTO ticket_historial (ticket_id, usuario_id, tipo_accion, descripcion) 
        VALUES ($ticket_id, 0, 'accion_detallada', 'Email de agradecimiento enviado al remitente')
    ");
} else {
    echo "❌ Error enviando agradecimiento";
}

$conn->close();
?>