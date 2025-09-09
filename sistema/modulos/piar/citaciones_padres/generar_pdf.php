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
    header('Location: ../citaciones_padres.php');
    exit;
}

$citacionId = intval($_GET['id']);

// Obtener datos de la citación
$stmt = $pdo->prepare("
    SELECT c.*, e.nombres, e.apellidos
    FROM citaciones_padres c
    JOIN estudiantes e ON c.estudiante_documento = e.documento
    WHERE c.id = ?
");
$stmt->execute([$citacionId]);
$citacion = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$citacion) {
    $_SESSION['error'] = "Citación no encontrada";
    header('Location: ../citaciones_padres.php');
    exit;
}

// Función para formatear fecha en español
function fecha_es($fecha) {
    $meses = [
        'January' => 'enero',
        'February' => 'febrero',
        'March' => 'marzo',
        'April' => 'abril',
        'May' => 'mayo',
        'June' => 'junio',
        'July' => 'julio',
        'August' => 'agosto',
        'September' => 'septiembre',
        'October' => 'octubre',
        'November' => 'noviembre',
        'December' => 'diciembre'
    ];
    $dt = new DateTime($fecha);
    $dia = $dt->format('j');
    $mes = $meses[$dt->format('F')];
    $anio = $dt->format('Y');
    return "$dia de $mes de $anio";
}

// Clase PDF personalizada
class MYPDF extends TCPDF {
    public function Header() {
        $image_file = BASE_DIR . 'assets/img/encabezado_padres.png';
        if (file_exists($image_file)) {
            $this->Image($image_file, 24, 10, 162, '0', 'PNG', '', 'T', false, 300);
        }
    }

    public function Footer() {
        $this->SetY(-35);
        $this->SetFont('helvetica', 'B', 10);
        $this->MultiCell(0, 5, 
            "Finca Bella Vista – Vereda Cucharal Vía Novillero\n".
            "Fusagasugá Cundinamarca.\n".
            "Celular: 321 2473506\n".
            "colegiofusa@formarinnovar.com",
            0, 'C'
        );
    }
}

$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->SetMargins(25, 40, 25);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(20);
$pdf->SetAutoPageBreak(TRUE, 20);
$pdf->SetFont('helvetica', '', 11);

$pdf->AddPage();

// Fecha y ciudad
$pdf->Cell(0, 6, $citacion['ciudad'].', '.fecha_es($citacion['fecha']), 0, 1);
$pdf->Ln(18);

// Destinatarios
$pdf->Cell(0, 6, 'Señores', 0, 1);
$pdf->Cell(0, 6, $citacion['padre1_nombre'], 0, 1);
if (!empty($citacion['padre2_nombre'])) {
    $pdf->Cell(0, 6, $citacion['padre2_nombre'], 0, 1);
}
$pdf->Cell(0, 6, $citacion['ciudad'], 0, 1);
$pdf->Ln(12);

// Asunto alineado a la derecha
$pdf->SetFont('helvetica', '', 11);
$pdf->Cell(0, 6, 'Asunto: '.$citacion['asunto'], 0, 1, 'R');
$pdf->Ln(12);

// Contenido
$pdf->SetFont('helvetica', '', 11);
$pdf->MultiCell(0, 6, $citacion['contenido'], 0, 'J');
$pdf->Ln(40);

// Firma centrada
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 6, strtoupper($citacion['firmante_nombre']), 0, 1, 'C');
$pdf->SetFont('helvetica', '', 11);
$pdf->Cell(0, 6, $citacion['firmante_rol'], 0, 1, 'C');

$pdf->Output('citacion_'.$citacion['id'].'.pdf', 'I');
