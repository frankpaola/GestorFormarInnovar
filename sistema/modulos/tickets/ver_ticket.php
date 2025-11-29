<?php
// sistema/modulos/tickets/ver_ticket.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php'; // Añadir el core de sedes

verificarRol(['docente', 'director_grado', 'coordinador', 'orientador', 'rectoria', 'gerencia', 'superusuario']);

// Generar token CSRF
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$ticket_id = intval($_GET['id']);

// PRIMERO: Verificar y crear las columnas necesarias si no existen
try {
    // Verificar si existe la columna usuario_asignado_id
    $stmt_check = $pdo->query("SHOW COLUMNS FROM tickets LIKE 'usuario_asignado_id'");
    $columna_existe = $stmt_check->fetch();
    
    if (!$columna_existe) {
        // Agregar las columnas necesarias
        $pdo->exec("
            ALTER TABLE tickets 
            ADD COLUMN usuario_asignado_id INT NULL AFTER usuario_destino_id,
            ADD COLUMN dias_restantes INT NULL AFTER fecha_actualizacion,
            ADD COLUMN fecha_vencimiento DATE NULL AFTER dias_restantes
        ");
        
        // Agregar la foreign key si es necesario
        $pdo->exec("
            ALTER TABLE tickets 
            ADD FOREIGN KEY (usuario_asignado_id) REFERENCES usuarios(id)
        ");
    }
} catch (PDOException $e) {
    // Ignorar errores si las columnas ya existen
}

// AHORA: Obtener información del ticket con datos del destinatario
$stmt = $pdo->prepare("
    SELECT t.*, 
           u.nombre_completo as destinatario, 
           u.email as email_destinatario,
           u.telefono as telefono_destinatario,
           u.rol as rol_destinatario,
           u_asignado.nombre_completo as asignado_a,
           u_asignado.rol as rol_asignado
    FROM tickets t
    JOIN usuarios u ON t.usuario_destino_id = u.id
    LEFT JOIN usuarios u_asignado ON t.usuario_asignado_id = u_asignado.id
    WHERE t.id = ?
");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    $_SESSION['error'] = "Ticket no encontrado";
    header('Location: gestion_tickets.php');
    exit;
}

// Verificar que el usuario tenga permiso para ver este ticket
$rol_actual = $_SESSION['usuario_rol'];
$es_superusuario = ($rol_actual === 'superusuario');
$es_destinatario = ($ticket['usuario_destino_id'] == $_SESSION['usuario_id']);
$es_asignado = ($ticket['usuario_asignado_id'] == $_SESSION['usuario_id']);

// Roles que pueden ver todos los tickets
$roles_con_acceso_total = ['superusuario', 'orientador', 'rectoria', 'gerencia', 'coordinador'];

if (!in_array($rol_actual, $roles_con_acceso_total) && !$es_destinatario && !$es_asignado) {
    $_SESSION['error'] = "No tienes permiso para ver este ticket";
    header('Location: gestion_tickets.php');
    exit;
}

// Calcular días restantes y fecha de vencimiento
$dias_plazo = calcularPlazoTicket($ticket['tipo']);
$dias_transcurridos = calcularDiasTranscurridos($ticket['fecha_creacion']);
$dias_restantes = max(0, $dias_plazo - $dias_transcurridos);

// Actualizar días restantes en la base de datos si el ticket no está cerrado
if ($ticket['estado'] !== 'cerrado') {
    try {
        $stmt = $pdo->prepare("
            UPDATE tickets 
            SET dias_restantes = ?, 
                fecha_vencimiento = DATE_ADD(?, INTERVAL ? DAY)
            WHERE id = ?
        ");
        $fecha_creacion = date('Y-m-d', strtotime($ticket['fecha_creacion']));
        $stmt->execute([$dias_restantes, $fecha_creacion, $dias_plazo, $ticket_id]);
        
        // Actualizar el ticket con los nuevos valores
        $ticket['dias_restantes'] = $dias_restantes;
        $ticket['fecha_vencimiento'] = date('Y-m-d', strtotime($fecha_creacion . " + $dias_plazo days"));
        
        // Enviar alerta si quedan 2 días o menos
        if ($dias_restantes <= 2 && $dias_restantes > 0) {
            enviarAlertaVencimiento($ticket_id, $dias_restantes, $pdo);
        }
    } catch (PDOException $e) {
        // Ignorar errores de actualización
    }
}

// Registrar la primera vez que el usuario ve el ticket
registrarPrimeraVista($pdo, $ticket_id, $_SESSION['usuario_id']);

// Obtener usuarios disponibles para reasignación (solo para roles específicos)
$usuarios_reasignacion = [];
if (in_array($rol_actual, ['rectoria', 'superusuario', 'orientador'])) {
    $usuarios_reasignacion = obtenerUsuariosReasignacion($pdo, $_SESSION['usuario_id'], $ticket['sede']);
}

// Obtener respuestas del ticket
$stmt_respuestas = $pdo->prepare("
    SELECT tr.*, u.nombre_completo, u.rol
    FROM ticket_respuestas tr
    JOIN usuarios u ON tr.usuario_id = u.id
    WHERE tr.ticket_id = ?
    ORDER BY tr.fecha_respuesta ASC
");
$stmt_respuestas->execute([$ticket_id]);
$respuestas = $stmt_respuestas->fetchAll();

// Obtener historial de acciones del ticket
$historial = obtenerHistorialTicket($pdo, $ticket_id);

// Procesar reasignación de ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reasignar_ticket'])) {
    if (!in_array($rol_actual, ['rectoria', 'superusuario', 'orientador'])) {
        $_SESSION['error'] = "No tienes permisos para reasignar tickets";
        header("Location: ver_ticket.php?id=$ticket_id");
        exit;
    }
    
    // Verificar CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Token de seguridad inválido";
        header("Location: ver_ticket.php?id=$ticket_id");
        exit;
    }
    
    $nuevo_usuario_id = intval($_POST['usuario_asignado']);
    
    try {
        $pdo->beginTransaction();
        
        // Obtener información del nuevo usuario asignado
        $stmt_usuario = $pdo->prepare("SELECT nombre_completo, rol, sede FROM usuarios WHERE id = ?");
        $stmt_usuario->execute([$nuevo_usuario_id]);
        $nuevo_usuario = $stmt_usuario->fetch();
        
        if ($nuevo_usuario) {
            // VERIFICAR QUE EL NUEVO USUARIO TENGA LA MISMA SEDE DEL TICKET
            if ($nuevo_usuario['sede'] !== $ticket['sede']) {
                $_SESSION['error'] = 'No se puede reasignar a un usuario de diferente sede';
                header("Location: ver_ticket.php?id=$ticket_id");
                exit;
            }
            
            // Obtener información del destinatario anterior para el historial
            $stmt_anterior = $pdo->prepare("SELECT nombre_completo, rol FROM usuarios WHERE id = ?");
            $stmt_anterior->execute([$ticket['usuario_destino_id']]);
            $destinatario_anterior = $stmt_anterior->fetch();
            
            // ACTUALIZAR EL DESTINATario ORIGINAL (usuario_destino_id) - ESTO ES LO IMPORTANTE
            $stmt = $pdo->prepare("UPDATE tickets SET usuario_destino_id = ?, usuario_asignado_id = ? WHERE id = ?");
            $stmt->execute([$nuevo_usuario_id, $nuevo_usuario_id, $ticket_id]);
            
            // Registrar en el historial
            $descripcion = "Ticket reasignado de: " . $destinatario_anterior['nombre_completo'] . " (" . $destinatario_anterior['rol'] . ") a: " . $nuevo_usuario['nombre_completo'] . " (" . $nuevo_usuario['rol'] . ")";
            registrarAccionHistorial($pdo, $ticket_id, $_SESSION['usuario_id'], 'accion_detallada', 'otro', $descripcion);
            
            $pdo->commit();
            $_SESSION['mensaje'] = 'Ticket reasignado correctamente. El ticket ahora aparecerá en el perfil del nuevo destinatario.';
        } else {
            $_SESSION['error'] = 'Usuario seleccionado no válido';
        }
        
        header("Location: ver_ticket.php?id=$ticket_id");
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = 'Error al reasignar el ticket: ' . $e->getMessage();
        header("Location: ver_ticket.php?id=$ticket_id");
        exit;
    }
}

// Procesar eliminación de ticket (DEBE IR PRIMERO)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_ticket'])) {
    // Verificar CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Token de seguridad inválido";
        header('Location: gestion_tickets.php');
        exit;
    }
    
    if ($_SESSION['usuario_rol'] !== 'superusuario') {
        $_SESSION['error'] = "No tienes permisos para eliminar tickets";
        header('Location: gestion_tickets.php');
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Primero eliminar el historial asociado al ticket
        $stmt = $pdo->prepare("DELETE FROM ticket_historial WHERE ticket_id = ?");
        $stmt->execute([$ticket_id]);
        
        // Luego eliminar las respuestas asociadas al ticket
        $stmt = $pdo->prepare("DELETE FROM ticket_respuestas WHERE ticket_id = ?");
        $stmt->execute([$ticket_id]);
        
        // Finalmente eliminar el ticket
        $stmt = $pdo->prepare("DELETE FROM tickets WHERE id = ?");
        $stmt->execute([$ticket_id]);
        
        $pdo->commit();
        
        header('Location: gestion_tickets.php');
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = 'Error al eliminar el ticket: ' . $e->getMessage();
        header("Location: ver_ticket.php?id=$ticket_id");
        exit;
    }
}

// Procesar formulario de acción detallada
else if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_detallada'])) {
    try {
        $pdo->beginTransaction();
        
        $accion = $_POST['accion_detallada_tipo'];
        $descripcion = $_POST['accion_detallada_descripcion'];
        
        // Registrar la acción en el historial
        registrarAccionHistorial($pdo, $ticket_id, $_SESSION['usuario_id'], 'accion_detallada', $accion, $descripcion);
        
        // Actualizar la última acción del ticket
        $stmt = $pdo->prepare("UPDATE tickets SET ultima_accion = ?, fecha_actualizacion = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$accion, $ticket_id]);
        
        $pdo->commit();
        
        $_SESSION['mensaje'] = 'Acción registrada correctamente';
        header("Location: ver_ticket.php?id=$ticket_id");
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Error al registrar la acción: ' . $e->getMessage();
    }
}

else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Si se envía una respuesta
        if (!empty($_POST['respuesta'])) {
            // Insertar respuesta
            $stmt = $pdo->prepare("
                INSERT INTO ticket_respuestas (ticket_id, usuario_id, mensaje, accion)
                VALUES (?, ?, ?, ?)
            ");
            $accion = !empty($_POST['accion']) ? $_POST['accion'] : null;
            $stmt->execute([$ticket_id, $_SESSION['usuario_id'], $_POST['respuesta'], $accion]);
            
            // Registrar en el historial
            registrarAccionHistorial($pdo, $ticket_id, $_SESSION['usuario_id'], 'respuesta', $accion, $_POST['respuesta']);
        }
        
        // Actualizar estado del ticket si se cambió
        $nuevo_estado = $_POST['estado'] ?? $ticket['estado'];
        $ultima_accion = $_POST['accion'] ?? $ticket['ultima_accion'];
        
        if ($nuevo_estado != $ticket['estado']) {
            // Registrar cambio de estado en el historial
            $estado_actual_texto = obtenerTextoEstado($ticket['estado']);
            $nuevo_estado_texto = obtenerTextoEstado($nuevo_estado);
            registrarAccionHistorial($pdo, $ticket_id, $_SESSION['usuario_id'], 'cambio_estado', null, "Estado cambiado de '$estado_actual_texto' a '$nuevo_estado_texto'");
        }
        
        if ($ultima_accion != $ticket['ultima_accion']) {
            // Registrar cambio de acción en el historial
            $accion_texto = obtenerTextoAccion($ultima_accion);
            registrarAccionHistorial($pdo, $ticket_id, $_SESSION['usuario_id'], 'cambio_accion', $ultima_accion, "Acción cambiada a: $accion_texto");
        }
        
        $stmt_estado = $pdo->prepare("
            UPDATE tickets 
            SET estado = ?, ultima_accion = ?, fecha_actualizacion = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        $stmt_estado->execute([$nuevo_estado, $ultima_accion, $ticket_id]);
        
        $pdo->commit();
        
        // Enviar notificación de respuesta si se envió una
        if (!empty($_POST['respuesta'])) {
            $php_script = "C:\\xampp\\htdocs\\GestorFormarInnovar\\sistema\\modulos\\tickets\\notificar_respuesta.php";
            
            // Diferente ejecución según el entorno
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                // Windows
                $command = "php " . escapeshellarg($php_script) . " " . escapeshellarg($ticket_id) . " > NUL 2>&1";
                pclose(popen("start /B " . $command, "r"));
            } else {
                // Linux/Unix
                $command = "php " . escapeshellarg($php_script) . " " . escapeshellarg($ticket_id) . " > /dev/null 2>&1 &";
                shell_exec($command);
            }
        }
        
        $_SESSION['mensaje'] = 'Cambios guardados correctamente';
        header("Location: ver_ticket.php?id=$ticket_id");
        exit;
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = 'Error al procesar la solicitud: ' . $e->getMessage();
    }
}

// FUNCIONES NUEVAS AÑADIDAS

function calcularPlazoTicket($tipo) {
    switch ($tipo) {
        case 'peticion': return 10;
        case 'queja': return 15;
        case 'reclamo': return 15;
        case 'sugerencia': return 10;
        case 'felicitacion': return 30; // Plazo más largo para felicitaciones
        default: return 10;
    }
}

function calcularDiasTranscurridos($fecha_creacion) {
    $fecha_creacion = new DateTime($fecha_creacion);
    $fecha_actual = new DateTime();
    $diferencia = $fecha_actual->diff($fecha_creacion);
    return $diferencia->days;
}

function obtenerUsuariosReasignacion($pdo, $usuario_id, $sede_ticket) {
    $sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);
    
    // Consulta corregida - sin filtro de estado
    $query = "
        SELECT id, nombre_completo, rol, sede 
        FROM usuarios 
        WHERE rol IN ('docente', 'director_grado', 'coordinador', 'orientador')
    ";
    
    // Aplicar filtro de sede
    if ($sede_usuario !== 'Todas') {
        $query .= " AND sede = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$sede_usuario]);
    } else {
        // Superusuario puede ver todos pero filtrar por sede del ticket
        $query .= " AND sede = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$sede_ticket]);
    }
    
    return $stmt->fetchAll();
}

function enviarAlertaVencimiento($ticket_id, $dias_restantes, $pdo) {
    // Verificar si ya se envió alerta hoy para este ticket
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM ticket_historial 
        WHERE ticket_id = ? 
        AND tipo_accion = 'accion_detallada' 
        AND descripcion LIKE '%alerta de vencimiento%'
        AND DATE(fecha_accion) = CURDATE()
    ");
    $stmt->execute([$ticket_id]);
    $alerta_enviada_hoy = $stmt->fetchColumn();
    
    if (!$alerta_enviada_hoy) {
        // Registrar alerta en el historial
        $mensaje_alerta = "Alerta de vencimiento: Quedan $dias_restantes día(s) para responder";
        registrarAccionHistorial($pdo, $ticket_id, 0, 'accion_detallada', 'otro', $mensaje_alerta);
        
        // Aquí iría el código para enviar el correo electrónico
        // Por ahora solo registramos en el historial
    }
}

// FUNCIONES EXISTENTES (se mantienen igual)
function registrarPrimeraVista($pdo, $ticket_id, $usuario_id) {
    // Verificar si ya se registró la primera vista
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM ticket_historial 
        WHERE ticket_id = ? AND usuario_id = ? AND tipo_accion = 'primera_vista'
    ");
    $stmt->execute([$ticket_id, $usuario_id]);
    $existe = $stmt->fetchColumn();
    
    if (!$existe) {
        // Registrar primera vista
        registrarAccionHistorial($pdo, $ticket_id, $usuario_id, 'primera_vista', null, 'Usuario vio el ticket por primera vez');
    }
}

function registrarAccionHistorial($pdo, $ticket_id, $usuario_id, $tipo_accion, $accion, $descripcion) {
    $stmt = $pdo->prepare("
        INSERT INTO ticket_historial (ticket_id, usuario_id, tipo_accion, accion, descripcion)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$ticket_id, $usuario_id, $tipo_accion, $accion, $descripcion]);
}

function obtenerHistorialTicket($pdo, $ticket_id) {
    $stmt = $pdo->prepare("
        SELECT th.*, u.nombre_completo 
        FROM ticket_historial th
        LEFT JOIN usuarios u ON th.usuario_id = u.id
        WHERE th.ticket_id = ?
        ORDER BY th.fecha_accion ASC
    ");
    $stmt->execute([$ticket_id]);
    return $stmt->fetchAll();
}

function obtenerTextoAccion($accion) {
    switch ($accion) {
        case 'email': return 'Email';
        case 'telefono': return 'Teléfono';
        case 'presencial': return 'Presencial';
        case 'otro': return 'Otra acción';
        default: return 'Desconocido';
    }
}

function obtenerTextoEstado($estado) {
    switch ($estado) {
        case 'abierto': return 'Abierto';
        case 'en_proceso': return 'En Proceso';
        case 'resuelto': return 'Resuelto';
        case 'cerrado': return 'Cerrado';
        default: return 'Desconocido';
    }
}

function obtenerTextoCalificacion($calificacion) {
    switch ($calificacion) {
        case 'excelente': return 'Excelente';
        case 'bueno': return 'Bueno';
        case 'malo': return 'Malo';
        default: return 'No calificado';
    }
}

function obtenerClaseCalificacion($calificacion) {
    switch ($calificacion) {
        case 'excelente': return 'success';
        case 'bueno': return 'primary';
        case 'malo': return 'danger';
        default: return 'secondary';
    }
}

function obtenerIconoCalificacion($calificacion) {
    switch ($calificacion) {
        case 'excelente': return 'fas fa-star';
        case 'bueno': return 'fas fa-thumbs-up';
        case 'malo': return 'fas fa-thumbs-down';
        default: return 'fas fa-question';
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?= $ticket['codigo_ticket'] ?> - Colegio Formar Innovar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c64b8;
            --secondary: #93a4d1;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
            --light: #f8f9fa;
            --dark: #343a40;
            --purple: #6f42c1;
            --pink: #e83e8c;
            --teal: #20c997;
            --cyan: #0dcaf0;
            --gradient-primary: linear-gradient(135deg, var(--primary), var(--secondary));
            --gradient-success: linear-gradient(135deg, var(--success), var(--teal));
            --gradient-warning: linear-gradient(135deg, var(--warning), #fd7e14);
            --gradient-danger: linear-gradient(135deg, var(--danger), var(--pink));
            --gradient-info: linear-gradient(135deg, var(--info), var(--cyan));
            --gradient-purple: linear-gradient(135deg, var(--purple), #d63384);
            --shadow-sm: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            --shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            --shadow-lg: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            --bs-body-font-size: 0.93rem;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
            color: #495057;
        }

        .breadcrumb {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            padding: 12px 20px;
            box-shadow: var(--shadow-sm);
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .card-header {
            background: var(--gradient-primary);
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
            font-weight: 600;
            border: none;
        }

        .badge {
            font-weight: 500;
            padding: 8px 12px;
            border-radius: 20px;
        }

        .badge-estado {
            font-size: 0.85em;
        }

        .btn {
            border-radius: 10px;
            font-weight: 500;
            padding: 10px 20px;
            transition: all 0.3s ease;
            border: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .btn-primary {
            background: var(--gradient-primary);
        }

        .btn-success {
            background: var(--gradient-success);
        }

        .btn-warning {
            background: var(--gradient-warning);
        }

        .btn-danger {
            background: var(--gradient-danger);
        }

        .btn-info {
            background: var(--gradient-info);
        }

        .btn-purple {
            background: var(--gradient-purple);
            color: white;
        }

        .btn-purple:hover {
            color: white;
            opacity: 0.9;
        }

        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(to bottom, var(--primary), var(--info), var(--success));
            border-radius: 3px;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 25px;
            padding: 15px;
            background: white;
            border-radius: 10px;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            opacity: 0;
            transform: translateX(-20px);
            animation: fadeInRight 0.5s ease forwards;
        }

        .timeline-item:hover {
            transform: translateX(-5px);
            box-shadow: var(--shadow);
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -23px;
            top: 20px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--primary);
            border: 3px solid white;
            box-shadow: 0 0 0 3px var(--primary);
            z-index: 2;
        }

        .timeline-item:nth-child(2n)::before {
            background: var(--info);
            box-shadow: 0 0 0 3px var(--info);
        }

        .timeline-item:nth-child(3n)::before {
            background: var(--success);
            box-shadow: 0 0 0 3px var(--success);
        }

        .timeline-item:nth-child(4n)::before {
            background: var(--warning);
            box-shadow: 0 0 0 3px var(--warning);
        }

        .badge-accion {
            font-size: 0.8em;
            padding: 6px 10px;
        }

        .calificacion-badge {
            font-size: 0.9em;
            padding: 8px 12px;
        }

        .nav-tabs .nav-link {
            border: none;
            border-radius: 10px 10px 0 0;
            padding: 12px 20px;
            color: #6c757d;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .nav-tabs .nav-link:hover {
            background: rgba(var(--primary-rgb), 0.1);
        }

        .nav-tabs .nav-link.active {
            background: var(--gradient-primary);
            color: white;
            border: none;
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(44, 100, 184, 0.25);
        }

        .contact-info-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-left: 4px solid var(--primary);
        }

        .contact-info-card .card-body {
            padding: 20px;
        }

        .contact-info-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px;
            background: white;
            border-radius: 8px;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
        }

        .contact-info-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow);
        }

        .contact-info-item i {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gradient-primary);
            color: white;
            border-radius: 50%;
            margin-right: 15px;
        }

        .message-bubble {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-radius: 18px 18px 18px 0;
            padding: 15px 20px;
            position: relative;
            margin: 10px 0;
            max-width: 80%;
        }

        .message-bubble::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 0;
            height: 0;
            border: 10px solid transparent;
            border-right-color: #bbdefb;
            border-left: 0;
            border-bottom: 0;
            margin-left: -10px;
            margin-bottom: 0;
        }

        .admin-message {
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            border-radius: 18px 18px 0 18px;
            margin-left: auto;
        }

        .admin-message::after {
            left: auto;
            right: 0;
            border-left-color: #c8e6c9;
            border-right: 0;
            margin-left: 0;
            margin-right: -10px;
        }

        .animated-card {
            animation: slideInUp 0.5s ease;
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(44, 100, 184, 0.4);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(44, 100, 184, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(44, 100, 184, 0);
            }
        }

        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .status-open {
            background-color: var(--warning);
            box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.3);
        }

        .status-process {
            background-color: var(--info);
            box-shadow: 0 0 0 3px rgba(23, 162, 184, 0.3);
        }

        .status-resolved {
            background-color: var(--success);
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.3);
        }

        .status-closed {
            background-color: var(--secondary);
            box-shadow: 0 0 0 3px rgba(147, 164, 209, 0.3);
        }

        .floating-action {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }

        .floating-action-btn {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gradient-primary);
            color: white;
            box-shadow: var(--shadow-lg);
            transition: all 0.3s ease;
        }

        .floating-action-btn:hover {
            transform: scale(1.1) rotate(90deg);
        }

        .priority-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }

        .priority-high {
            background-color: var(--danger);
            animation: pulse 1.5s infinite;
        }

        .priority-medium {
            background-color: var(--warning);
        }

        .priority-low {
            background-color: var(--success);
        }

        .ticket-header {
            background: linear-gradient(135deg, rgba(44, 100, 184, 0.9) 0%, rgba(147, 164, 209, 0.9) 100%);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            color: white;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }

        .ticket-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }
                h1.display-4 {
            font-size: 2.4rem !important; /* Ajusta según gusto */
        }

        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }
        .contador-dias {
            font-size: 1.1rem;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 20px;
            margin-left: 10px;
        }
        
        .contador-normal {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        
        .contador-alerta {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
            color: white;
            animation: pulse 2s infinite;
        }
        
        .contador-peligro {
            background: linear-gradient(135deg, #dc3545, #e83e8c);
            color: white;
            animation: pulse 1s infinite;
        }
        
        .badge-sede {
            background: linear-gradient(135deg, #6f42c1, #d63384);
            color: white;
        }
    </style>
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>

    <div class="container mt-4">
        <!-- Botón de volver -->
        <div class="mb-3">
            <a href="gestion_tickets.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Volver a Gestión de Tickets
            </a>
        </div>

        <!-- Header Mejorado del Ticket con Contador de Días -->
        <div class="ticket-header text-center position-relative">
            <div class="position-relative z-index-1">
                <h1 class="display-4 fw-bold mb-3">Ticket #<?= $ticket['codigo_ticket'] ?></h1>
                <div class="d-flex justify-content-center align-items-center flex-wrap gap-3">
                    <span class="badge bg-light text-dark fs-6 px-3 py-2">
                        <span class="status-indicator status-<?= 
                            $ticket['estado'] === 'abierto' ? 'open' : 
                            ($ticket['estado'] === 'en_proceso' ? 'process' : 
                            ($ticket['estado'] === 'resuelto' ? 'resolved' : 'closed'))
                        ?>"></span>
                        <?= ucfirst(str_replace('_', ' ', $ticket['estado'])) ?>
                    </span>
                    <span class="badge bg-light text-dark fs-6 px-3 py-2">
                        <i class="fas fa-tag me-1"></i>
                        <?= ucfirst($ticket['tipo']) ?>
                    </span>
                    <span class="badge bg-light text-dark fs-6 px-3 py-2">
                        <i class="fas fa-user-graduate me-1"></i>
                        <?= htmlspecialchars($ticket['grado_estudiante']) ?>
                    </span>
                    <span class="badge badge-sede fs-6 px-3 py-2">
                        <i class="fas fa-map-marker-alt me-1"></i>
                        <?= htmlspecialchars($ticket['sede']) ?>
                    </span>
                    
                    <!-- Contador de Días -->
                    <?php if ($ticket['estado'] !== 'cerrado'): ?>
                        <?php
                        $clase_contador = 'contador-normal';
                        if ($dias_restantes <= 2 && $dias_restantes > 0) {
                            $clase_contador = 'contador-alerta';
                        } elseif ($dias_restantes == 0) {
                            $clase_contador = 'contador-peligro';
                        }
                        ?>
                        <span class="contador-dias <?= $clase_contador ?>">
                            <i class="fas fa-clock me-1"></i>
                            <?= $dias_restantes ?> día(s) restante(s)
                        </span>
                    <?php else: ?>
                        <span class="contador-dias contador-normal">
                            <i class="fas fa-check-circle me-1"></i>
                            Cerrado
                        </span>
                    <?php endif; ?>

                    <?php if ($ticket['calificacion']): ?>
                    <span class="badge bg-<?= obtenerClaseCalificacion($ticket['calificacion']) ?> fs-6 px-3 py-2">
                        <i class="<?= obtenerIconoCalificacion($ticket['calificacion']) ?> me-1"></i>
                        <?= obtenerTextoCalificacion($ticket['calificacion']) ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show animated-card" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show animated-card" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-success alert-dismissible fade show animated-card" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?= $_SESSION['mensaje'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['mensaje']); ?>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <!-- Información del Ticket Mejorada con Destinatario -->
                <div class="card mb-4 animated-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-ticket-alt me-2"></i>Detalles del Ticket</h5>
                        <span class="badge bg-primary">
                            <i class="fas fa-clock me-1"></i>
                            <?= date('d/m/Y H:i', strtotime($ticket['fecha_creacion'])) ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="bg-primary rounded-circle p-2 me-3">
                                        <i class="fas fa-user text-white"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted">Remitente</small>
                                        <h6 class="mb-0"><?= htmlspecialchars($ticket['nombre_padre']) ?></h6>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="bg-success rounded-circle p-2 me-3">
                                        <i class="fas fa-user-tie text-white"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted">Destinatario</small>
                                        <h6 class="mb-0"><?= htmlspecialchars($ticket['destinatario']) ?></h6>
                                        <small class="text-muted"><?= ucfirst($ticket['rol_destinatario']) ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Mostrar usuario asignado si existe -->
                        <?php if (!empty($ticket['asignado_a'])): ?>
                        <div class="row">
                            <div class="col-12 mb-3">
                                <div class="d-flex align-items-center mb-2">
                                    <div class="bg-warning rounded-circle p-2 me-3">
                                        <i class="fas fa-handshake text-white"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted">Asignado a</small>
                                        <h6 class="mb-0"><?= htmlspecialchars($ticket['asignado_a']) ?></h6>
                                        <small class="text-muted"><?= ucfirst($ticket['rol_asignado']) ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <h6 class="border-bottom pb-2"><i class="fas fa-comment-dots me-2"></i>Mensaje</h6>
                            <div class="message-bubble">
                                <p class="mb-0"><?= nl2br(htmlspecialchars($ticket['mensaje'])) ?></p>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-envelope text-primary me-3 fs-5"></i>
                                    <div>
                                        <small class="text-muted">Email</small>
                                        <p class="mb-0"><?= htmlspecialchars($ticket['email_padre']) ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-phone text-success me-3 fs-5"></i>
                                    <div>
                                        <small class="text-muted">Teléfono</small>
                                        <p class="mb-0"><?= htmlspecialchars($ticket['telefono_padre']) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($ticket['comentario_calificacion']): ?>
                        <div class="mt-3 p-3 bg-light rounded">
                            <h6><i class="fas fa-star text-warning me-2"></i>Comentario de Calificación</h6>
                            <p class="mb-0 fst-italic">"<?= htmlspecialchars($ticket['comentario_calificacion']) ?>"</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Historial de Acciones -->
                <div class="card mb-4 animated-card" style="animation-delay: 0.1s;">
                    <div class="card-header bg-purple text-white">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Historial de Acciones</h5>
                    </div>
                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <?php if (empty($historial)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-history fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">No hay acciones registradas</p>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($historial as $index => $evento): ?>
                                    <div class="timeline-item" style="animation-delay: <?= $index * 0.1 ?>s;">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <strong class="text-primary"><?= htmlspecialchars($evento['nombre_completo'] ?: 'Sistema') ?></strong>
                                            <small class="text-muted"><?= date('H:i', strtotime($evento['fecha_accion'])) ?></small>
                                        </div>
                                        
                                        <?php 
                                        $badge_class = 'bg-secondary';
                                        $icon = 'fas fa-info-circle';
                                        
                                        switch ($evento['tipo_accion']) {
                                            case 'creacion':
                                                $badge_class = 'bg-success';
                                                $icon = 'fas fa-plus-circle';
                                                break;
                                            case 'primera_vista':
                                                $badge_class = 'bg-primary';
                                                $icon = 'fas fa-eye';
                                                break;
                                            case 'respuesta':
                                                $badge_class = 'bg-info';
                                                $icon = 'fas fa-reply';
                                                break;
                                            case 'cambio_estado':
                                                $badge_class = 'bg-warning';
                                                $icon = 'fas fa-exchange-alt';
                                                break;
                                            case 'cambio_accion':
                                                $badge_class = 'bg-warning';
                                                $icon = 'fas fa-sync-alt';
                                                break;
                                            case 'accion_detallada':
                                                $badge_class = 'bg-purple';
                                                $icon = 'fas fa-tasks';
                                                break;
                                            case 'calificacion':
                                                $badge_class = 'bg-success';
                                                $icon = 'fas fa-star';
                                                break;
                                        }
                                        ?>
                                        
                                        <span class="badge <?= $badge_class ?> mb-2">
                                            <i class="<?= $icon ?> me-1"></i>
                                            <?= 
                                                $evento['tipo_accion'] === 'creacion' ? 'Creación' : 
                                                ($evento['tipo_accion'] === 'primera_vista' ? 'Primera vista' : 
                                                ($evento['tipo_accion'] === 'respuesta' ? 'Respuesta' : 
                                                ($evento['tipo_accion'] === 'cambio_estado' ? 'Cambio de estado' : 
                                                ($evento['tipo_accion'] === 'cambio_accion' ? 'Cambio de acción' : 
                                                ($evento['tipo_accion'] === 'accion_detallada' ? 'Acción detallada' : 
                                                ($evento['tipo_accion'] === 'calificacion' ? 'Calificación' : 'Desconocido'))))))
                                            ?>
                                        </span>
                                        
                                        <?php if ($evento['descripcion']): ?>
                                            <p class="mb-0 text-sm"><?= nl2br(htmlspecialchars($evento['descripcion'])) ?></p>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Panel de Respuesta Mejorado -->
                <div class="card mb-4 animated-card" style="animation-delay: 0.2s;">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-reply me-2"></i>Responder Ticket</h5>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-tabs mb-3" id="respuestaTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="tab-respuesta" data-bs-toggle="tab" 
                                        data-bs-target="#contenido-respuesta" type="button" role="tab">
                                    <i class="fas fa-reply me-1"></i> Responder
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-accion" data-bs-toggle="tab" 
                                        data-bs-target="#contenido-accion" type="button" role="tab">
                                    <i class="fas fa-tasks me-1"></i> Acción Detallada
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- Responder Ticket -->
                            <div class="tab-pane fade show active" id="contenido-respuesta" role="tabpanel">
                                <form method="POST" id="formRespuesta">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Tu respuesta</label>
                                        <textarea class="form-control" name="respuesta" rows="4" 
                                                  placeholder="Escribe tu respuesta aquí..." style="resize: none;"></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Acción realizada</label>
                                                <select class="form-select" name="accion">
                                                    <option value="">Seleccionar acción...</option>
                                                    <option value="email" <?= $ticket['ultima_accion'] === 'email' ? 'selected' : '' ?>>📧 Por Email</option>
                                                    <option value="telefono" <?= $ticket['ultima_accion'] === 'telefono' ? 'selected' : '' ?>>📞 Por Teléfono</option>
                                                    <option value="presencial" <?= $ticket['ultima_accion'] === 'presencial' ? 'selected' : '' ?>>🤝 Presencial</option>
                                                    <option value="otro" <?= $ticket['ultima_accion'] === 'otro' ? 'selected' : '' ?>>⚙️ Otra acción</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label">Cambiar estado</label>
                                                <select class="form-select" name="estado">
                                                    <option value="abierto" <?= $ticket['estado'] === 'abierto' ? 'selected' : '' ?>>🔓 Abierto</option>
                                                    <option value="en_proceso" <?= $ticket['estado'] === 'en_proceso' ? 'selected' : '' ?>>⚙️ En Proceso</option>
                                                    <option value="resuelto" <?= $ticket['estado'] === 'resuelto' ? 'selected' : '' ?>>✅ Resuelto</option>
                                                    <option value="cerrado" <?= $ticket['estado'] === 'cerrado' ? 'selected' : '' ?>>🔒 Cerrado</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-paper-plane me-2"></i>Enviar Respuesta
                                    </button>
                                </form>
                            </div>

                            <!-- Acción Detallada -->
                            <div class="tab-pane fade" id="contenido-accion" role="tabpanel">
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <input type="hidden" name="accion_detallada" value="1">
                                    <div class="mb-3">
                                        <label class="form-label">Tipo de acción</label>
                                        <select class="form-select" name="accion_detallada_tipo" required>
                                            <option value="">Seleccionar acción...</option>
                                            <option value="email">📧 Por Email</option>
                                            <option value="telefono">📞 Por Teléfono</option>
                                            <option value="presencial">🤝 Presencial</option>
                                            <option value="otro">⚙️ Otra acción</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Descripción de la acción</label>
                                        <textarea class="form-control" name="accion_detallada_descripcion" rows="4" 
                                                  placeholder="Describe en detalle la acción realizada..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-purple w-100">
                                        <i class="fas fa-save me-2"></i>Registrar Acción
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Panel de Reasignación (NUEVO) -->
                <?php if (in_array($rol_actual, ['rectoria', 'superusuario', 'orientador']) && $ticket['estado'] !== 'cerrado'): ?>
                <div class="card mb-4 animated-card" style="animation-delay: 0.3s;">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-exchange-alt me-2"></i>Reasignar Ticket</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="reasignar_ticket" value="1">
                            
                            <div class="mb-3">
                                <label class="form-label">Reasignar a:</label>
                                <select class="form-select" name="usuario_asignado" required>
                                    <option value="">Seleccionar usuario...</option>
                                    <?php foreach ($usuarios_reasignacion as $usuario): ?>
                                        <option value="<?= $usuario['id'] ?>" 
                                                <?= $ticket['usuario_asignado_id'] == $usuario['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($usuario['nombre_completo']) ?> 
                                            (<?= ucfirst($usuario['rol']) ?> - <?= $usuario['sede'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-muted">Usuarios filtrados por sede: <?= $ticket['sede'] ?></small>
                            </div>
                            
                            <button type="submit" class="btn btn-warning w-100">
                                <i class="fas fa-user-check me-2"></i> Reasignar Ticket
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Panel de Información de Contacto Mejorado -->
                <div class="card mb-4 animated-card" style="animation-delay: 0.4s;">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-address-card me-2"></i>Información de Contacto</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="contact-info-item">
                            <i class="fas fa-user"></i>
                            <div>
                                <strong>Nombre</strong><br>
                                <?= htmlspecialchars($ticket['nombre_padre']) ?>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <strong>Email</strong><br>
                                <a href="mailto:<?= htmlspecialchars($ticket['email_padre']) ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($ticket['email_padre']) ?>
                                </a>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <i class="fas fa-phone"></i>
                            <div>
                                <strong>Teléfono</strong><br>
                                <a href="https://wa.me/57<?= preg_replace('/[^0-9]/', '', $ticket['telefono_padre']) ?>" 
                                   target="_blank" class="text-decoration-none text-success">
                                    <i class="fab fa-whatsapp me-1"></i>
                                    <?= htmlspecialchars($ticket['telefono_padre']) ?>
                                </a>
                            </div>
                        </div>
                        
                        <div class="contact-info-item">
                            <i class="fas fa-graduation-cap"></i>
                            <div>
                                <strong>Estudiante</strong><br>
                                <?= htmlspecialchars($ticket['nombre_estudiante']) ?><br>
                                <small class="text-muted">Grado: <?= htmlspecialchars($ticket['grado_estudiante']) ?></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Conversación -->
                <div class="card mb-4 animated-card" style="animation-delay: 0.5s;">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-comments me-2"></i>Conversación</h5>
                        <span class="badge bg-info"><?= count($respuestas) ?> respuestas</span>
                    </div>
                    <div class="card-body">
                        <?php if (empty($respuestas)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                                <p class="text-muted">No hay respuestas aún. Sé el primero en responder.</p>
                            </div>
                        <?php else: ?>
                            <div class="chat-container">
                                <?php foreach ($respuestas as $respuesta): ?>
                                    <div class="d-flex mb-4 <?= $respuesta['usuario_id'] == $_SESSION['usuario_id'] ? 'justify-content-end' : '' ?>">
                                        <div class="<?= $respuesta['usuario_id'] == $_SESSION['usuario_id'] ? 'admin-message' : 'message-bubble' ?>" style="max-width: 70%;">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <strong><?= htmlspecialchars($respuesta['nombre_completo']) ?></strong>
                                                <small class="text-muted"><?= date('H:i', strtotime($respuesta['fecha_respuesta'])) ?></small>
                                            </div>
                                            <p class="mb-2"><?= nl2br(htmlspecialchars($respuesta['mensaje'])) ?></p>
                                            <?php if ($respuesta['accion']): ?>
                                                <div class="mt-2">
                                                    <span class="badge bg-info badge-sm">
                                                        <i class="fas fa-<?= 
                                                            $respuesta['accion'] === 'email' ? 'envelope' : 
                                                            ($respuesta['accion'] === 'telefono' ? 'phone' : 
                                                            ($respuesta['accion'] === 'presencial' ? 'handshake' : 'cog'))
                                                        ?> me-1"></i>
                                                        <?= obtenerTextoAccion($respuesta['accion']) ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Panel de Acciones Rápidas Mejorado -->
                <div class="card mb-4 animated-card" style="animation-delay: 0.6s;">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Acciones Rápidas</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="formAccionRapida">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="respuesta" value="">
                            
                            <div class="mb-3">
                                <label class="form-label">Acción realizada</label>
                                <select class="form-select" name="accion" id="accionRapida">
                                    <option value="">Seleccionar acción...</option>
                                    <option value="email" <?= $ticket['ultima_accion'] === 'email' ? 'selected' : '' ?>>📧 Por Email</option>
                                    <option value="telefono" <?= $ticket['ultima_accion'] === 'telefono' ? 'selected' : '' ?>>📞 Por Teléfono</option>
                                    <option value="presencial" <?= $ticket['ultima_accion'] === 'presencial' ? 'selected' : '' ?>>🤝 Presencial</option>
                                    <option value="otro" <?= $ticket['ultima_accion'] === 'otro' ? 'selected' : '' ?>>⚙️ Otra acción</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Cambiar estado</label>
                                <select class="form-select" name="estado" id="estadoRapido">
                                    <option value="abierto" <?= $ticket['estado'] === 'abierto' ? 'selected' : '' ?>>🔓 Abierto</option>
                                    <option value="en_proceso" <?= $ticket['estado'] === 'en_proceso' ? 'selected' : '' ?>>⚙️ En Proceso</option>
                                    <option value="resuelto" <?= $ticket['estado'] === 'resuelto' ? 'selected' : '' ?>>✅ Resuelto</option>
                                    <option value="cerrado" <?= $ticket['estado'] === 'cerrado' ? 'selected' : '' ?>>🔒 Cerrado</option>
                                </select>
                            </div>
                            
                            <button type="submit" class="btn btn-warning w-100">
                                <i class="fas fa-sync-alt me-2"></i> Actualizar Estado
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Acciones Administrativas Mejoradas -->
                <?php if ($_SESSION['usuario_rol'] === 'superusuario'): ?>
                <div class="card animated-card" style="animation-delay: 0.7s;">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0"><i class="fas fa-cog me-2"></i>Acciones Administrativas</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" onsubmit="return confirm('¿Estás seguro de que quieres eliminar este ticket? Esta acción no se puede deshacer.');">
                            <input type="hidden" name="eliminar_ticket" value="1">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="fas fa-trash me-2"></i>Eliminar Ticket
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Botón Flotante para Volver Arriba -->
    <div class="floating-action">
        <a href="#" class="floating-action-btn" onclick="scrollToTop()">
            <i class="fas fa-arrow-up"></i>
        </a>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación para el formulario de respuesta
        document.getElementById('formRespuesta').addEventListener('submit', function(e) {
            const accion = document.querySelector('select[name="accion"]').value;
            const respuesta = document.querySelector('textarea[name="respuesta"]').value.trim();
            
            // Si hay texto de respuesta pero no se seleccionó acción
            if (respuesta !== '' && accion === '') {
                e.preventDefault();
                alert('Debe seleccionar una acción realizada para enviar una respuesta.');
                document.querySelector('select[name="accion"]').focus();
                return false;
            }
            
            // Validar que no se envíe una respuesta vacía
            if (respuesta === '' && accion !== '') {
                e.preventDefault();
                alert('Debe escribir una respuesta para enviar.');
                document.querySelector('textarea[name="respuesta"]').focus();
                return false;
            }
            
            // Si no hay respuesta ni acción seleccionada, no permitir envío
            if (respuesta === '' && accion === '') {
                e.preventDefault();
                alert('Debe escribir una respuesta y seleccionar una acción para enviar.');
                return false;
            }
        });

        // Validación para el formulario de acción rápida
        document.getElementById('formAccionRapida').addEventListener('submit', function(e) {
            const estadoActual = '<?= $ticket['estado'] ?>';
            const nuevoEstado = document.getElementById('estadoRapido').value;
            const accion = document.getElementById('accionRapida').value;
            
            if (estadoActual === nuevoEstado && accion === '') {
                e.preventDefault();
                alert('No se realizaron cambios. El estado y la acción son los mismos que los actuales.');
                return false;
            }
            
            if (accion === '') {
                e.preventDefault();
                alert('Debe seleccionar una acción realizada.');
                document.getElementById('accionRapida').focus();
                return false;
            }
        });

        // Scroll suave al hacer clic en enlaces
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Función para volver arriba
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Mostrar u ocultar el botón de volver arriba
        window.addEventListener('scroll', function() {
            const floatingBtn = document.querySelector('.floating-action');
            if (window.scrollY > 300) {
                floatingBtn.style.display = 'block';
            } else {
                floatingBtn.style.display = 'none';
            }
        });

        // Animación para los elementos al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            const animatedCards = document.querySelectorAll('.animated-card');
            animatedCards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
        });

        // Tooltips de Bootstrap
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>
</html>