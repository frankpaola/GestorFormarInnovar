<?php
// pdf_admisiones.php
require_once '../../config/paths.php';
require_once CORE_DIR . 'auth.php';
require_once CORE_DIR . 'db.php';
require_once CORE_DIR . 'sedes.php';

verificarRol(['superusuario','coordinador','rectoria','gerencia','secretaria']);
date_default_timezone_set('America/Bogota');

$tcpdf_path = BASE_DIR . 'vendor/tecnickcom/tcpdf/tcpdf.php';
if (!file_exists($tcpdf_path)) {
    die("Error: No se encuentra TCPDF en: " . $tcpdf_path);
}
require_once $tcpdf_path;

class PDFAdmisiones extends TCPDF {
    public function Header() {
        // Logo más grande - 40mm de ancho
        $logo_path = BASE_DIR . 'assets/img/colegio_logo.png';
        $leftMargin = 15;
        
        if (file_exists($logo_path)) {
            // Logo más grande - 40mm de ancho
            $this->Image($logo_path, $leftMargin, 8, 40, '', 'PNG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        }
        
        // Calcular posición centrada para el texto
        $pageWidth = $this->getPageWidth();
        $centerX = $pageWidth / 2;
        
        // Títulos centradosS
        $this->SetFont('helvetica', 'B', 16);
        $this->SetY(10);
        $this->Cell(0, 8, 'FORMAR INNOVAR COLEGIO CAMPESTRE', 0, 1, 'C', 0, '', 0);
        
        $this->SetFont('helvetica', '', 12);
        $this->Cell(0, 6, 'Informe de Seguimiento de Admisiones', 0, 1, 'C', 0, '', 0);

        // Línea azul institucional (debajo del header)
        $this->SetDrawColor(37, 99, 235);
        $this->SetLineWidth(1);
        $this->Line($leftMargin, 30, $this->getPageWidth() - $this->getMargins()['right'], 30);

        $this->SetY(34);
    }

    public function Footer() {
        $this->SetY(-12);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(100,100,100);
        $this->Cell(0, 10, 'Página '.$this->getAliasNumPage().' de '.$this->getAliasNbPages(), 0, 0, 'C');
    }
}

/**
 * Dibuja fila con celdas que pueden contener varias líneas.
 * Usa getStringHeight para calcular altura máxima y dibujar todas las celdas con la misma altura.
 */
function rowMultiCell(TCPDF $pdf, array $widths, array $texts, array $aligns = [], $fill = false) {
    $nb = count($texts);
    // calcular alturas necesarias por celda
    $heights = [];
    for ($i=0; $i<$nb; $i++) {
        $w = $widths[$i];
        $txt = $texts[$i] ?? '';
        // getStringHeight($w, $txt) devuelve la altura en mm necesaria
        $h = $pdf->getStringHeight($w, $txt, false, true, '', 0);
        // asegurar mínima altura (ej: 6)
        $heights[] = max(6, $h + 1); // +1 para margen interno
    }
    $rowHeight = max($heights);

    // dibujar cada celda con MultiCell usando la altura calculada
    for ($i=0; $i<$nb; $i++) {
        $w = $widths[$i];
        $a = $aligns[$i] ?? 'L';
        // Guardar posición X e Y para ajustar manualmente la celda
        $x = $pdf->GetX();
        $y = $pdf->GetY();
        // Dibujar celda (MultiCell) con borde 1 y relleno según $fill
        $pdf->MultiCell($w, $rowHeight, $texts[$i], 1, $a, $fill ? 1 : 0, 0, '', '', true, 0, false, true, $rowHeight, 'M');
        // Mover a la posición X + w (MultiCell con ln=0 ya movió el cursor)
    }
    // Al final de la fila, saltar línea
    $pdf->Ln($rowHeight);
}

function exportarPDF($pdo, $sede_usuario, $filtros) {
    // Construir WHERE dinámico
    $where = [];
    $params = [];
    if ($sede_usuario !== 'Todas') {
        $where[] = "sede = ?";
        $params[] = $sede_usuario;
    } elseif (!empty($filtros['sede'])) {
        $where[] = "sede = ?";
        $params[] = $filtros['sede'];
    }

    $map = [
        'acudiente' => 'nombre_acudiente',
        'estudiante' => 'nombre_estudiante',
        'grado' => 'grado_aspira',
        'formulario' => 'formulario',
        'entrevista' => 'entrevista',
        'psicologico' => 'examen_psicologico',
        'coordinacion' => 'examen_coordinacion',
        'aprobado' => 'aprobado'
    ];
    foreach ($map as $k => $col) {
        if (!empty($filtros[$k])) {
            if (in_array($k, ['acudiente','estudiante'])) {
                $where[] = "$col LIKE ?";
                $params[] = '%'.$filtros[$k].'%';
            } else {
                $where[] = "$col = ?";
                $params[] = $filtros[$k];
            }
        }
    }

    $sql = "SELECT * FROM admisiones";
    if ($where) $sql .= " WHERE ".implode(" AND ", $where);
    $sql .= " ORDER BY fecha_inscripcion DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $admisiones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Crear PDF en horizontal para más ancho
    $pdf = new PDFAdmisiones('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('Formar Innovar Colegio Campestre');
    $pdf->SetAuthor('Sistema de Admisiones');
    $pdf->SetTitle('Informe de Seguimiento de Admisiones');
    // Márgenes amplios y simétricos
    $leftMargin = 15;
    $rightMargin = 15;
    $topMargin = 35;
    $pdf->SetMargins($leftMargin, $topMargin, $rightMargin);
    $pdf->SetHeaderMargin(10);
    $pdf->SetFooterMargin(12);
    $pdf->SetAutoPageBreak(TRUE, 18);
    $pdf->AddPage();

    // ancho útil para la tabla
    $pageWidth = $pdf->getPageWidth();
    $margins = $pdf->getMargins();
    $usableWidth = $pageWidth - $margins['left'] - $margins['right'];

    // Mostrar fecha y sede (alineado derecha e izquierda)
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor(70,70,70);
    $pdf->Cell(0, 6, 'Generado: '.date('d/m/Y g:i A'), 0, 1, 'R');

    $pdf->Ln(2);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->SetTextColor(30,30,30);
    $pdf->Cell(0, 4, 'Filtros Aplicados:', 0, 1, 'L');
    $pdf->SetFont('helvetica', '', 10);

    $textoFiltros = [];
    if ($sede_usuario !== 'Todas') $textoFiltros[] = "Sede: ".$sede_usuario;
    elseif (!empty($filtros['sede'])) $textoFiltros[] = "Sede: ".$filtros['sede'];
    if (!empty($filtros['acudiente'])) $textoFiltros[] = "Acudiente: ".$filtros['acudiente'];
    if (!empty($filtros['estudiante'])) $textoFiltros[] = "Estudiante: ".$filtros['estudiante'];
    if (!empty($filtros['grado'])) $textoFiltros[] = "Grado: ".$filtros['grado'];

    $pdf->MultiCell(0, 6, $textoFiltros ? implode(', ', $textoFiltros) : 'Ninguno', 0, 'L', 0, 1);

    $pdf->Ln(6);

    // Mostrar total de registros solamente
    $total = count($admisiones);
    $pdf->SetFont('helvetica', 'B', 11);
    $pdf->Cell(0, 3, "Total de registros: $total", 0, 1, 'L');
    $pdf->Ln(4);

    // Si hay datos, mostramos la tabla
    if ($total > 0) {
        // Definir proporciones relativas de columnas (suma = 1) - ajustadas para agregar celular y correo
        $ratios = [
            0.12, // Acudiente
            0.12, // Estudiante
            0.07, // Celular
            0.12, // Correo
            0.06, // Grado
            0.05, // Formulario
            0.05, // Entrevista
            0.05, // Psicológico
            0.05, // Coordinación
            0.08, // Aprobado
            0.08, // Fecha
            0.15  // Observaciones
        ];
        // Convertir a anchos en mm según usableWidth
        $widths = array_map(function($r) use ($usableWidth) {
            return round($r * $usableWidth, 1);
        }, $ratios);

        // Cabecera de tabla
        $pdf->SetFillColor(37, 99, 235);
        $pdf->SetTextColor(255,255,255);
        $pdf->SetFont('helvetica', 'B', 8);
        $headers = [
            'Acudiente',
            'Estudiante', 
            'Celular',
            'Correo',
            'Grado',
            'Formul',
            'Entrev',
            'Psicol',
            'Coord',
            'Aprobado',
            'Fecha',
            'Observaciones'
        ];
        // Dibujar cabecera usando rowMultiCell para que quede consistente
        rowMultiCell($pdf, $widths, $headers, array_fill(0, count($headers), 'C'), true);

        // reset colores para datos
        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(0,0,0);
        $fill = false;

        // Dibujar filas
        foreach ($admisiones as $row) {
            // preparar textos (asegurar índices)
            $texts = [];
            $texts[] = $row['nombre_acudiente'] ?? '-';
            $texts[] = $row['nombre_estudiante'] ?? '-';
            $texts[] = $row['celular'] ?? '-';
            $texts[] = $row['correo_electronico'] ?? '-';
            $texts[] = $row['grado_aspira'] ?? '-';
            $texts[] = $row['formulario'] ?? '-';
            $texts[] = $row['entrevista'] ?? '-';
            $texts[] = $row['examen_psicologico'] ?? '-';
            $texts[] = $row['examen_coordinacion'] ?? '-';
            $texts[] = $row['aprobado'] ?? '-';
            $texts[] = !empty($row['fecha_inscripcion']) ? date('d/m/Y', strtotime($row['fecha_inscripcion'])) : '-';
            $texts[] = $row['observaciones'] ?: '-';

            // Antes de dibujar la fila, verificar si hay espacio suficiente; si no, agregar nueva página y repetir cabecera
            $currentY = $pdf->GetY();
            $remaining = $pdf->getPageHeight() - $pdf->getMargins()['bottom'] - $currentY;
            // estimación mínima de la altura de la fila (puede crecer por textos largos)
            $minRowHeight = 8;
            if ($remaining < $minRowHeight + 20) {
                $pdf->AddPage();
                // Redibujar cabecera en nueva página
                $pdf->SetFillColor(37, 99, 235);
                $pdf->SetTextColor(255,255,255);
                $pdf->SetFont('helvetica', 'B', 8);
                rowMultiCell($pdf, $widths, $headers, array_fill(0, count($headers), 'C'), true);
                $pdf->SetFont('helvetica', '', 8);
                $pdf->SetTextColor(0,0,0);
            }

            // Alternar relleno suave
            $pdf->SetFillColor($fill ? 245 : 255, $fill ? 245 : 255, $fill ? 245 : 255);
            // Dibujar fila (centrado en algunas columnas)
            $aligns = ['L','L','C','L','C','C','C','C','C','C','C','L'];
            rowMultiCell($pdf, $widths, $texts, $aligns, $fill);
            $fill = !$fill;
        }
    } else {
        $pdf->SetFont('helvetica', 'I', 10);
        $pdf->Cell(0, 10, 'No hay datos para mostrar con los filtros aplicados.', 0, 1, 'C');
    }

    $pdf->Output('informe_admisiones_'.date('Y-m-d').'.pdf', 'D');
}

// Ejecutar
$usuario_id = $_SESSION['usuario_id'] ?? null;
$sede_usuario = obtenerSedeUsuario($usuario_id, $pdo);
exportarPDF($pdo, $sede_usuario, $_GET);
?>