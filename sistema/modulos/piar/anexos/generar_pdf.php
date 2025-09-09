<?php
require_once '../../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';

$tcpdf_path = BASE_DIR . 'vendor/tecnickcom/tcpdf/tcpdf.php';
if (!file_exists($tcpdf_path)) {
    die("Error: No se encuentra TCPDF en: " . $tcpdf_path);
}
require_once $tcpdf_path;
verificarRol(['superusuario','coordinador','orientador','rectoria','gerencia']);

if (!isset($_GET['id'])) {
    header('Location: ../piar.php');
    exit;
}

$piarId = intval($_GET['id']);

// Obtener información del PIAR y estudiante
$stmt = $pdo->prepare("SELECT p.*, e.* FROM piars p JOIN estudiantes e ON p.estudiante_documento = e.documento WHERE p.id = ?");
$stmt->execute([$piarId]);
$piar = $stmt->fetch();

if (!$piar) {
    $_SESSION['error'] = "PIAR no encontrado";
    header('Location: ../piar.php');
    exit;
}

// Verificar si debemos cargar el Anexo 1 (solo para bimestre 1)
$anexo1Data = null;
$firmas = [];
$firmasDocentes = [];
$firmaRector = [];
$firmaCoordinador = [];
$firmaOrientador = [];

if ($piar['bimestre'] == 1) {
    // Obtener datos del Anexo 1 solo si es bimestre 1
    $stmtAnexo = $pdo->prepare("SELECT * FROM piar_anexo1 WHERE piar_id = ?");
    $stmtAnexo->execute([$piarId]);
    $anexo1Data = $stmtAnexo->fetch();

    if (!$anexo1Data) {
        $_SESSION['error'] = "Para el primer bimestre se requiere el Anexo 1";
        header("Location: anexo1.php?id=$piarId");
        exit;
    }

    // Obtener firmas solo si existe el Anexo 1
    $stmtFirmas = $pdo->prepare("SELECT * FROM piar_anexo1_firmas WHERE anexo1_id = ?");
    $stmtFirmas->execute([$anexo1Data['id']]);
    $firmas = $stmtFirmas->fetchAll();

    // Organizar firmas por tipo
    $firmasDocentes = array_filter($firmas, function($f) { return $f['tipo'] === 'docente'; });
    $firmaRector = array_values(array_filter($firmas, function($f) { return $f['tipo'] === 'rector'; }));
    $firmaCoordinador = array_values(array_filter($firmas, function($f) { return $f['tipo'] === 'coordinador'; }));
    $firmaOrientador = array_values(array_filter($firmas, function($f) { return $f['tipo'] === 'orientador'; }));
}

// Crear PDF
class MYPDF extends TCPDF {
    public function Header() {
        $image_file = BASE_DIR . 'assets/img/encabezado.jpg';
        if (file_exists($image_file)) {
            $this->Image($image_file, 24, 10, 162, '0', 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
    }

    public function Footer() {
        $this->SetY(-20);
        $this->SetFont('helvetica', '', 8);

        $texto = "V14.16/02/2018. - Ver documento de instrucciones.\n".
                 "Ministerio de Educación Nacional – Viceministerio de Educación Preescolar, Básica y Media – Decreto\n".
                 "1421 de 2017";

        $this->MultiCell(0, 5, $texto, 0, 'C', false);
    }

    public function addFirmasTable($html) {
        // Guardar la posición Y actual
        $start_y = $this->GetY();
        
        // Calcular espacio necesario (aproximadamente 100px por fila de firmas)
        $rows = substr_count($html, '<tr>');
        $needed_space = $rows * 30; // 30mm por fila
        
        // Si no hay suficiente espacio, agregar nueva página
        if (($this->GetPageHeight() - $this->GetY() - $this->getBreakMargin()) < $needed_space) {
            $this->AddPage();
        }
        
        // Escribir la tabla de firmas
        $this->writeHTML($html, true, false, true, false, '');
    }

}

$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Configurar documento
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Institución Educativa');
$pdf->SetTitle('PIAR - ' . $piar['nombres'] . ' ' . $piar['apellidos']);
$pdf->SetMargins(25, 40, 25);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Arial Narrow será la fuente por defecto
$pdf->SetFont('arialn', '', 10);

// Contenido del PDF - Mostrar Anexo 1 solo si existe
if ($piar['bimestre'] == 1 && $anexo1Data) {
    $pdf->AddPage();
    
    function marcarLinea($valor, $opcion) {
        return strtoupper($valor) === strtoupper($opcion) ? '_x_' : '__';
    }

    $html = '
    <style>
        table.encabezado-completo {
            border-collapse: collapse;
            width: 100%;
            font-size: 10px;
            line-height: 1.4;
        }
        table.encabezado-completo td {
            border: 0.2mm solid #000;
            padding: 3px;
            vertical-align: top;
        }
        .titulo {
            text-align: center;
            font-size: 11px;
            font-family: helvetica;
            font-weight: bold;
        }
        .contenido {
            font-family: arialn;
        }
    </style>

    <table class="encabezado-completo">
        <tr>
            <td colspan="2" class="titulo">
                INFORMACIÓN GENERAL DEL ESTUDIANTE<br>
                (Información para la matrícula – Anexo 1 PIAR)
            </td>
        </tr>
        <tr class="contenido">
            <td width="49%">Fecha y Lugar de Diligenciamiento: '.$anexo1Data['lugar_diligenciamiento'].'</td>
            <td width="51%" align="right">'.date('d/m/Y', strtotime($anexo1Data['fecha_diligenciamiento'])).'</td>
        </tr>
        <tr class="contenido">
            <td>Nombre de la Persona que diligencia:<br>'.$anexo1Data['nombre_diligencia'].'</td>
            <td>Rol que desempeña en la SE o la IE:<br>'.$anexo1Data['rol_diligencia'].'</td>
        </tr>
    </table>';

    $pdf->writeHTML($html, true, false, true, false, '');

    $html = '
    <style>
        table.seccion1 {
            border-collapse: collapse;
            width: 100%;
            font-size: 10px;
            line-height: 1.4;
            margin-top: 10px;
        }
        table.seccion1 td {
            border: 0.2mm solid #000;
            padding: 3px;
            vertical-align: top;
        }
    </style>

    <h4 style="font-weight:bold; font-size:11px;">1): Información general del estudiante:</h4>

    <table class="seccion1">
        <tr>
            <td width="51%">Nombres: '.$anexo1Data['nombres'].'</td>
            <td width="49%">Apellidos: '.$anexo1Data['apellidos'].'</td>
        </tr>
        <tr>
            <td width="55%">Lugar de nacimiento: '.$anexo1Data['lugar_nacimiento'].'</td>
            <td width="13%">Edad: '.$anexo1Data['edad'].'</td>
            <td width="32%">Fecha de nacimiento: '.date('d/m/Y', strtotime($anexo1Data['fecha_nacimiento'])).'</td>
        </tr>
    <tr>
        <td width="25%">
            Tipo:TI'.marcarLinea($anexo1Data["tipo_identificacion"], "TI").' 
            CC'.marcarLinea($anexo1Data["tipo_identificacion"], "CC").' 
            RC'.marcarLinea($anexo1Data["tipo_identificacion"], "RC").' 
            otro'.marcarLinea($anexo1Data["tipo_identificacion"], "otro").'<br>
            ¿Cuál?:'.($anexo1Data['tipo_identificacion'] === 'otro' ? $anexo1Data['otro_tipo_identificacion'] : '').'
        </td>
        <td width="75%">No de identificación: '.$anexo1Data['numero_identificacion'].'</td>
    </tr>
    <tr>
        <td width="25%">Departamento donde vive:</td>
        <td width="25%">'.$anexo1Data['departamento'].'</td>
        <td width="50%">Municipio: '.$anexo1Data['municipio'].'</td>
    </tr>
    <tr>
        <td>Dirección de vivienda:</td>
        <td>'.$anexo1Data['direccion'].'</td>
        <td>Barrio/vereda: '.$anexo1Data['barrio_vereda'].'</td>
    </tr>
    <tr>
        <td>Teléfono:</td>
        <td>'.$anexo1Data['telefono'].'</td>
        <td>Correo electrónico: '.$anexo1Data['email'].'</td>
    </tr>
<tr>
    <td width="50%">
        ¿Está en centro de protección? 
        NO '.marcarLinea($anexo1Data['centro_proteccion'], 'NO').' 
        SI '.marcarLinea($anexo1Data['centro_proteccion'], 'SI').' 
        ¿Dónde?: '.$anexo1Data['centro_proteccion_nombre'].'
    </td>
    <td width="50%">
        Grado al que aspira ingresar: '.$anexo1Data['grado_ingreso'].'
    </td>
</tr>
<tr>
    <td colspan="2" style="height: 25px;">
        Si el estudiante no tiene registro civil debe iniciarse la gestión con la familia y la Registraduría
    </td>
</tr>
<tr>
    <td colspan="2" style="height: 25px;">
        ¿Se reconoce o pertenece a un grupo étnico? ¿Cuál?: '.$anexo1Data['grupo_etnico_nombre'].'
    </td>
</tr>
<tr>
    <td colspan="2">
        ¿Se reconoce como víctima del conflicto armado? 
        Si '.marcarLinea($anexo1Data['victima_conflicto'], 'SI').' 
        No '.marcarLinea($anexo1Data['victima_conflicto'], 'NO').' 
        (¿Cuenta con el respectivo registro? 
        Si '.marcarLinea($anexo1Data['registro_victima'], 'SI').' 
        No '.marcarLinea($anexo1Data['registro_victima'], 'NO').')
    </td>
</tr>
</table>';



$html .= '
<h4 style="font-weight:bold; font-size:11px;">2) Entorno Salud:</h4>

<table class="seccion1">
    <tr>
        <td width="30%">Afiliación al sistema de salud</td>
        <td width="5%">SI '.marcarLinea($anexo1Data['afiliacion_salud'], 'SI').'</td>
        <td width="5%">NO '.marcarLinea($anexo1Data['afiliacion_salud'], 'NO').'</td>
        <td width="30%">EPS: '.$anexo1Data['eps'].'</td>
        <td width="15%">Contributivo '.marcarLinea($anexo1Data['regimen_salud'], 'Contributivo').'</td>
        <td width="15%">Subsidiado '.marcarLinea($anexo1Data['regimen_salud'], 'Subsidiado').'</td>
    </tr>
    <tr>
        <td colspan="6">Lugar donde le atienden en caso de emergencia: '.$anexo1Data['lugar_atencion_emergencia'].'</td>
    </tr>
    <tr>
        <td>¿El niño está siendo atendido por el sector salud?</td>
        <td>SI '.marcarLinea($anexo1Data['atencion_salud'], 'SI').'</td>
        <td>NO '.marcarLinea($anexo1Data['atencion_salud'], 'NO').'</td>
        <td colspan="3">Frecuencia: '.$anexo1Data['frecuencia_atencion'].'</td>
    </tr>
    <tr>
        <td>Tiene diagnóstico médico:</td>
        <td>SI '.marcarLinea($anexo1Data['diagnostico_medico'], 'SI').'</td>
        <td>NO '.marcarLinea($anexo1Data['diagnostico_medico'], 'NO').'</td>
        <td colspan="3">¿Cuál?: '.$anexo1Data['diagnostico_descripcion'].'</td>
    </tr>
    <tr>
        <td rowspan="3">¿El niño está asistiendo a terapias?</td>
        <td rowspan="3">SI '.marcarLinea($anexo1Data['terapias'], 'SI').'</td>
        <td rowspan="3">NO '.marcarLinea($anexo1Data['terapias'], 'NO').'</td>
        <td>¿Cuál?: '.$anexo1Data['terapia1'].'</td>
        <td colspan="2">Frecuencia: '.$anexo1Data['frecuencia_terapia1'].'</td>
    </tr>
    <tr>
        <td>¿Cuál?: '.$anexo1Data['terapia2'].'</td>
        <td colspan="2">Frecuencia: '.$anexo1Data['frecuencia_terapia2'].'</td>
    </tr>
    <tr>
        <td>¿Cuál?: '.$anexo1Data['terapia3'].'</td>
        <td colspan="2">Frecuencia: '.$anexo1Data['frecuencia_terapia3'].'</td>
    </tr>
    <tr>
        <td colspan="3">¿Actualmente recibe tratamiento médico por alguna enfermedad en particular?
            SI '.marcarLinea($anexo1Data['tratamiento_medico'], 'SI').' 
            NO '.marcarLinea($anexo1Data['tratamiento_medico'], 'NO').'
        </td>
        <td colspan="3">¿Cuál?: '.$anexo1Data['tratamiento_descripcion'].'</td>
    </tr>
    <tr>
        <td colspan="6">¿Consume medicamentos? 
            SI '.marcarLinea($anexo1Data['medicamentos'], 'SI').' 
            NO '.marcarLinea($anexo1Data['medicamentos'], 'NO').' 
            Frecuencia y horario: '.$anexo1Data['medicamentos_descripcion'].'
        </td>
    </tr>
<tr>
    <td colspan="3">¿Cuenta con productos de apoyo para favorecer su movilidad, comunicación e independencia?</td>
    <td colspan="3">
        NO '.marcarLinea($anexo1Data['productos_apoyo'], 'NO').' 
        SI '.marcarLinea($anexo1Data['productos_apoyo'], 'SI').' 
        ¿Cuáles?: '.$anexo1Data['productos_apoyo_descripcion'].'
    </td>
</tr>
</table>';

function nivelEducativoCompleto($abreviado) {
    $map = [
        'Prim' => 'Primaria',
        'Bto'  => 'Bachillerato',
        'Téc'  => 'Técnico',
        'Tecn' => 'Tecnólogo',
        'Univ' => 'Universitario'
    ];
    return isset($map[$abreviado]) ? $map[$abreviado] : $abreviado;
}

$html .= '
<h4 style="font-weight:bold; font-size:11px;">3) Entorno Hogar:</h4>

<table class="seccion1">
    <tr>
        <td width="25%">Nombre de la madre</td>
        <td width="25%">'.$anexo1Data['nombre_madre'].'</td>
        <td width="25%">Nombre del padre</td>
        <td width="25%">'.$anexo1Data['nombre_padre'].'</td>
    </tr>
    <tr>
        <td>Ocupación de la madre</td>
        <td>'.$anexo1Data['ocupacion_madre'].'</td>
        <td>Ocupación del padre</td>
        <td>'.$anexo1Data['ocupacion_padre'].'</td>
    </tr>
    <tr>
        <td>Nivel educativo alcanzado</td>
        <td>'.nivelEducativoCompleto($anexo1Data['nivel_educativo_madre']).'</td>
        <td>Nivel educativo alcanzado</td>
        <td>'.nivelEducativoCompleto($anexo1Data['nivel_educativo_padre']).'</td>
    </tr>
    <tr>
        <td rowspan="2">Nombre Cuidador:<br>'.$anexo1Data['nombre_cuidador'].'</td>
        <td rowspan="2">Parentesco con el estudiante:<br>'.$anexo1Data['parentesco_cuidador'].'</td>
        <td rowspan="2">Nivel educativo cuidador:<br>'.nivelEducativoCompleto($anexo1Data['nivel_educativo_cuidador']).'</td>
        <td>Teléfono: '.$anexo1Data['telefono_cuidador'].'</td>
    </tr>
    <tr>
        <td>Correo electrónico: '.$anexo1Data['email_cuidador'].'</td>
    </tr>

    <tr nobr="true">
        <td>No. Hermanos<br>'.$anexo1Data['num_hermanos'].'</td>
        <td>Lugar que ocupa:<br>'.$anexo1Data['lugar_entre_hermanos'].'</td>
        <td colspan="2">¿Quiénes apoyan la crianza del estudiante?: '.$anexo1Data['apoyos_crianza'].'</td>
    </tr>

    <tr>
        <td>Personas con quien vive:</td>
        <td colspan="3">'.$anexo1Data['personas_con_vive'].'</td>
    </tr>

    <tr>
        <td colspan="4">¿Está bajo protección? 
            SI '.marcarLinea($anexo1Data['bajo_proteccion'], 'SI').' 
            NO '.marcarLinea($anexo1Data['bajo_proteccion'], 'NO').'
        </td>
    </tr>
    <tr>
        <td colspan="4">La familia recibe algún subsidio de alguna entidad o institución: 
            SI '.(strtoupper($anexo1Data['subsidios']) != 'NO' && trim($anexo1Data['subsidios']) != '' ? '_x_' : '__').' 
            NO '.(strtoupper($anexo1Data['subsidios']) == 'NO' || trim($anexo1Data['subsidios']) == '' ? '_x_' : '__').' 
            ¿Cuál?: '.$anexo1Data['subsidios'].' 
        </td>
    </tr>
</table>';


$html .= '
<h4 style="font-weight:bold; font-size:11px;">4. Entorno Educativo:</h4>
<div style="font-weight:bold; font-size:10px; margin-bottom:4px;">
    Información de la Trayectoria Educativa
</div>

<table class="seccion1">
    <tr>
        <td width="40%">¿Ha estado vinculado en otra institución educativa, fundación o modalidad de educación inicial?</td>
        <td colspan="2" width="60%">
            NO '.marcarLinea($anexo1Data['vinculacion_anterior'], 'NO').' ¿Por qué?: '.$anexo1Data['vinculacion_anterior_porque'].'<br>
            SI '.marcarLinea($anexo1Data['vinculacion_anterior'], 'SI').' ¿Cuáles?: '.$anexo1Data['vinculacion_anterior_donde'].'
        </td>
    </tr>
    <tr>
        <td width="40%">Último grado cursado: '.$anexo1Data['ultimo_grado_cursado'].'</td>
        <td width="25%">¿Aprobó? SI '.marcarLinea($anexo1Data['aprobo_ultimo_grado'], 'SI').' 
            NO '.marcarLinea($anexo1Data['aprobo_ultimo_grado'], 'NO').'
        </td>
        <td width="35%">Observaciones: '.$anexo1Data['observaciones_educativas'].'</td>
    </tr>
    <tr>
        <td width="40%">¿Se recibe informe pedagógico cualitativo que describa el proceso de desarrollo y aprendizaje del estudiante y/o PIAR?<br>
            NO '.marcarLinea($anexo1Data['informe_pedagogico'], 'NO').' 
            SI '.marcarLinea($anexo1Data['informe_pedagogico'], 'SI').'
        </td>
        <td colspan="2" width="60%">¿De qué institución o modalidad proviene el informe?<br>'.$anexo1Data['institucion_proviene'].'</td>
    </tr>
    <tr>
        <td width="40%">¿Está asistiendo en la actualidad a programas complementarios?<br>
            NO '.marcarLinea($anexo1Data['programas_complementarios'], 'NO').' 
            SI '.marcarLinea($anexo1Data['programas_complementarios'], 'SI').'
        </td>
        <td colspan="2" width="60%">¿Cuáles?: '.$anexo1Data['programas_complementarios_detalle'].'<br>
        </td>
    </tr>
</table>';

$html .= '<br><br> 
<div style="font-weight:bold; font-size:10px;">
    Información de la institución educativa en la que se matricula:
</div>

<table class="seccion1">
    <tr>
        <td width="50%">Nombre de la Institución educativa a la que se matricula: '.$anexo1Data['institucion_educativa'].'</td>
        <td width="50%">Sede: '.$anexo1Data['sede'].'</td>
    </tr>
    <tr>
        <td width="50%">Medio que usará el estudiante para transportarse a la institución educativa: '.$anexo1Data['medio_transporte'].'</td>
        <td width="50%">Distancia entre la institución educativa o sede y el hogar del estudiante (Tiempo): '.$anexo1Data['distancia_institucion'].'</td>
    </tr>
</table>';

    $pdf->writeHTML($html, true, false, true, false, '');

// Espacio antes de las firmas
$pdf->Ln(10);

// Dividir las firmas en grupos de 3 (por fila)
$grupos_firmas = array_chunk($firmas, 3);

foreach ($grupos_firmas as $grupo) {
    // Verificar espacio para esta fila específica (aprox. 35mm por fila)
    $espacio_restante = $pdf->getPageHeight() - $pdf->GetY() - $pdf->getBreakMargin();
    
    if ($espacio_restante < 35) {
        $pdf->AddPage();
    }

    // Construir solo UNA fila de la tabla
    $htmlFila = '<table width="100%" border="0" cellspacing="0" cellpadding="4" style="border-collapse:collapse; margin-bottom:5px;"><tr>';
    
    foreach ($grupo as $firma) {
        $htmlFila .= '
        <td width="33%" valign="top" style="height:60px; border:0.2mm solid #000;">
            <div style="height:20px;"></div>
            <div style="font-size:10pt;">Nombre y firma: '.$firma['nombre'].'</div>
            <div style="border-top:1px solid #000; margin-top:4px; padding-top:2px; font-size:10pt;">
                Área: '.$firma['area'].'
            </div>
        </td>';
    }
    
    // Completar con celdas vacías si hay menos de 3 firmas en el último grupo
    while (count($grupo) < 3) {
        $htmlFila .= '<td width="33%"></td>';
        $grupo[] = null; // Solo para el contador
    }
    
    $htmlFila .= '</tr></table>';
    
    // Escribir solo esta fila
    $pdf->writeHTML($htmlFila, true, false, true, false, '');
}

}


// Contenido del PDF - Mostrar Anexo 2 si existe
$stmtAnexo2 = $pdo->prepare("SELECT * FROM piar_anexo2 WHERE piar_id = ?");
$stmtAnexo2->execute([$piarId]);
$anexo2Data = $stmtAnexo2->fetch();

if ($anexo2Data !== false) {
    // Obtener docentes del Anexo 2
    $stmtDocentes = $pdo->prepare("SELECT * FROM piar_anexo2_docentes WHERE anexo2_id = ?");
    $stmtDocentes->execute([$anexo2Data['id']]);
    $docentes = $stmtDocentes->fetchAll();

    // Formateos previos
    $fechaElab = date('d/m/Y', strtotime($anexo2Data['fecha_elaboracion']));
    $caracteristicasHTML = nl2br(htmlspecialchars($anexo2Data['caracteristicas_estudiante']));
    $habilidadesHTML = nl2br(htmlspecialchars($anexo2Data['habilidades_aprendizajes']));

    // Formato docentes: "Nombre - Cargo, Nombre2 - Cargo2"
    $docentesArr = [];
    foreach ($docentes as $docente) {
        $docentesArr[] = htmlspecialchars($docente['nombre'] . ' - ' . $docente['cargo']);
    }
    $docentesListHTML = implode(', ', $docentesArr);

    $pdf->AddPage();

    // --- BLOQUE DE ENCABEZADO CON TÍTULO ---
    $html = '
    <table border="0.2mm" cellpadding="2" cellspacing="0" width="100%">
        <tr>
            <td colspan="4" align="center">
                <span style="font-family:helvetica; font-weight:bold; font-size:11pt;">
                    Plan Individual de Ajustes Razonables – PIAR – <br>ANEXO 2
                </span>
            </td>
        </tr>
        <tr style="font-family:arialn; font-size:10pt;">
            <td width="25%">Fecha de elaboración:<br>'.$fechaElab.'</td>
            <td width="38%">Institución educativa:<br>'.$anexo2Data['institucion_educativa'].'</td>
            <td width="20%">Sede:<br>'.$anexo2Data['sede'].'</td>
            <td width="17%">Jornada:<br>'.$anexo2Data['jornada'].'</td>
        </tr>
        <tr style="font-family:arialn; font-size:10pt;">
            <td colspan="4">Docentes que elaboran y cargo:<br>'.$docentesListHTML.'</td>
        </tr>
    </table>';
    $pdf->writeHTML($html, true, false, true, false, '');

    // --- TABLA: DATOS DEL ESTUDIANTE ---
    $html = '
    <table border="0.2mm" cellpadding="4" cellspacing="0" width="100%" style="margin-top:10px; font-size:10px; font-family:arialn;">
        <tr style="font-family:helvetica; font-weight:bold; font-size:9px">
            <td colspan="2" align="center">DATOS DEL ESTUDIANTE</td>
        </tr>
        <tr>
            <td width="50%">Nombre del estudiante:<br>'.$piar['nombres'].' '.$piar['apellidos'].'</td>
            <td width="50%">Documento de Identificación:<br>'.$piar['documento'].'</td>
        </tr>
        <tr>
            <td>Edad:<br>'.$anexo2Data['edad_estudiante'].'</td>
            <td>Grado:<br>'.$anexo2Data['grado_estudiante'].'</td>
        </tr>
    </table>';
    $pdf->writeHTML($html, true, false, true, false, '');

    // --- SUBTÍTULO "CARACTERÍSTICAS DEL ESTUDIANTE" ---
    $pdf->Ln(4);
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->Cell(0, 6, '1. Características del Estudiante:', 0, 1, 'L');

    // --- TABLA CARACTERÍSTICAS ---
    $pdf->SetFont('arialn', '', 10);
    $html = '
    <table border="0.2mm" cellpadding="4" cellspacing="0" width="100%">
        <tr>
            <td colspan="2">'.$caracteristicasHTML.'</td>
        </tr>
        <tr>
            <td colspan="2">'.$habilidadesHTML.'</td>
        </tr>
    </table>';
    $pdf->writeHTML($html, true, false, true, false, '');


// --- 2. AJUSTES RAZONABLES ---
$pdf->Ln(4);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->Cell(0, 6, '2. Ajustes Razonables.', 0, 1, 'L');

// Consultar todas las áreas (incluyendo obligatorias)
$stmtAreas = $pdo->prepare("
    SELECT * FROM piar_anexo2_areas 
    WHERE anexo2_id = ?
    ORDER BY 
        CASE WHEN area_nombre = 'Otras' THEN 1 ELSE 0 END,  -- Otras al final
        es_obligatoria DESC,  -- Primero las obligatorias (excepto Otras)
        id ASC
");
$stmtAreas->execute([$anexo2Data['id']]);
$areas = $stmtAreas->fetchAll(PDO::FETCH_ASSOC);

// Iniciar tabla
$html = '
    <table border="0.2mm" cellpadding="4" cellspacing="0" width="100%" style="font-size:10px; font-family:arialn;">
    <tr style="font-family:helvetica; font-weight:bold">
        <td width="5%" align="center"> <span style="font-size:6px;">Á<br>R<br>E<br>A<br>S<br>/<br>A<br>P<br>R<br>E<br>N<br>D<br>I<br>Z<br>A<br>J<br>E<br>S
</span>
        </td>
        <td width="25%" align="center"> <span style="font-size:8px;"><br><br><br><br><br>OBJETIVOS/<br>PROPÓSITOS</span>
        </td>
        <td width="25%" align="center"> <span style="font-size:8px;"><br><br><br><br>BARRERAS QUE SE EVIDENCIAN EN EL CONTEXTO SOBRE LAS QUE SE DEBEN TRABAJAR</span>
        </td>
        <td width="25%" align="center">
            <span style="font-size:8px;"><br><br><br><br>AJUSTES RAZONABLES</span><br>
            <span style="font-size:8px;">(Apoyos / Estrategias)</span>
        </td>
        <td width="20%" align="center"> <span style="font-size:8px;"><br><br><br><br><br><br>EVALUACIÓN DE LOS AJUSTES</span>
        </td>
    </tr>';

function textoVertical($texto) {
    // Convierte cada carácter en una línea nueva
    return implode('<br>', preg_split('//u', $texto, -1, PREG_SPLIT_NO_EMPTY));
}

// Recorrer áreas
foreach ($areas as $area) {
    // Para el área "Otras", dividir los objetivos en filas separadas
    if (strtolower(trim($area['area_nombre'])) === 'otras') {
        $objetivos = explode("\n", $area['objetivos']);
        
        // Crear una fila para cada objetivo
        foreach ($objetivos as $index => $objetivo) {
            $html .= '
            <tr>
                <td align="center" style="font-family:helvetica; font-weight:bold; font-size:9px;">'
                    . ($index === 0 ? textoVertical(htmlspecialchars($area['area_nombre'])) : '') .
                '</td>
                <td>'.nl2br(htmlspecialchars(trim($objetivo))).'</td>
                <td>'.($index === 0 ? nl2br(htmlspecialchars($area['barreras'])) : '').'</td>
                <td>'.($index === 0 ? nl2br(htmlspecialchars($area['ajustes'])) : '').'</td>
                <td>'.($index === 0 ? nl2br(htmlspecialchars($area['evaluacion'])) : '').'</td>
            </tr>';
        }
    } else {
        // Para áreas normales, mostrar como antes
        $html .= '
        <tr>
            <td align="center" style="font-family:helvetica; font-weight:bold; font-size:8px;">'
                . textoVertical(htmlspecialchars($area['area_nombre'])) .
            '</td>
            <td>'.nl2br(htmlspecialchars($area['objetivos'])).'</td>
            <td>'.nl2br(htmlspecialchars($area['barreras'])).'</td>
            <td>'.nl2br(htmlspecialchars($area['ajustes'])).'</td>
            <td>'.nl2br(htmlspecialchars($area['evaluacion'])).'</td>
        </tr>';
    }
}
$html .= '</table>';
$pdf->writeHTML($html, true, false, true, false, '');

// --- 3. RECOMENDACIONES PARA EL PLAN DE MEJORAMIENTO INSTITUCIONAL ---
$pdf->Ln(4);
$pdf->SetFont('helvetica', 'B', 9);
$pdf->MultiCell(0, 6, '3). RECOMENDACIONES PARA EL PLAN DE MEJORAMIENTO INSTITUCIONAL PARA LA ELIMINACIÓN DE BARRERAS Y LA CREACIÓN DE PROCESOS PARA LA PARTICIPACIÓN, EL APRENDIZAJE Y EL PROGRESO DE LOS ESTUDIANTES:', 0, 'L');

$pdf->SetFont('arialn', '', 10);

// Consulta de recomendaciones
$stmtRecom = $pdo->prepare("SELECT * FROM piar_anexo2_recomendaciones WHERE anexo2_id = ?");
$stmtRecom->execute([$anexo2Data['id']]);
$recomendaciones = $stmtRecom->fetchAll(PDO::FETCH_ASSOC);

// Orden de actores definido
$ordenActores = [
    'FAMILIA, CUIDADORES O CON QUIENES VIVE',
    'DOCENTES',
    'DIRECTIVOS',
    'ADMINISTRATIVOS',
    'PARES (Sus compañeros)'
];

// Reorganizar según el orden deseado
$recomendacionesOrdenadas = [];
foreach ($ordenActores as $actor) {
    foreach ($recomendaciones as $rec) {
        if (strtoupper(trim($rec['actor'])) === strtoupper($actor)) {
            $recomendacionesOrdenadas[] = $rec;
        }
    }
}

// Construir tabla
$html = '
<table border="0.2mm" cellpadding="4" cellspacing="0" width="100%" style="font-size:10px; font-family:arialn;">
    <tr style="font-weight:bold;">
        <td width="25%" align="center" style="font-family:helvetica; font-size:9px;">ACTORES</td>
        <td width="37%" align="center" style="font-family:helvetica; font-size:9px;">ACCIONES</td>
        <td width="38%" align="center" style="font-family:helvetica; font-size:9px;">ESTRATEGIAS A IMPLEMENTAR</td>
    </tr>';

foreach ($ordenActores as $actor) {
    // Buscar registro de ese actor
    $fila = array_filter($recomendacionesOrdenadas, function($r) use ($actor) {
        return strtoupper(trim($r['actor'])) === strtoupper($actor);
    });
    $fila = reset($fila);

    $acciones = $fila ? nl2br(htmlspecialchars($fila['acciones'])) : '';
    $estrategias = $fila ? nl2br(htmlspecialchars($fila['estrategias'])) : '';

    $html .= '
    <tr>
        <td>'.htmlspecialchars($actor).'</td>
        <td>'.$acciones.'</td>
        <td>'.$estrategias.'</td>
    </tr>';
}

$html .= '</table>';

$pdf->writeHTML($html, true, false, true, false, '');
// --- FIRMAS DEL ANEXO 2 ---
$pdf->Ln(4);
$pdf->SetFont('arialn', 'B', 11);
$pdf->MultiCell(0, 6, 'Firma y cargo de quienes realizan el proceso de valoración: Docentes, coordinadores, docente de apoyo u otro profesional etc.', 0, 'L');

// Obtener firmas del Anexo 2
$stmtFirmas = $pdo->prepare("SELECT * FROM piar_anexo2_firmas WHERE anexo2_id = ? ORDER BY orden ASC");
$stmtFirmas->execute([$anexo2Data['id']]);
$firmas = $stmtFirmas->fetchAll(PDO::FETCH_ASSOC);

// Organizar firmas por tipo
$firmasDocentes = array_filter($firmas, function($f) { return $f['tipo'] === 'docente'; });
$firmaRector = array_values(array_filter($firmas, function($f) { return $f['tipo'] === 'rector'; }));
$firmaCoordinador = array_values(array_filter($firmas, function($f) { return $f['tipo'] === 'coordinador'; }));
$firmaOrientador = array_values(array_filter($firmas, function($f) { return $f['tipo'] === 'orientador'; }));

// Unir firmas docentes + fijas
$firmasFinal = [];

// Primero todos los docentes
foreach ($firmasDocentes as $doc) {
    $firmasFinal[] = [
        'nombre' => htmlspecialchars($doc['nombre']),
        'area'   => htmlspecialchars($doc['area'])
    ];
}

// Luego firmas fijas
$firmasFinal[] = [
    'nombre' => !empty($firmaRector) ? htmlspecialchars($firmaRector[0]['nombre']) : '',
    'area'   => 'Rectora'
];
$firmasFinal[] = [
    'nombre' => !empty($firmaCoordinador) ? htmlspecialchars($firmaCoordinador[0]['nombre']) : '',
    'area'   => 'Coordinador'
];
$firmasFinal[] = [
    'nombre' => !empty($firmaOrientador) ? htmlspecialchars($firmaOrientador[0]['nombre']) : '',
    'area'   => 'Orientadora Escolar'
];

// Dividir las firmas en grupos de 3 (por fila)
$grupos_firmas = array_chunk($firmasFinal, 3);

foreach ($grupos_firmas as $grupo) {
    // Verificar espacio para esta fila específica (aprox. 40mm por fila)
    $espacio_restante = $pdf->getPageHeight() - $pdf->GetY() - $pdf->getBreakMargin();
    
    if ($espacio_restante < 40) {
        $pdf->AddPage();
    }

    // Construir solo UNA fila de la tabla
    $htmlFila = '<table width="100%" border="0" cellspacing="0" cellpadding="5" style="border-collapse:collapse; margin-bottom:5px;"><tr>';
    
    foreach ($grupo as $firma) {
        $htmlFila .= '
        <td width="33%" valign="top" style="height:100px; border:0.2mm solid #000;">
            <div style="height:50px;"></div>
            <div>Nombre y firma: '.$firma['nombre'].'</div>
            <div style="border-top:1px solid #000; margin-top:5px; padding-top:3px;">
                Área: '.$firma['area'].'
            </div>
        </td>';
    }
    
    // Completar con celdas vacías si hay menos de 3 firmas en el último grupo
    while (count($grupo) < 3) {
        $htmlFila .= '<td width="33%"></td>';
        $grupo[] = null; // Solo para el contador
    }
    
    $htmlFila .= '</tr></table>';

    // Escribir solo esta fila
    $pdf->writeHTML($htmlFila, true, false, true, false, '');
}
}

// --- ANEXO 3 ---
// Consultar datos del Anexo 3
$stmtAnexo3 = $pdo->prepare("SELECT * FROM piar_anexo3 WHERE piar_id = ?");
$stmtAnexo3->execute([$piarId]);
$anexo3Data = $stmtAnexo3->fetch(PDO::FETCH_ASSOC);

if ($anexo3Data) {
    // --- Consultar docentes ---
    $stmtDocentes = $pdo->prepare("
        SELECT nombre, cargo 
        FROM piar_anexo3_docentes 
        WHERE anexo3_id = ? 
        ORDER BY id ASC
    ");
    $stmtDocentes->execute([$anexo3Data['id']]);
    $docentes = $stmtDocentes->fetchAll(PDO::FETCH_ASSOC);

    // --- Consultar familiares ---
    $stmtFamilia = $pdo->prepare("
        SELECT nombre, parentesco 
        FROM piar_anexo3_familiares 
        WHERE anexo3_id = ? 
        ORDER BY id ASC
    ");
    $stmtFamilia->execute([$anexo3Data['id']]);
    $familiares = $stmtFamilia->fetchAll(PDO::FETCH_ASSOC);

    // --- Consultar actividades ---
    $stmtActividades = $pdo->prepare("
        SELECT * FROM piar_anexo3_actividades 
        WHERE anexo3_id = ? 
        ORDER BY id ASC
    ");
    $stmtActividades->execute([$anexo3Data['id']]);
    $actividades = $stmtActividades->fetchAll(PDO::FETCH_ASSOC);

    // --- Consultar firmas ---
    $stmtFirmas = $pdo->prepare("
        SELECT * FROM piar_anexo3_firmas 
        WHERE anexo3_id = ? 
        ORDER BY orden ASC
    ");
    $stmtFirmas->execute([$anexo3Data['id']]);
    $firmas = $stmtFirmas->fetchAll(PDO::FETCH_ASSOC);

    // --- Formato fecha ---
    $fechaFormato = !empty($anexo3Data['fecha']) ? date('d/m/Y', strtotime($anexo3Data['fecha'])) : '';

    $pdf->AddPage();

    // --- ENCABEZADO ---
$html = '
<table border="0.2mm" cellpadding="4" cellspacing="0" width="100%">
    <!-- Fila 1: Título -->
    <tr>
        <td colspan="4" align="center" style="font-family:helvetica; font-weight:bold; font-size:11pt;">
            ACTA DE ACUERDO<br>
            Plan Individual de Ajustes Razonables – PIAR – <br> ANEXO 3
        </td>
    </tr>
    <!-- Fila 2: Fecha e institución -->
    <tr style="font-size:10pt; font-family:arialn;">
        <td width="30%"><b>Fecha:</b><br>'.$fechaFormato.'</td>
        <td width="70%"><b>Institución educativa y Sede:</b><br>'.$anexo3Data['institucion_educativa'].' - '.$anexo3Data['sede'].'</td>
    </tr>
    <!-- Fila 3: Nombre, Documento, Edad y Grado -->
    <tr style="font-size:10pt; font-family:arialn;">
        <td width="30%"><b>Nombre del estudiante:</b><br>'.$piar['nombres'].' '.$piar['apellidos'].'</td>
        <td width="40%"><b>Documento de Identificación:</b><br>'.$piar['documento'].'</td>
        <td width="15%"><b>Edad:</b><br>'.$anexo3Data['edad_estudiante'].'</td>
        <td width="15%"><b>Grado:</b><br>'.$anexo3Data['grado_estudiante'].'</td>
    </tr>
    <!-- Fila 4: Docentes -->
    <tr style="font-size:10pt; font-family:arialn; vertical-align:top;">
        <td width="30%"><b>Nombres equipo directivos y de docentes:</b></td>
        <td width="70%">';
            $docentesLista = [];
            foreach ($docentes as $doc) {
                $docentesLista[] = htmlspecialchars($doc['nombre']).' - '.htmlspecialchars($doc['cargo']);
            }
            $html .= implode(', ', $docentesLista);
$html .= '</td>
    </tr>
    <!-- Fila 5: Familia -->
    <tr style="font-size:10pt; font-family:arialn; vertical-align:top;">
        <td width="30%"><b>Nombres familia del estudiante:</b></td>
        <td width="70%">';
            $familiaLista = [];
            foreach ($familiares as $fam) {
                $familiaLista[] = htmlspecialchars($fam['nombre']).' - '.htmlspecialchars($fam['parentesco']);
            }
            $html .= implode(', ', $familiaLista);
$html .= '</td>
    </tr>
</table>';

$pdf->writeHTML($html, true, false, true, false, '');

    // --- TEXTO LEGAL ---
$textoIntro = '
<style>
    .texto {
        font-size:8pt;
        font-family:Arial, sans-serif;
        margin:0;
        padding:0;
        text-indent:0;
    }
    .negrilla {
        font-weight:bold;
    }
</style>

<p class="texto">
Según el Decreto 1421 de 2017 la educación inclusiva es un proceso permanente que reconoce,
valora y responde a la diversidad de características, intereses, posibilidades y expectativas de
los estudiantes para promover su desarrollo, aprendizaje y participación en un ambiente de
aprendizaje común, sin discriminación o exclusión.
</p>
<p class="texto">
La inclusión solo es posible cuando se unen los esfuerzos del colegio, el estudiante y la familia.
De ahí la importancia de formalizar con las firmas la presente Acta Acuerdo.
</p>
<p class="texto">
<span class="negrilla">El Establecimiento Educativo</span> ha realizado la valoración y definido los ajustes razonables que
facilitarán al estudiante su proceso educativo.
</p>
<p class="texto">
<span class="negrilla">La Familia se compromete a</span> cumplir y firmar los compromisos señalados en el PIAR y en las
actas de acuerdo, para fortalecer los procesos escolares del estudiante y en particular a:<br>
</p>';

$pdf->writeHTML($textoIntro, true, false, true, false, '');


    // --- COMPROMISOS EN AULA ---
    $htmlCompromisos = '
    <table border="0.2mm" cellpadding="4" cellspacing="0" width="100%" style="font-size:10pt; font-family:arialn;">
        <tr>
            <td height="60">'.nl2br(htmlspecialchars($anexo3Data['compromisos_aula'])).'</td>
        </tr>
    </table>';
    $pdf->writeHTML($htmlCompromisos, true, false, true, false, '');

    // --- ACTIVIDADES EN CASA ---
    $pdf->Ln(3);
    $htmlAct = '
    <p style="font-size:10pt; font-family:arialn;">Y en casa apoyará con las siguientes actividades:</p>
    <table border="0.2mm" cellpadding="3" cellspacing="0" width="100%" style="font-size:10pt; font-family:arialn;">
        <tr style="font-weight:bold; text-align:center;">
            <td width="30%">Nombre de la Actividad</td>
            <td width="50%">Descripción de la estrategia</td>
            <td width="20%">Frecuencia<br>(D=Diaria, S=Semanal, P=Permanente)</td>
        </tr>';
    foreach ($actividades as $act) {
        $htmlAct .= '
        <tr>
            <td>'.htmlspecialchars($act['nombre_actividad']).'</td>
            <td>'.nl2br(htmlspecialchars($act['descripcion'])).'</td>
            <td align="center">'.$act['frecuencia'].'</td>
        </tr>';
    }
    $htmlAct .= '</table>';
    $pdf->writeHTML($htmlAct, true, false, true, false, '');

// --- FIRMAS DEL ANEXO 3 ---
$pdf->Ln(10); // Espacio antes de la sección de firmas
$pdf->SetFont('arialn', 'B', 11);
$pdf->Cell(0, 6, 'Firma de los Actores comprometidos:', 0, 1, 'L');

// Verificar si hay firmas registradas
if (!empty($firmas)) {
    // 1. Organizar firmas en el orden específico
    $firmasOrdenadas = [];
    
    // a) Estudiante (si existe)
    foreach ($firmas as $firma) {
        if ($firma['rol'] === 'estudiante') {
            $firmasOrdenadas[] = [
                'nombre' => $firma['nombre'],
                'cargo' => 'Estudiante',
                'linea_extra' => ''
            ];
            break; // Solo un estudiante
        }
    }
    
    // b) Acudientes (todos los que existan)
    foreach ($firmas as $firma) {
        if ($firma['rol'] === 'acudiente') {
            $firmasOrdenadas[] = [
                'nombre' => $firma['nombre'],
                'cargo' => 'Acudiente',
                'linea_extra' => 'Parentesco: ' . $firma['parentesco']
            ];
        }
    }
    
    // c) Docentes (todos los que existan)
    foreach ($firmas as $firma) {
        if ($firma['rol'] === 'docente') {
            $firmasOrdenadas[] = [
                'nombre' => $firma['nombre'],
                'cargo' => 'Docente',
                'linea_extra' => 'Área: ' . $firma['area']
            ];
        }
    }
    
    // d) Roles fijos (orientador, coordinador, rector)
    $rolesFijos = [
        'orientador' => 'Orientador(a) Escolar',
        'coordinador' => 'Coordinador(a)',
        'rector' => 'Rector(a)'
    ];
    
    foreach ($rolesFijos as $rol => $titulo) {
        foreach ($firmas as $firma) {
            if ($firma['rol'] === $rol) {
                $firmasOrdenadas[] = [
                    'nombre' => $firma['nombre'],
                    'cargo' => $titulo,
                    'linea_extra' => ''
                ];
                break; // Solo uno por rol fijo
            }
        }
    }

    // 2. Dividir en grupos de 3 firmas por fila
    $gruposFirmas = array_chunk($firmasOrdenadas, 3);
    
    foreach ($gruposFirmas as $grupo) {
        // Verificar espacio en página (aproximadamente 60mm por fila)
        if ($pdf->GetY() > ($pdf->getPageHeight() - 60)) {
            $pdf->AddPage();
        }
        
        // Construir HTML para la fila de firmas
        $html = '<table border="0" cellpadding="5" cellspacing="0" width="100%" style="border-collapse: collapse; margin-bottom: 10px;">';
        $html .= '<tr>';
        
        foreach ($grupo as $firma) {
            $html .= '<td width="33%" valign="top" style="border: 0.5px solid #000; height: 80px;">';
            $html .= '<div style="height: 40px;"></div>'; // Espacio para firma
            $html .= '<div style="font-size: 10pt;">' . htmlspecialchars($firma['nombre']) . '</div>';
            $html .= '<div style="border-top: 0.5px solid #000; margin-top: 3px; padding-top: 2px; font-size: 10pt;">';
            $html .= htmlspecialchars($firma['cargo']);
            
            if (!empty($firma['linea_extra'])) {
                $html .= '<br>' . htmlspecialchars($firma['linea_extra']);
            }
            
            $html .= '</div></td>';
        }
        
        // Completar con celdas vacías si hay menos de 3 firmas
        while (count($grupo) < 3) {
            $html .= '<td width="33%"></td>';
            $grupo[] = null;
        }
        
        $html .= '</tr></table>';
        
        // Escribir en el PDF
        $pdf->writeHTML($html, true, false, true, false, '');
    }
}
}


$pdf->Output('PIAR_Anexo1_'.$piar['nombres'].'_'.$piar['apellidos'].'.pdf', 'I');