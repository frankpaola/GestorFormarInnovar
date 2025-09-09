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
    header('Location: ../atenciones_padres.php');
    exit;
}

$atencionId = intval($_GET['id']);

// Obtener información principal
$stmt = $pdo->prepare("
    SELECT ap.*, e.nombres, e.apellidos 
    FROM atenciones_padres ap
    JOIN estudiantes e ON ap.estudiante_documento = e.documento
    WHERE ap.id = ?
");
$stmt->execute([$atencionId]);
$atencion = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$atencion) {
    $_SESSION['error'] = "Atención no encontrada";
    header('Location: ../atenciones_padres.php');
    exit;
}

// Obtener asistentes
$stmtAsistentes = $pdo->prepare("
    SELECT * FROM atenciones_padres_asistentes WHERE atencion_id = ?
");
$stmtAsistentes->execute([$atencionId]);
$asistentes = $stmtAsistentes->fetchAll(PDO::FETCH_ASSOC);

// Obtener firmas
$stmtFirmas = $pdo->prepare("
    SELECT * FROM atenciones_padres_firmas WHERE atencion_id = ?
");
$stmtFirmas->execute([$atencionId]);
$firmas = $stmtFirmas->fetchAll(PDO::FETCH_ASSOC);

// Crear clase PDF
class MYPDF extends TCPDF {
    public function Header() {
        $image_file = BASE_DIR . 'assets/img/encabezado_padres.png';
        if (file_exists($image_file)) {
            $this->Image($image_file, 24, 10, 162, '0', 'PNG', '', 'T', false, 300);
        }
    }
    
    public function Footer() {
        $this->SetY(-29);
        
        // Agregar imagen de pie de página
        $footer_image = BASE_DIR . 'assets/img/pie_pagina.png';
        if (file_exists($footer_image)) {
            $this->Image($footer_image, 25, $this->GetY(), 160, 30, 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
    }
}

$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Institución Educativa');
$pdf->SetTitle('Atención a Padres - '.$atencion['nombres'].' '.$atencion['apellidos']);
$pdf->SetMargins(25, 40, 25);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(20);
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
$pdf->SetFont('arialn', '', 10);

$pdf->AddPage();

// 1) Fecha, hora, grado
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(20, 6, 'FECHA:', 0, 0);
$pdf->SetFont('arialn', '', 10);
$fecha_formateada = date('d/m/Y', strtotime($atencion['fecha']));
$pdf->Cell(50, 6, $fecha_formateada, 0, 0);

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(15, 6, 'HORA:', 0, 0);
$pdf->SetFont('arialn', '', 10);
$hora_formateada = date('g:ia', strtotime($atencion['hora']));
$pdf->Cell(40, 6, $hora_formateada, 0, 0);

$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(15, 6, 'GRADO:', 0, 0);
$pdf->SetFont('arialn', '', 10);
$pdf->Cell(0, 6, $atencion['grado'], 0, 1);

// 2) Nombre del estudiante
$pdf->Ln(2);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(55, 6, 'NOMBRE DEL ESTUDIANTE:', 0, 0);
$pdf->SetFont('arialn', '', 10);
$pdf->Cell(0, 6, $atencion['nombres'].' '.$atencion['apellidos'], 0, 1);

// 3) Asistentes
$pdf->Ln(2);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'NOMBRE DE LOS ASISTENTES Y ROL EN LA INSTITUCIÓN:', 0, 1);
$pdf->SetFont('arialn', '', 10);
foreach ($asistentes as $asistente) {
    $pdf->Cell(0, 6, $asistente['nombre'].' - '.$asistente['rol'], 0, 1);
}

// 4) Motivo
$pdf->Ln(2);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'MOTIVO DE LA REUNIÓN:', 0, 1);
$pdf->SetFont('arialn', '', 10);
$motivos = ['Convivencia', 'Académico', 'Orientación Escolar', 'Administrativo'];
foreach ($motivos as $motivo) {
    $pdf->Cell(45, 6, ($atencion['motivo'] === $motivo ? '_x_' : '__').' '.$motivo, 0, 0);
}
$pdf->Ln();

// 5) Descripción del motivo
$pdf->Ln(2);
$pdf->SetFont('arialn', '', 10);
$pdf->MultiCell(0, 6, $atencion['descripcion_motivo'], 0, 'L');

// 6) Descripción general
$pdf->Ln(2);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'DESCRIPCIÓN DE LA REUNIÓN:', 0, 1);
$pdf->SetFont('arialn', '', 10);
$pdf->MultiCell(0, 6, $atencion['descripcion'], 0, 'L');

// 7) Firmas en formato de cuadro
$pdf->Ln(4);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(0, 6, 'En constancia firman:', 0, 1);

$columnas = 3; // columnas por fila
$anchoCol = ($pdf->getPageWidth() - $pdf->getMargins()['left'] - $pdf->getMargins()['right']) / $columnas;
$altoCaja = 28; // altura de cada cuadro
$i = 0;

foreach ($firmas as $firma) {
    $x = $pdf->GetX();
    $y = $pdf->GetY();

    // Dibujar borde
    $pdf->Rect($x, $y, $anchoCol, $altoCaja);

    // Nombre
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetXY($x + 2, $y + 2);
    $pdf->Cell(15, 5, 'Nombre:', 0, 0);
    $pdf->SetFont('arialn', '', 9);
    $pdf->Cell($anchoCol - 24, 5, $firma['nombre'], 0, 1);

    // Rol
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetXY($x + 2, $y + 8);
    $pdf->Cell(15, 5, 'Rol:', 0, 0);
    $pdf->SetFont('arialn', '', 9);
    $pdf->Cell($anchoCol - 17, 5, $firma['rol'], 0, 1);

    // NUIP
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetXY($x + 2, $y + 14);
    $pdf->Cell(15, 5, 'NUIP:', 0, 0);
    $pdf->SetFont('arialn', '', 9);
    $pdf->Cell($anchoCol - 20, 5, $firma['nuip'], 0, 1);

    // Firma
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetXY($x + 2, $y + 20);
    $pdf->Cell(15, 5, 'Firma:', 0, 1);
    $pdf->Line($x + 17, $y + 25, $x + $anchoCol - 2, $y + 25);

    // Mover posición
    $i++;
    if ($i % $columnas == 0) {
        $pdf->SetXY($pdf->getMargins()['left'], $y + $altoCaja); // Salto justo debajo
    } else {
        $pdf->SetXY($x + $anchoCol, $y); // Siguiente columna
    }
}

$pdf->Output('atencion_padres_'.$atencion['id'].'.pdf', 'I');