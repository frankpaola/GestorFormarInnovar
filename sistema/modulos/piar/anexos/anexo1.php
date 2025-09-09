<?php
require_once '../../../config/paths.php';
if (!file_exists(CORE_DIR . 'auth.php')) {
    die("Error: No se encuentra auth.php en " . CORE_DIR . 'auth.php');
}
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
verificarRol(['superusuario', 'director_grado','coordinador','orientador','rectoria','gerencia', 'gerencia']);

$piarId = intval($_GET['id']);

// Obtener datos PIAR
$stmt = $pdo->prepare("SELECT p.*, e.* FROM piars p JOIN estudiantes e ON p.estudiante_documento = e.documento WHERE p.id = ?");
$stmt->execute([$piarId]);
$piar = $stmt->fetch();

if (!$piar) {
    $_SESSION['error'] = "PIAR no encontrado";
    header('Location: ' . BASE_URL . 'sistema/roles/admin/piar/piar.php');
    exit;
}

// Obtener datos del anexo 1
$stmtAnexo = $pdo->prepare("SELECT * FROM piar_anexo1 WHERE piar_id = ?");
$stmtAnexo->execute([$piarId]);
$anexo = $stmtAnexo->fetch() ?: [];

// Obtener firmas existentes
$firmasDocentes = [];
$firmaRector = ['nombre' => '', 'area' => 'Rector(a)'];
$firmaCoordinador = ['nombre' => '', 'area' => 'Coordinador(a)'];
$firmaOrientador = ['nombre' => '', 'area' => 'Orientador(a) Escolar'];

if (!empty($anexo['id'])) {
    $stmtFirmas = $pdo->prepare("SELECT * FROM piar_anexo1_firmas WHERE anexo1_id = ?");
    $stmtFirmas->execute([$anexo['id']]);
    
    while ($firma = $stmtFirmas->fetch()) {
        switch ($firma['tipo']) {
            case 'docente':
                $firmasDocentes[] = $firma;
                break;
            case 'rector':
                $firmaRector = $firma;
                break;
            case 'coordinador':
                $firmaCoordinador = $firma;
                break;
            case 'orientador':
                $firmaOrientador = $firma;
                break;
        }
    }
}

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        // Preparar todos los datos del formulario
        $datos = [
            'piar_id' => $piarId,
            // Datos de diligenciamiento
            'fecha_diligenciamiento' => $_POST['fecha_diligenciamiento'] ?? null,
            'lugar_diligenciamiento' => $_POST['lugar_diligenciamiento'] ?? null,
            'nombre_diligencia' => $_POST['nombre_diligencia'] ?? null,
            'rol_diligencia' => $_POST['rol_diligencia'] ?? null,
            
            // Información general del estudiante
            'nombres' => $piar['nombres'] ?? null,
            'apellidos' => $piar['apellidos'] ?? null,
            'numero_identificacion' => $piar['documento'] ?? null,
            'lugar_nacimiento' => $_POST['lugar_nacimiento'] ?? null,
            'edad' => isset($_POST['edad']) ? intval($_POST['edad']) : null,
            'fecha_nacimiento' => $_POST['fecha_nacimiento'] ?? null,
            'tipo_identificacion' => $_POST['tipo_identificacion'] ?? null,
            'otro_tipo_identificacion' => $_POST['otro_tipo_identificacion'] ?? null,
            
            // Ubicación
            'departamento' => $_POST['departamento'] ?? null,
            'municipio' => $_POST['municipio'] ?? null,
            'direccion' => $_POST['direccion'] ?? null,
            'barrio_vereda' => $_POST['barrio_vereda'] ?? null,
            
            // Contacto
            'telefono' => $_POST['telefono'] ?? null,
            'email' => $_POST['email'] ?? null,
            
            // Protección y grado
            'centro_proteccion' => $_POST['centro_proteccion'] ?? 'NO',
            'centro_proteccion_nombre' => $_POST['centro_proteccion_nombre'] ?? null,
            'grado_ingreso' => $_POST['grado_ingreso'] ?? null,
            
            // Grupos étnicos y conflicto
            'grupo_etnico' => $_POST['grupo_etnico'] ?? 'NO',
            'grupo_etnico_nombre' => $_POST['grupo_etnico_nombre'] ?? null,
            'victima_conflicto' => $_POST['victima_conflicto'] ?? 'NO',
            'registro_victima' => $_POST['registro_victima'] ?? null,
            
            // Entorno salud
            'afiliacion_salud' => $_POST['afiliacion_salud'] ?? null,
            'eps' => $_POST['eps'] ?? null,
            'regimen_salud' => $_POST['regimen_salud'] ?? null,
            'lugar_atencion_emergencia' => $_POST['lugar_atencion_emergencia'] ?? null,
            'atencion_salud' => $_POST['atencion_salud'] ?? null,
            'frecuencia_atencion' => $_POST['frecuencia_atencion'] ?? null,
            'diagnostico_medico' => $_POST['diagnostico_medico'] ?? null,
            'diagnostico_descripcion' => $_POST['diagnostico_descripcion'] ?? null,
            'terapias' => $_POST['terapias'] ?? null,
            'terapia1' => $_POST['terapia1'] ?? null,
            'frecuencia_terapia1' => $_POST['frecuencia_terapia1'] ?? null,
            'terapia2' => $_POST['terapia2'] ?? null,
            'frecuencia_terapia2' => $_POST['frecuencia_terapia2'] ?? null,
            'terapia3' => $_POST['terapia3'] ?? null,
            'frecuencia_terapia3' => $_POST['frecuencia_terapia3'] ?? null,
            'tratamiento_medico' => $_POST['tratamiento_medico'] ?? null,
            'tratamiento_descripcion' => $_POST['tratamiento_descripcion'] ?? null,
            'medicamentos' => $_POST['medicamentos'] ?? null,
            'medicamentos_descripcion' => $_POST['medicamentos_descripcion'] ?? null,
            'productos_apoyo' => $_POST['productos_apoyo'] ?? null,
            'productos_apoyo_descripcion' => $_POST['productos_apoyo_descripcion'] ?? null,
            
            // Entorno hogar
            'nombre_madre' => $_POST['nombre_madre'] ?? null,
            'ocupacion_madre' => $_POST['ocupacion_madre'] ?? null,
            'nivel_educativo_madre' => $_POST['nivel_educativo_madre'] ?? null,
            'nombre_padre' => $_POST['nombre_padre'] ?? null,
            'ocupacion_padre' => $_POST['ocupacion_padre'] ?? null,
            'nivel_educativo_padre' => $_POST['nivel_educativo_padre'] ?? null,
            'nombre_cuidador' => $_POST['nombre_cuidador'] ?? null,
            'parentesco_cuidador' => $_POST['parentesco_cuidador'] ?? null,
            'nivel_educativo_cuidador' => $_POST['nivel_educativo_cuidador'] ?? null,
            'telefono_cuidador' => $_POST['telefono_cuidador'] ?? null,
            'email_cuidador' => $_POST['email_cuidador'] ?? null,
            'num_hermanos' => isset($_POST['num_hermanos']) ? intval($_POST['num_hermanos']) : 0,
            'lugar_entre_hermanos' => $_POST['lugar_entre_hermanos'] ?? null,
            'apoyos_crianza' => $_POST['apoyos_crianza'] ?? null,
            'personas_con_vive' => $_POST['personas_con_vive'] ?? null,
            'bajo_proteccion' => $_POST['bajo_proteccion'] ?? 'NO',
            'subsidios' => ($_POST['subsidios_check'] ?? 'NO') == 'SI' ? ($_POST['subsidios'] ?? null) : null,

            // Entorno educativo
            'vinculacion_anterior' => $_POST['vinculacion_anterior'] ?? 'NO',
            'vinculacion_anterior_porque' => $_POST['vinculacion_anterior_porque'] ?? null,
            'vinculacion_anterior_donde' => $_POST['vinculacion_anterior_donde'] ?? null,
            'ultimo_grado_cursado' => $_POST['ultimo_grado_cursado'] ?? null,
            'aprobo_ultimo_grado' => $_POST['aprobo_ultimo_grado'] ?? null,
            'observaciones_educativas' => $_POST['observaciones_educativas'] ?? null,
            'informe_pedagogico' => $_POST['informe_pedagogico'] ?? 'NO',
            'institucion_proviene' => $_POST['institucion_proviene'] ?? null,
            'programas_complementarios' => $_POST['programas_complementarios'] ?? 'NO',
            'programas_complementarios_detalle' => $_POST['programas_complementarios_detalle'] ?? null,
            'institucion_educativa' => $_POST['institucion_educativa'] ?? null,
            'sede' => $_POST['sede'] ?? null,
            'medio_transporte' => $_POST['medio_transporte'] ?? null,
            'distancia_institucion' => $_POST['distancia_institucion'] ?? null,
            'firma_rector_nombre' => $_POST['firma_rector_nombre'] ?? '',
            'firma_coordinador_nombre' => $_POST['firma_coordinador_nombre'] ?? '',
            'firma_orientador_nombre' => $_POST['firma_orientador_nombre'] ?? '',
            
        ];

        if ($anexo) {
            // Actualizar registro existente
            $sql = "UPDATE piar_anexo1 SET 
                    fecha_diligenciamiento = :fecha_diligenciamiento,
                    lugar_diligenciamiento = :lugar_diligenciamiento,
                    nombre_diligencia = :nombre_diligencia,
                    rol_diligencia = :rol_diligencia,
                    nombres = :nombres,
                    apellidos = :apellidos,
                    numero_identificacion = :numero_identificacion,
                    lugar_nacimiento = :lugar_nacimiento,
                    edad = :edad,
                    fecha_nacimiento = :fecha_nacimiento,
                    tipo_identificacion = :tipo_identificacion,
                    otro_tipo_identificacion = :otro_tipo_identificacion,
                    departamento = :departamento,
                    municipio = :municipio,
                    direccion = :direccion,
                    barrio_vereda = :barrio_vereda,
                    telefono = :telefono,
                    email = :email,
                    centro_proteccion = :centro_proteccion,
                    centro_proteccion_nombre = :centro_proteccion_nombre,
                    grado_ingreso = :grado_ingreso,
                    grupo_etnico = :grupo_etnico,
                    grupo_etnico_nombre = :grupo_etnico_nombre,
                    victima_conflicto = :victima_conflicto,
                    registro_victima = :registro_victima,
                    afiliacion_salud = :afiliacion_salud,
                    eps = :eps,
                    regimen_salud = :regimen_salud,
                    lugar_atencion_emergencia = :lugar_atencion_emergencia,
                    atencion_salud = :atencion_salud,
                    frecuencia_atencion = :frecuencia_atencion,
                    diagnostico_medico = :diagnostico_medico,
                    diagnostico_descripcion = :diagnostico_descripcion,
                    terapias = :terapias,
                    terapia1 = :terapia1,
                    frecuencia_terapia1 = :frecuencia_terapia1,
                    terapia2 = :terapia2,
                    frecuencia_terapia2 = :frecuencia_terapia2,
                    terapia3 = :terapia3,
                    frecuencia_terapia3 = :frecuencia_terapia3,
                    tratamiento_medico = :tratamiento_medico,
                    tratamiento_descripcion = :tratamiento_descripcion,
                    medicamentos = :medicamentos,
                    medicamentos_descripcion = :medicamentos_descripcion,
                    productos_apoyo = :productos_apoyo,
                    productos_apoyo_descripcion = :productos_apoyo_descripcion,
                    nombre_madre = :nombre_madre,
                    ocupacion_madre = :ocupacion_madre,
                    nivel_educativo_madre = :nivel_educativo_madre,
                    nombre_padre = :nombre_padre,
                    ocupacion_padre = :ocupacion_padre,
                    nivel_educativo_padre = :nivel_educativo_padre,
                    nombre_cuidador = :nombre_cuidador,
                    parentesco_cuidador = :parentesco_cuidador,
                    nivel_educativo_cuidador = :nivel_educativo_cuidador,
                    telefono_cuidador = :telefono_cuidador,
                    email_cuidador = :email_cuidador,
                    num_hermanos = :num_hermanos,
                    lugar_entre_hermanos = :lugar_entre_hermanos,
                    apoyos_crianza = :apoyos_crianza,
                    personas_con_vive = :personas_con_vive,
                    bajo_proteccion = :bajo_proteccion,
                    subsidios = :subsidios,
                    vinculacion_anterior = :vinculacion_anterior,
                    vinculacion_anterior_porque = :vinculacion_anterior_porque,
                    vinculacion_anterior_donde = :vinculacion_anterior_donde,
                    ultimo_grado_cursado = :ultimo_grado_cursado,
                    aprobo_ultimo_grado = :aprobo_ultimo_grado,
                    observaciones_educativas = :observaciones_educativas,
                    informe_pedagogico = :informe_pedagogico,
                    institucion_proviene = :institucion_proviene,
                    programas_complementarios = :programas_complementarios,
                    programas_complementarios_detalle = :programas_complementarios_detalle,
                    institucion_educativa = :institucion_educativa,
                    sede = :sede,
                    medio_transporte = :medio_transporte,
                    distancia_institucion = :distancia_institucion,
                    firma_rector_nombre = :firma_rector_nombre,
                    firma_coordinador_nombre = :firma_coordinador_nombre,
                    firma_orientador_nombre = :firma_orientador_nombre
                    WHERE piar_id = :piar_id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($datos);
                    $anexoId = $anexo['id'];
        } else {
            // Insertar nuevo registro
            $sql = "INSERT INTO piar_anexo1 (
                    piar_id, fecha_diligenciamiento, lugar_diligenciamiento,
                    nombre_diligencia, rol_diligencia, nombres, apellidos,
                    numero_identificacion, lugar_nacimiento, edad,
                    fecha_nacimiento, tipo_identificacion, otro_tipo_identificacion,
                    departamento, municipio, direccion, barrio_vereda, telefono,
                    email, centro_proteccion, centro_proteccion_nombre, grado_ingreso,
                    grupo_etnico, grupo_etnico_nombre, victima_conflicto, registro_victima,
                    afiliacion_salud, eps, regimen_salud, lugar_atencion_emergencia,
                    atencion_salud, frecuencia_atencion, diagnostico_medico, diagnostico_descripcion,
                    terapias, terapia1, frecuencia_terapia1, terapia2, frecuencia_terapia2,
                    terapia3, frecuencia_terapia3, tratamiento_medico, tratamiento_descripcion,
                    medicamentos, medicamentos_descripcion, productos_apoyo, productos_apoyo_descripcion,
                    nombre_madre, ocupacion_madre, nivel_educativo_madre,
                    nombre_padre, ocupacion_padre, nivel_educativo_padre,
                    nombre_cuidador, parentesco_cuidador, nivel_educativo_cuidador,
                    telefono_cuidador, email_cuidador, num_hermanos,
                    lugar_entre_hermanos, apoyos_crianza, personas_con_vive,
                    bajo_proteccion, subsidios, vinculacion_anterior, vinculacion_anterior_porque, vinculacion_anterior_donde,
                    ultimo_grado_cursado, aprobo_ultimo_grado, observaciones_educativas,
                    informe_pedagogico, institucion_proviene, programas_complementarios,
                    programas_complementarios_detalle, institucion_educativa, sede, medio_transporte, distancia_institucion,
                    firma_rector_nombre, firma_coordinador_nombre, firma_orientador_nombre
                    ) VALUES (
                    :piar_id, :fecha_diligenciamiento, :lugar_diligenciamiento,
                    :nombre_diligencia, :rol_diligencia, :nombres, :apellidos,
                    :numero_identificacion, :lugar_nacimiento, :edad,
                    :fecha_nacimiento, :tipo_identificacion, :otro_tipo_identificacion,
                    :departamento, :municipio, :direccion, :barrio_vereda, :telefono,
                    :email, :centro_proteccion, :centro_proteccion_nombre, :grado_ingreso,
                    :grupo_etnico, :grupo_etnico_nombre, :victima_conflicto, :registro_victima,
                    :afiliacion_salud, :eps, :regimen_salud, :lugar_atencion_emergencia,
                    :atencion_salud, :frecuencia_atencion, :diagnostico_medico, :diagnostico_descripcion,
                    :terapias, :terapia1, :frecuencia_terapia1, :terapia2, :frecuencia_terapia2,
                    :terapia3, :frecuencia_terapia3, :tratamiento_medico, :tratamiento_descripcion,
                    :medicamentos, :medicamentos_descripcion, :productos_apoyo, :productos_apoyo_descripcion,
                    :nombre_madre, :ocupacion_madre, :nivel_educativo_madre,
                    :nombre_padre, :ocupacion_padre, :nivel_educativo_padre,
                    :nombre_cuidador, :parentesco_cuidador, :nivel_educativo_cuidador,
                    :telefono_cuidador, :email_cuidador, :num_hermanos,
                    :lugar_entre_hermanos, :apoyos_crianza, :personas_con_vive,
                    :bajo_proteccion, :subsidios, :vinculacion_anterior, :vinculacion_anterior_porque, :vinculacion_anterior_donde,
                    :ultimo_grado_cursado, :aprobo_ultimo_grado, :observaciones_educativas,
                    :informe_pedagogico, :institucion_proviene, :programas_complementarios,
                    :programas_complementarios_detalle, :institucion_educativa, :sede, :medio_transporte, :distancia_institucion,
                    :firma_rector_nombre, :firma_coordinador_nombre, :firma_orientador_nombre
                    )";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($datos);
        $anexoId = $pdo->lastInsertId();
        }
        
    
        // 1. Eliminar TODAS las firmas existentes para este anexo
        $stmtDelete = $pdo->prepare("DELETE FROM piar_anexo1_firmas WHERE anexo1_id = ?");
        $stmtDelete->execute([$anexoId]);

        // 2. Insertar firmas de docentes (dinámicas)
        if (!empty($_POST['firmas_docente']['nombre'])) {
            $stmtInsert = $pdo->prepare("INSERT INTO piar_anexo1_firmas (anexo1_id, nombre, area, tipo) VALUES (?, ?, ?, 'docente')");
            
            foreach ($_POST['firmas_docente']['nombre'] as $index => $nombre) {
                $area = $_POST['firmas_docente']['area'][$index] ?? '';
                if (!empty($nombre) && !empty($area)) {
                    $stmtInsert->execute([$anexoId, trim($nombre), trim($area)]);
                }
            }
        }

        // 3. Insertar firmas obligatorias (siempre)
        $firmasObligatorias = [
            ['rector', trim($_POST['firma_rector_nombre'] ?? ''), 'Rector(a)'],
            ['coordinador', trim($_POST['firma_coordinador_nombre'] ?? ''), 'Coordinador(a)'],
            ['orientador', trim($_POST['firma_orientador_nombre'] ?? ''), 'Orientador(a) Escolar']
        ];

        $stmtInsertObligatorias = $pdo->prepare("INSERT INTO piar_anexo1_firmas (anexo1_id, nombre, area, tipo) VALUES (?, ?, ?, ?)");
        
        foreach ($firmasObligatorias as $firma) {
            if (!empty($firma[1])) {
                $stmtInsertObligatorias->execute([$anexoId, $firma[1], $firma[2], $firma[0]]);
            }
        }

        $pdo->commit();
        
        $_SESSION['mensaje'] = "Anexo 1 guardado correctamente";
        header("Location: anexo1.php?id=$piarId");
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error al guardar: " . $e->getMessage();
        error_log("Error en PIAR Anexo 1: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anexo 1 - Administración</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>css/styles.css">
</head>
<body>
    <?php include TEMPLATES_DIR . 'navbars/navbar_admin.php'; ?>
    
    <main class="container py-4">
        <h1 class="mb-4">Anexo 1 - Información del Estudiante</h1>
        
        <?php
        // Mostrar mensajes
        if (isset($_SESSION['mensaje'])) {
            echo '<div class="alert alert-success">'.$_SESSION['mensaje'].'</div>';
            unset($_SESSION['mensaje']);
        }
        if (isset($_SESSION['error'])) {
            echo '<div class="alert alert-danger">'.$_SESSION['error'].'</div>';
            unset($_SESSION['error']);
        }
        ?>
        
        <form method="post" class="needs-validation" novalidate>
            <?php include VISTA_PIAR_DIR . 'anexo1_form.php'; ?>
            
 <div class="d-flex justify-content-between mt-4">
    <?php
    // Determinar la URL de retorno según el rol
    $url_volver = '';
    switch ($_SESSION['usuario_rol']) {
        case 'superusuario':
        case 'admin':
            $url_volver = BASE_URL . 'sistema/modulos/piar/anexos/editar.php?id=' . $piarId;
            break;
        case 'docente':
            $url_volver = BASE_URL . 'sistema/roles/docente/piar/ver.php?id=' . $piarId;
            break;
        case 'director_grado':
            $url_volver = BASE_URL . 'sistema/roles/director_grado/piar/ver.php?id=' . $piarId;
            break;
        default:
            $url_volver = BASE_URL . 'sistema/modulos/dashboard/';
    }
    ?>
    
    <a href="<?= $url_volver ?>" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Volver
    </a>
    <button type="submit" class="btn btn-primary">
        <i class="fas fa-save me-1"></i> Guardar
    </button>
</div>
        </form>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>