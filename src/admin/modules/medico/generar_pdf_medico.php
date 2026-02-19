<?php
session_start();
require_once '../../../../config/conexion.php';

// Intentar generar PDF si FPDF está instalado
$fpdfPath = dirname(__DIR__, 4) . '/lib/fpdf/fpdf.php';
if (file_exists($fpdfPath)) {
    require_once $fpdfPath;

    // Clase personalizada para PDF médico
    class PDF_Medico extends FPDF {
        var $primaryColor;
        var $secondaryColor;
        var $darkColor;
        
        function __construct() {
            parent::__construct('P', 'mm', 'A4');
            $this->primaryColor = array(255, 107, 53);   // #FF6B35
            $this->secondaryColor = array(42, 157, 143); // #2A9D8F
            $this->darkColor = array(38, 70, 83);        // #264653
        }
        
        // Cabecera
        function Header() {
            // Logo
            $logoPath = dirname(__DIR__, 4) . '/img/logo.png';
            if (file_exists($logoPath)) {
                $this->Image($logoPath, 10, 8, 25);
                $this->SetX(40);
            } else {
                $this->SetX(10);
            }
            
            // Título
            $this->SetFont('Arial', 'B', 16);
            $this->SetTextColor($this->darkColor[0], $this->darkColor[1], $this->darkColor[2]);
            $this->Cell(0, 10, 'REFUGIO CANINO', 0, 1);
            
            $this->SetFont('Arial', 'B', 14);
            $this->SetTextColor($this->primaryColor[0], $this->primaryColor[1], $this->primaryColor[2]);
            
            // Verificar si es una consulta específica o reporte general
            if (isset($_GET['id_consulta'])) {
                $this->Cell(0, 8, 'REPORTE DE CONSULTA MEDICA', 0, 1);
            } else {
                $this->Cell(0, 8, 'HISTORIAL MEDICO COMPLETO', 0, 1);
            }
            
            $this->SetFont('Arial', '', 9);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 5, 'Generado: ' . date('d/m/Y H:i'), 0, 1);
            
            // Línea decorativa
            $this->SetDrawColor($this->primaryColor[0], $this->primaryColor[1], $this->primaryColor[2]);
            $this->SetLineWidth(0.8);
            $this->Line(10, $this->GetY() + 2, 200, $this->GetY() + 2);
            
            $this->Ln(8);
        }
        
        // Pie de página
        function Footer() {
            $this->SetY(-15);
            $this->SetDrawColor(200, 200, 200);
            $this->SetLineWidth(0.3);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(2);
            
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 10, 'Página ' . $this->PageNo() . ' de {nb}', 0, 0, 'C');
            
            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(100, 100, 100);
            $this->SetY(-12);
            $this->Cell(0, 5, 'Sistema de Gestión Veterinaria - Refugio Canino © ' . date('Y'), 0, 0, 'C');
        }
        
        // Celda con estilo
        function CellStyled($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = 'L', $fill = false, $fontStyle = '', $textColor = null) {
            if ($textColor !== null) {
                $this->SetTextColor($textColor[0], $textColor[1], $textColor[2]);
            }
            
            if ($fontStyle != '') {
                $currentStyle = $this->FontStyle;
                $this->SetFont('', $fontStyle);
                parent::Cell($w, $h, $txt, $border, $ln, $align, $fill);
                $this->SetFont('', $currentStyle);
            } else {
                parent::Cell($w, $h, $txt, $border, $ln, $align, $fill);
            }
            
            $this->SetTextColor(0, 0, 0);
        }
        
        // Badge de estado
        function BadgeEstado($text, $estado) {
            $colors = [
                'sano' => array(209, 250, 229),          // verde
                'en_tratamiento' => array(254, 243, 199), // amarillo
                'grave' => array(254, 226, 226),          // rojo
                'recuperacion' => array(219, 234, 254),   // azul
                'observacion' => array(243, 232, 255)     // morado
            ];
            
            $textColors = [
                'sano' => array(6, 95, 70),
                'en_tratamiento' => array(146, 64, 14),
                'grave' => array(220, 38, 38),
                'recuperacion' => array(29, 78, 216),
                'observacion' => array(124, 58, 237)
            ];
            
            $bgColor = isset($colors[$estado]) ? $colors[$estado] : array(229, 231, 235);
            $txtColor = isset($textColors[$estado]) ? $textColors[$estado] : array(0, 0, 0);
            
            $x = $this->GetX();
            $y = $this->GetY();
            
            $this->SetFillColor($bgColor[0], $bgColor[1], $bgColor[2]);
            $this->SetDrawColor(200, 200, 200);
            $this->Rect($x, $y, 40, 8, 'DF');
            
            $this->SetXY($x, $y);
            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor($txtColor[0], $txtColor[1], $txtColor[2]);
            $this->Cell(40, 8, strtoupper($text), 0, 0, 'C');
            
            $this->SetTextColor(0, 0, 0);
            $this->SetXY($x + 40, $y);
        }
    }

    // Generar PDF
    try {
        header('Content-Type: application/pdf');
        
        if (isset($_GET['id_consulta'])) {
            // PDF de consulta específica
            header('Content-Disposition: attachment; filename="consulta_medica_' . date('Y-m-d') . '.pdf"');
            
            $id_consulta = intval($_GET['id_consulta']);
            
                $sql = "SELECT hm.*, a.nombre as nombre_animal, a.especie, a.raza, a.edad_meses AS edad,
                    u.nombre as nombre_usuario
                    FROM historial_medico hm
                    LEFT JOIN animales a ON hm.id_animal = a.id_animal
                    LEFT JOIN usuarios u ON hm.id_usuario = u.id_usuario
                    WHERE hm.id_consulta = ?";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id_consulta);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $consulta = $result->fetch_assoc();
                
                $pdf = new PDF_Medico();
                $pdf->AliasNbPages();
                $pdf->SetAutoPageBreak(true, 25);
                $pdf->AddPage();
                
                // Información del animal
                $pdf->SetFont('Arial', 'B', 12);
                $pdf->SetTextColor($pdf->darkColor[0], $pdf->darkColor[1], $pdf->darkColor[2]);
                $pdf->Cell(0, 10, 'INFORMACIÓN DEL PACIENTE', 0, 1);
                $pdf->Ln(2);
                
                $pdf->SetFont('Arial', '', 10);
                $pdf->Cell(60, 8, 'Nombre:', 0, 0);
                $pdf->SetFont('Arial', 'B', 10);
                $pdf->Cell(0, 8, $consulta['nombre_animal'], 0, 1);
                
                $pdf->SetFont('Arial', '', 10);
                $pdf->Cell(60, 8, 'Especie/Raza:', 0, 0);
                $pdf->Cell(0, 8, $consulta['especie'] . ' / ' . ($consulta['raza'] ?: 'No especificada'), 0, 1);
                
                $pdf->Cell(60, 8, 'Edad:', 0, 0);
                $pdf->Cell(0, 8, $consulta['edad'] ?: 'Desconocida', 0, 1);
                
                $pdf->Cell(60, 8, 'Estado de salud:', 0, 0);
                $pdf->BadgeEstado(strtoupper($consulta['estado_salud']), $consulta['estado_salud']);
                $pdf->Ln(10);
                
                // Información de la consulta
                $pdf->SetFont('Arial', 'B', 12);
                $pdf->SetTextColor($pdf->darkColor[0], $pdf->darkColor[1], $pdf->darkColor[2]);
                $pdf->Cell(0, 10, 'DETALLES DE LA CONSULTA', 0, 1);
                $pdf->Ln(2);
                
                $fecha = new DateTime($consulta['fecha_consulta']);
                $fecha_formateada = $fecha->format('d/m/Y H:i');
                
                $pdf->SetFont('Arial', '', 10);
                $pdf->Cell(60, 8, 'Fecha y hora:', 0, 0);
                $pdf->Cell(0, 8, $fecha_formateada, 0, 1);
                
                $pdf->Cell(60, 8, 'Veterinario:', 0, 0);
                $pdf->Cell(0, 8, $consulta['veterinario'], 0, 1);
                
                $proxima_val = $consulta['proximo_control'] ?? $consulta['proxima_cita'] ?? null;
                if ($proxima_val) {
                    $proxima = new DateTime($proxima_val);
                    $proxima_formateada = $proxima->format('d/m/Y H:i');
                    $pdf->Cell(60, 8, 'Próxima cita:', 0, 0);
                    $pdf->Cell(0, 8, $proxima_formateada, 0, 1);
                }
                
                $pdf->Cell(60, 8, 'Costo:', 0, 0);
                $pdf->Cell(0, 8, '$' . number_format($consulta['costo'], 2), 0, 1);
                $pdf->Ln(5);
                
                // Signos vitales
                $pdf->SetFont('Arial', 'B', 11);
                $pdf->SetTextColor($pdf->primaryColor[0], $pdf->primaryColor[1], $pdf->primaryColor[2]);
                $pdf->Cell(0, 10, 'SIGNOS VITALES', 0, 1);
                $pdf->Ln(2);
                
                $pdf->SetFont('Arial', '', 10);
                $pdf->Cell(40, 8, 'Peso:', 0, 0);
                $pdf->Cell(30, 8, ($consulta['peso'] ? $consulta['peso'] . ' kg' : '--'), 0, 0);
                
                $pdf->Cell(40, 8, 'Temperatura:', 0, 0);
                $pdf->Cell(0, 8, ($consulta['temperatura'] ? $consulta['temperatura'] . ' °C' : '--'), 0, 1);
                $pdf->Ln(8);
                
                // Diagnóstico
                $pdf->SetFont('Arial', 'B', 11);
                $pdf->SetTextColor($pdf->primaryColor[0], $pdf->primaryColor[1], $pdf->primaryColor[2]);
                $pdf->Cell(0, 10, 'DIAGNÓSTICO', 0, 1);
                $pdf->Ln(2);
                
                $pdf->SetFont('Arial', '', 10);
                $pdf->MultiCell(0, 6, $consulta['diagnostico']);
                $pdf->Ln(8);
                
                // Tratamiento
                $pdf->SetFont('Arial', 'B', 11);
                $pdf->SetTextColor($pdf->primaryColor[0], $pdf->primaryColor[1], $pdf->primaryColor[2]);
                $pdf->Cell(0, 10, 'TRATAMIENTO PRESCRITO', 0, 1);
                $pdf->Ln(2);
                
                $pdf->SetFont('Arial', '', 10);
                $pdf->MultiCell(0, 6, $consulta['tratamiento']);
                $pdf->Ln(8);
                
                // Observaciones
                if ($consulta['observaciones']) {
                    $pdf->SetFont('Arial', 'B', 11);
                    $pdf->SetTextColor($pdf->primaryColor[0], $pdf->primaryColor[1], $pdf->primaryColor[2]);
                    $pdf->Cell(0, 10, 'OBSERVACIONES', 0, 1);
                    $pdf->Ln(2);
                    
                    $pdf->SetFont('Arial', '', 10);
                    $pdf->MultiCell(0, 6, $consulta['observaciones']);
                    $pdf->Ln(8);
                }
                
                // Información del registro
                $pdf->SetFont('Arial', 'I', 9);
                $pdf->SetTextColor(150, 150, 150);
                $pdf->Cell(0, 8, 'Registrado por: ' . ($consulta['nombre_usuario'] ?: 'Sistema') . 
                          ' | Última actualización: ' . date('d/m/Y H:i', strtotime($consulta['fecha_actualizacion'])), 0, 1);
                
                // Firmas
                $pdf->Ln(15);
                $pdf->SetDrawColor(200, 200, 200);
                $pdf->SetLineWidth(0.3);
                $pdf->Line(30, $pdf->GetY(), 80, $pdf->GetY());
                $pdf->Line(110, $pdf->GetY(), 160, $pdf->GetY());
                $pdf->Ln(5);
                
                $pdf->SetFont('Arial', '', 9);
                $pdf->Cell(50, 5, 'Firma Veterinario', 0, 0, 'C');
                $pdf->Cell(30, 5, '', 0, 0);
                $pdf->Cell(50, 5, 'Firma Responsable', 0, 0, 'C');
                $pdf->Ln(10);
                
                $pdf->SetFont('Arial', 'B', 9);
                $pdf->Cell(50, 5, '__________________________', 0, 0, 'C');
                $pdf->Cell(30, 5, '', 0, 0);
                $pdf->Cell(50, 5, '__________________________', 0, 0, 'C');
                
                $pdf->Output('D', 'consulta_medica_' . date('Y-m-d') . '.pdf');
                
            } else {
                throw new Exception('Consulta no encontrada');
            }
            
        } else {
            // PDF del historial completo
            header('Content-Disposition: attachment; filename="historial_medico_' . date('Y-m-d') . '.pdf"');
            
            $sql = "SELECT hm.*, a.nombre as nombre_animal, a.especie, a.raza
                    FROM historial_medico hm
                    LEFT JOIN animales a ON hm.id_animal = a.id_animal
                    ORDER BY hm.fecha_consulta DESC";
            
            $result = $conn->query($sql);
            
            $pdf = new PDF_Medico();
            $pdf->AliasNbPages();
            $pdf->SetAutoPageBreak(true, 25);
            $pdf->AddPage();
            
            // Estadísticas
            $sql_total = "SELECT COUNT(*) as total FROM historial_medico";
            $sql_hoy = "SELECT COUNT(*) as hoy FROM historial_medico WHERE DATE(fecha_consulta) = CURDATE()";
            $sql_tratamiento = "SELECT COUNT(DISTINCT id_animal) as tratamiento FROM historial_medico WHERE estado_salud = 'en_tratamiento'";
            
            $total = $conn->query($sql_total)->fetch_assoc()['total'];
            $hoy = $conn->query($sql_hoy)->fetch_assoc()['hoy'];
            $tratamiento = $conn->query($sql_tratamiento)->fetch_assoc()['tratamiento'];
            
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->SetTextColor($pdf->darkColor[0], $pdf->darkColor[1], $pdf->darkColor[2]);
            $pdf->Cell(0, 10, 'RESUMEN ESTADISTICO', 0, 1);
            $pdf->Ln(2);
            
            // Mini cards de estadísticas
            $pdf->SetFillColor(255, 241, 242);
            $pdf->CellStyled(63, 15, 'TOTAL CONSULTAS', 1, 0, 'C', true, 'B');
            $pdf->SetFillColor(255, 251, 235);
            $pdf->CellStyled(63, 15, 'CONSULTAS HOY', 1, 0, 'C', true, 'B');
            $pdf->SetFillColor(239, 246, 255);
            $pdf->CellStyled(63, 15, 'EN TRATAMIENTO', 1, 0, 'C', true, 'B');
            $pdf->Ln();
            
            $pdf->SetFont('Arial', 'B', 16);
            $pdf->Cell(63, 15, $total, 1, 0, 'C');
            $pdf->Cell(63, 15, $hoy, 1, 0, 'C');
            $pdf->Cell(63, 15, $tratamiento, 1, 0, 'C');
            $pdf->Ln(20);
            
            // Tabla de historial
            $pdf->SetFont('Arial', 'B', 13);
            $pdf->SetTextColor($pdf->primaryColor[0], $pdf->primaryColor[1], $pdf->primaryColor[2]);
            $pdf->Cell(0, 10, 'HISTORIAL DE CONSULTAS', 0, 1);
            $pdf->Ln(2);
            
            // Encabezado de tabla
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetFillColor($pdf->darkColor[0], $pdf->darkColor[1], $pdf->darkColor[2]);
            $pdf->SetTextColor(255, 255, 255);
            
            $pdf->Cell(10, 8, '#', 1, 0, 'C', true);
            $pdf->Cell(25, 8, 'FECHA', 1, 0, 'C', true);
            $pdf->Cell(35, 8, 'ANIMAL', 1, 0, 'C', true);
            $pdf->Cell(25, 8, 'ESPECIE', 1, 0, 'C', true);
            $pdf->Cell(40, 8, 'VETERINARIO', 1, 0, 'C', true);
            $pdf->Cell(30, 8, 'DIAGNOSTICO', 1, 0, 'C', true);
            $pdf->Cell(30, 8, 'ESTADO', 1, 0, 'C', true);
            $pdf->Ln();
            
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('Arial', '', 9);
            
            if ($result->num_rows > 0) {
                $rowNum = 1;
                $fill = false;
                
                while($row = $result->fetch_assoc()) {
                    // Alternar color de fondo
                    $fill = !$fill;
                    if ($fill) {
                        $pdf->SetFillColor(250, 250, 250);
                    } else {
                        $pdf->SetFillColor(255, 255, 255);
                    }
                    
                    // Formatear fecha
                    $fecha = new DateTime($row['fecha_consulta']);
                    $fecha_formateada = $fecha->format('d/m/Y');
                    
                    // Truncar texto largo
                    $diagnostico = mb_substr($row['diagnostico'], 0, 30);
                    if (strlen($row['diagnostico']) > 30) {
                        $diagnostico .= '...';
                    }
                    
                    $animal = mb_substr($row['nombre_animal'], 0, 15);
                    if (strlen($row['nombre_animal']) > 15) {
                        $animal .= '...';
                    }
                    
                    // Número
                    $pdf->Cell(10, 8, $rowNum, 1, 0, 'C', $fill);
                    
                    // Fecha
                    $pdf->Cell(25, 8, $fecha_formateada, 1, 0, 'C', $fill);
                    
                    // Animal
                    $pdf->Cell(35, 8, $animal, 1, 0, 'L', $fill);
                    
                    // Especie
                    $pdf->Cell(25, 8, $row['especie'] ?: '--', 1, 0, 'C', $fill);
                    
                    // Veterinario
                    $pdf->Cell(40, 8, $row['veterinario'], 1, 0, 'L', $fill);
                    
                    // Diagnóstico
                     // Diagnóstico
                    $pdf->Cell(30, 8, $diagnostico, 1, 0, 'L', $fill);
                    
                    // Estado (con color) - CÓDIGO CORREGIDO
                    $estado_texto = '';
                    $color = [200, 200, 200]; // Color por defecto
                    
                    switch($row['estado_salud']) {
                        case 'sano': 
                            $estado_texto = 'SAN'; 
                            $color = [220, 255, 220];
                            break;
                        case 'en_tratamiento': 
                            $estado_texto = 'TRAT'; 
                            $color = [255, 255, 200];
                            break;
                        case 'grave': 
                            $estado_texto = 'GRA'; 
                            $color = [255, 220, 220];
                            break;
                        case 'recuperacion': 
                            $estado_texto = 'REC'; 
                            $color = [220, 240, 255];
                            break;
                        case 'observacion': 
                            $estado_texto = 'OBS'; 
                            $color = [255, 245, 220];
                            break;
                    }
                    
                    $pdf->SetFillColor($color[0], $color[1], $color[2]);
                    $pdf->SetFont('Arial', 'B', 8);
                    $pdf->Cell(30, 8, $estado_texto, 1, 0, 'C', true);
                    $pdf->Ln();
                    
                    $rowNum++;
                }
            } else {
                $pdf->SetFont('Arial', 'I', 11);
                $pdf->Cell(0, 10, 'No hay consultas registradas', 0, 1, 'C');
            }
            
            // Pie del reporte
            $pdf->Ln(15);
            $pdf->SetFont('Arial', '', 9);
            $pdf->SetTextColor(100, 100, 100);
            $pdf->Cell(0, 5, 'Reporte generado automaticamente por el Sistema de Gestion Veterinaria', 0, 1, 'C');
            $pdf->Cell(0, 5, 'Refugio Canino - ' . date('Y'), 0, 1, 'C');
            
            $pdf->Output('D', 'historial_medico_' . date('Y-m-d') . '.pdf');
        }
        
        exit;
        
    } catch (Exception $e) {
        error_log('Error generando PDF médico: ' . $e->getMessage());
        // Caer al HTML de respaldo
    }
}

// HTML de respaldo (si FPDF no está disponible)
header('Content-Type: text/html; charset=utf-8');

try {
    if (isset($_GET['id_consulta'])) {
        // HTML para consulta específica
        $id_consulta = intval($_GET['id_consulta']);
        
        $sql = "SELECT hm.*, a.nombre as nombre_animal, a.especie, a.raza, a.edad_meses AS edad,
                u.nombre as nombre_usuario
                FROM historial_medico hm
                LEFT JOIN animales a ON hm.id_animal = a.id_animal
                LEFT JOIN usuarios u ON hm.id_usuario = u.id_usuario
                WHERE hm.id_consulta = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_consulta);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $consulta = $result->fetch_assoc();
            
            $html = '
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Consulta Médica - Refugio Canino</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; }
                    .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #FF6B35; padding-bottom: 20px; }
                    .header h1 { color: #264653; margin: 0; }
                    .header h2 { color: #FF6B35; margin: 10px 0; }
                    .section { margin-bottom: 25px; }
                    .section-title { background: #f0f8ff; padding: 8px; font-weight: bold; border-left: 4px solid #2A9D8F; margin-bottom: 10px; }
                    .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; }
                    .info-item { margin-bottom: 10px; }
                    .info-label { font-weight: bold; color: #264653; display: inline-block; width: 150px; }
                    .badge { display: inline-block; padding: 3px 10px; border-radius: 15px; font-size: 0.8em; font-weight: bold; }
                    .badge-sano { background: #d1fae5; color: #065f46; }
                    .badge-tratamiento { background: #fef3c7; color: #92400e; }
                    .badge-grave { background: #fee2e2; color: #991b1b; }
                    .badge-recuperacion { background: #dbeafe; color: #1e40af; }
                    .badge-observacion { background: #f3e8ff; color: #6b21a8; }
                    .content-box { background: #f9fafb; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #FF6B35; }
                    .footer { text-align: center; margin-top: 50px; padding-top: 20px; border-top: 1px solid #ddd; }
                    @media print {
                        .no-print { display: none; }
                        body { margin: 10px; }
                        .section { page-break-inside: avoid; }
                    }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>REFUGIO CANINO</h1>
                    <h2>Reporte de Consulta Médica</h2>
                    <p>Generado: ' . date('d/m/Y H:i') . '</p>
                </div>
                
                <div class="no-print" style="margin-bottom: 20px;">
                    <button onclick="window.print()" style="padding: 10px 20px; background: #FF6B35; color: white; border: none; border-radius: 5px; cursor: pointer;">
                        <i class="fas fa-print"></i> Imprimir Reporte
                    </button>
                    <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                        <i class="fas fa-times"></i> Cerrar
                    </button>
                </div>
                
                <div class="section">
                    <div class="section-title">INFORMACIÓN DEL PACIENTE</div>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Nombre:</span>
                            <span>' . htmlspecialchars($consulta['nombre_animal']) . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Especie/Raza:</span>
                            <span>' . htmlspecialchars($consulta['especie']) . ' / ' . htmlspecialchars($consulta['raza'] ?: 'No especificada') . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Edad:</span>
                            <span>' . htmlspecialchars($consulta['edad'] ?: 'Desconocida') . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Estado de salud:</span>
                            <span class="badge badge-' . $consulta['estado_salud'] . '">' . strtoupper($consulta['estado_salud']) . '</span>
                        </div>
                    </div>
                </div>
                
                <div class="section">
                    <div class="section-title">DETALLES DE LA CONSULTA</div>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Fecha y hora:</span>
                            <span>' . date('d/m/Y H:i', strtotime($consulta['fecha_consulta'])) . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Veterinario:</span>
                            <span>' . htmlspecialchars($consulta['veterinario']) . '</span>
                        </div>';
            
            $proxima_html = $consulta['proximo_control'] ?? $consulta['proxima_cita'] ?? null;
            if ($proxima_html) {
                $html .= '
                        <div class="info-item">
                            <span class="info-label">Próxima cita:</span>
                            <span>' . date('d/m/Y H:i', strtotime($proxima_html)) . '</span>
                        </div>';
            }
            
            $html .= '
                        <div class="info-item">
                            <span class="info-label">Costo:</span>
                            <span>$' . number_format($consulta['costo'], 2) . '</span>
                        </div>
                    </div>
                </div>
                
                <div class="section">
                    <div class="section-title">SIGNOS VITALES</div>
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">Peso:</span>
                            <span>' . ($consulta['peso'] ? $consulta['peso'] . ' kg' : '--') . '</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Temperatura:</span>
                            <span>' . ($consulta['temperatura'] ? $consulta['temperatura'] . ' °C' : '--') . '</span>
                        </div>
                    </div>
                </div>
                
                <div class="section">
                    <div class="section-title">DIAGNÓSTICO</div>
                    <div class="content-box">
                        ' . nl2br(htmlspecialchars($consulta['diagnostico'])) . '
                    </div>
                </div>
                
                <div class="section">
                    <div class="section-title">TRATAMIENTO PRESCRITO</div>
                    <div class="content-box">
                        ' . nl2br(htmlspecialchars($consulta['tratamiento'])) . '
                    </div>
                </div>';
            
            if ($consulta['observaciones']) {
                $html .= '
                <div class="section">
                    <div class="section-title">OBSERVACIONES</div>
                    <div class="content-box">
                        ' . nl2br(htmlspecialchars($consulta['observaciones'])) . '
                    </div>
                </div>';
            }
            
            $html .= '
                <div class="footer">
                    <p style="margin-bottom: 30px;">_________________________________</p>
                    <p><strong>Veterinario Responsable</strong></p>
                    <p>' . htmlspecialchars($consulta['veterinario']) . '</p>
                    <p style="margin-top: 30px;">_________________________________</p>
                    <p><strong>Responsable del Refugio</strong></p>
                    <p>Refugio Canino - ' . date('Y') . '</p>
                    <p style="margin-top: 20px; font-size: 0.9em; color: #666;">
                        Registrado por: ' . htmlspecialchars($consulta['nombre_usuario'] ?: 'Sistema') . '<br>
                        Última actualización: ' . date('d/m/Y H:i', strtotime($consulta['fecha_actualizacion'])) . '
                    </p>
                </div>
                
                <script>
                    window.onload = function() {
                        // Auto-print opcional
                        // window.print();
                    };
                </script>
                
                <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            </body>
            </html>';
            
            echo $html;
        } else {
            echo "Consulta no encontrada";
        }
        
    } else {
        // HTML para historial completo
        $sql = "SELECT hm.*, a.nombre as nombre_animal, a.especie, a.raza
                FROM historial_medico hm
                LEFT JOIN animales a ON hm.id_animal = a.id_animal
                ORDER BY hm.fecha_consulta DESC
                LIMIT 100";
        
        $result = $conn->query($sql);
        
        $html = '
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Historial Médico - Refugio Canino</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #FF6B35; padding-bottom: 20px; }
                .header h1 { color: #264653; margin: 0; }
                .header h2 { color: #FF6B35; margin: 10px 0; }
                .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
                .stat-card { background: #f8fafb; padding: 15px; border-radius: 8px; text-align: center; border-left: 4px solid #2A9D8F; }
                .stat-value { font-size: 2em; font-weight: bold; color: #264653; }
                .stat-label { color: #6c757d; font-size: 0.9em; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th { background: #f5f5f5; text-align: left; padding: 10px; border: 1px solid #ddd; font-weight: bold; }
                td { padding: 8px; border: 1px solid #ddd; }
                .badge { display: inline-block; padding: 3px 8px; border-radius: 12px; font-size: 0.8em; font-weight: bold; }
                .badge-sano { background: #d1fae5; color: #065f46; }
                .badge-tratamiento { background: #fef3c7; color: #92400e; }
                .badge-grave { background: #fee2e2; color: #991b1b; }
                .badge-recuperacion { background: #dbeafe; color: #1e40af; }
                .badge-observacion { background: #f3e8ff; color: #6b21a8; }
                .footer { text-align: center; margin-top: 50px; padding-top: 20px; border-top: 1px solid #ddd; }
                @media print {
                    .no-print { display: none; }
                    body { margin: 10px; }
                    table { font-size: 0.9em; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>REFUGIO CANINO</h1>
                <h2>Reporte de Historial Médico</h2>
                <p>Generado: ' . date('d/m/Y H:i') . '</p>
            </div>
            
            <div class="no-print" style="margin-bottom: 20px;">
                <button onclick="window.print()" style="padding: 10px 20px; background: #FF6B35; color: white; border: none; border-radius: 5px; cursor: pointer;">
                    <i class="fas fa-print"></i> Imprimir Reporte
                </button>
                <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                    <i class="fas fa-times"></i> Cerrar
                </button>
            </div>';
        
        // Estadísticas
        $sql_total = "SELECT COUNT(*) as total FROM historial_medico";
        $sql_hoy = "SELECT COUNT(*) as hoy FROM historial_medico WHERE DATE(fecha_consulta) = CURDATE()";
        $sql_tratamiento = "SELECT COUNT(DISTINCT id_animal) as tratamiento FROM historial_medico WHERE estado_salud = 'en_tratamiento'";
        $sql_veterinarios = "SELECT COUNT(DISTINCT veterinario) as veterinarios FROM historial_medico";
        
        $total = $conn->query($sql_total)->fetch_assoc()['total'];
        $hoy = $conn->query($sql_hoy)->fetch_assoc()['hoy'];
        $tratamiento = $conn->query($sql_tratamiento)->fetch_assoc()['tratamiento'];
        $veterinarios = $conn->query($sql_veterinarios)->fetch_assoc()['veterinarios'];
        
        $html .= '
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-value">' . $total . '</div>
                    <div class="stat-label">Total Consultas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . $hoy . '</div>
                    <div class="stat-label">Consultas Hoy</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . $tratamiento . '</div>
                    <div class="stat-label">En Tratamiento</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value">' . $veterinarios . '</div>
                    <div class="stat-label">Veterinarios</div>
                </div>
            </div>';
        
        if ($result->num_rows > 0) {
            $html .= '
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Fecha</th>
                        <th>Animal</th>
                        <th>Especie</th>
                        <th>Veterinario</th>
                        <th>Diagnóstico</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>';
            
            $contador = 1;
            while($row = $result->fetch_assoc()) {
                // Truncar diagnóstico
                $diagnostico = $row['diagnostico'];
                if (strlen($diagnostico) > 50) {
                    $diagnostico = substr($diagnostico, 0, 50) . '...';
                }
                
                $html .= '
                    <tr>
                        <td>' . $contador . '</td>
                        <td>' . date('d/m/Y', strtotime($row['fecha_consulta'])) . '</td>
                        <td>' . htmlspecialchars($row['nombre_animal']) . '</td>
                        <td>' . htmlspecialchars($row['especie']) . '</td>
                        <td>' . htmlspecialchars($row['veterinario']) . '</td>
                        <td>' . htmlspecialchars($diagnostico) . '</td>
                        <td><span class="badge badge-' . $row['estado_salud'] . '">' . strtoupper($row['estado_salud']) . '</span></td>
                    </tr>';
                
                $contador++;
            }
            
            $html .= '
                </tbody>
            </table>';
        } else {
            $html .= '<p>No hay consultas registradas</p>';
        }
        
        $html .= '
            <div class="footer">
                <p>_________________________________</p>
                <p>Responsable del Historial Médico</p>
                <p>Refugio Canino - ' . date('Y') . '</p>
            </div>
            
            <script>
                window.onload = function() {
                    // Auto-print opcional
                    // window.print();
                };
            </script>
            
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        </body>
        </html>';
        
        echo $html;
    }
    
} catch (Exception $e) {
    echo "Error al generar reporte: " . $e->getMessage();
}

$conn->close();
?>