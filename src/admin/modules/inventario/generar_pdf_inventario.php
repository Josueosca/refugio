<?php
session_start();
require_once '../../../../config/conexion.php';

// Intentar generar PDF si FPDF está instalado en lib/fpdf/
$fpdfPath = dirname(__DIR__, 4) . '/lib/fpdf/fpdf.php';
if (file_exists($fpdfPath)) {
    require_once $fpdfPath;

    // Crear clase personalizada para extender FPDF con funcionalidades adicionales
    class PDF_Inventario extends FPDF {
        // Variables para el logo
        var $logoPath;
        var $headerColor;
        var $primaryColor;
        var $secondaryColor;
        var $darkColor;
        
        function __construct() {
            parent::__construct('P', 'mm', 'A4');
            $this->logoPath = dirname(__DIR__, 4) . '/img/logo.png'; // Ajusta la ruta según tu estructura
            $this->headerColor = array(255, 107, 53); // #FF6B35
            $this->primaryColor = array(255, 107, 53); // #FF6B35
            $this->secondaryColor = array(42, 157, 143); // #2A9D8F
            $this->darkColor = array(38, 70, 83); // #264653
        }
        
        // Cabecera de página
        function Header() {
            // Logo (si existe)
            if (file_exists($this->logoPath)) {
                $this->Image($this->logoPath, 10, 8, 25);
                $this->SetX(40);
            } else {
                $this->SetX(10);
            }
            
            // Título principal
            $this->SetFont('Arial', 'B', 16);
            $this->SetTextColor($this->darkColor[0], $this->darkColor[1], $this->darkColor[2]);
            $this->Cell(0, 10, 'REFUGIO CANINO', 0, 1);
            
            // Subtítulo
            $this->SetFont('Arial', 'B', 14);
            $this->SetTextColor($this->headerColor[0], $this->headerColor[1], $this->headerColor[2]);
            $this->Cell(0, 8, 'REPORTE DE INVENTARIO', 0, 1);
            
            // Información de generación
            $this->SetFont('Arial', '', 9);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 5, 'Generado: ' . date('d/m/Y H:i'), 0, 1);
            
            // Línea decorativa
            $this->SetDrawColor($this->headerColor[0], $this->headerColor[1], $this->headerColor[2]);
            $this->SetLineWidth(0.8);
            $this->Line(10, $this->GetY() + 2, 200, $this->GetY() + 2);
            
            // Espacio después del header
            $this->Ln(8);
        }
        
        // Pie de página
        function Footer() {
            // Posición a 1.5 cm del final
            $this->SetY(-15);
            
            // Línea separadora
            $this->SetDrawColor(200, 200, 200);
            $this->SetLineWidth(0.3);
            $this->Line(10, $this->GetY(), 200, $this->GetY());
            $this->Ln(2);
            
            // Número de página
            $this->SetFont('Arial', 'I', 8);
            $this->SetTextColor(150, 150, 150);
            $this->Cell(0, 10, 'Página ' . $this->PageNo() . ' de {nb}', 0, 0, 'C');
            
            // Información del refugio
            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(100, 100, 100);
            $this->SetY(-12);
            $this->Cell(0, 5, 'Sistema de Gestión - Refugio Canino © ' . date('Y'), 0, 0, 'C');
        }
        
        // Celda con estilo personalizado
        function CellStyled($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = 'L', $fill = false, $link = '', $fontStyle = '', $textColor = array(0,0,0), $bgColor = null) {
            // Establecer color de texto
            $this->SetTextColor($textColor[0], $textColor[1], $textColor[2]);
            
            // Establecer color de fondo si se especifica
            if ($bgColor !== null) {
                $this->SetFillColor($bgColor[0], $bgColor[1], $bgColor[2]);
                $fill = true;
            }
            
            // Establecer estilo de fuente
            if ($fontStyle != '') {
                $currentStyle = $this->FontStyle;
                $this->SetFont('', $fontStyle);
                parent::Cell($w, $h, $txt, $border, $ln, $align, $fill, $link);
                $this->SetFont('', $currentStyle);
            } else {
                parent::Cell($w, $h, $txt, $border, $ln, $align, $fill, $link);
            }
            
            // Restaurar color de texto a negro
            $this->SetTextColor(0, 0, 0);
        }
        
        // Crear badge/tag visual para estado: dibuja una celda rellena sin usar Ellipse
        function BadgeCell($w, $h, $text, $type = 'disponible', $border = 1, $align = 'C') {
            $colors = [
                'disponible' => array(209, 250, 229), // verde claro
                'bajo-stock' => array(254, 243, 199), // amarillo claro
                'agotado' => array(254, 226, 226),   // rojo claro
                'vencido' => array(229, 231, 235)    // gris
            ];
            $textColors = [
                'disponible' => array(6, 95, 70),    // verde oscuro
                'bajo-stock' => array(146, 64, 14),  // amarillo oscuro
                'agotado' => array(220, 38, 38),     // rojo
                'vencido' => array(107, 114, 128)    // gris oscuro
            ];

            $bgColor = isset($colors[$type]) ? $colors[$type] : array(229, 231, 235);
            $txtColor = isset($textColors[$type]) ? $textColors[$type] : array(0, 0, 0);

            $x = $this->GetX();
            $y = $this->GetY();

            $this->SetFillColor($bgColor[0], $bgColor[1], $bgColor[2]);
            $this->SetDrawColor(200, 200, 200);
            $this->Rect($x, $y, $w, $h, 'DF');

            $this->SetXY($x, $y + ($h - 6) / 2);
            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor($txtColor[0], $txtColor[1], $txtColor[2]);
            $this->Cell($w, 6, strtoupper($text), 0, 0, $align);

            $this->SetTextColor(0, 0, 0);
            $this->SetXY($x + $w, $y);
        }
        
        // Rectángulo redondeado (función auxiliar)
        // Nota: FPDF base no tiene métodos para dibujar elipses; usar una versión segura
        // que dibuja un rectángulo simple como fallback para evitar errores.
        function RoundedRect($x, $y, $w, $h, $r, $style = '') {
            // Si la clase tiene un método Ellipse (extensión), se podría implementar
            // la versión redondeada. Para compatibilidad, dibujamos un rectángulo simple.
            $this->Rect($x, $y, $w, $h, $style);
        }
        
        // Crear badge de tipo
        function TipoBadge($text, $w = 20, $h = 8) {
            $tipoColors = [
                'medicamento' => array(219, 234, 254), // azul claro
                'alimento' => array(209, 250, 229),    // verde claro
                'insumo' => array(243, 232, 255),      // morado claro
                'higiene' => array(254, 243, 199),     // amarillo claro
                'equipo' => array(224, 231, 255),      // indigo claro
                'donacion' => array(252, 231, 243)     // rosa claro
            ];
            
            $tipoTextColors = [
                'medicamento' => array(29, 78, 216),   // azul oscuro
                'alimento' => array(6, 95, 70),        // verde oscuro
                'insumo' => array(124, 58, 237),       // morado
                'higiene' => array(146, 64, 14),       // amarillo oscuro
                'equipo' => array(55, 48, 163),        // indigo oscuro
                'donacion' => array(157, 23, 77)       // rosa oscuro
            ];
            
            $tipoNombres = [
                'medicamento' => 'MEDICAMENTO',
                'alimento' => 'ALIMENTO',
                'insumo' => 'INSUMO',
                'higiene' => 'HIGIENE',
                'equipo' => 'EQUIPO',
                'donacion' => 'DONACIÓN'
            ];
            
            $displayText = isset($tipoNombres[$text]) ? $tipoNombres[$text] : strtoupper($text);
            $bgColor = isset($tipoColors[$text]) ? $tipoColors[$text] : array(229, 231, 235);
            $txtColor = isset($tipoTextColors[$text]) ? $tipoTextColors[$text] : array(0, 0, 0);
            
            // Dibujar como una celda rellena con borde para que se ajuste exactamente
            $this->SetFillColor($bgColor[0], $bgColor[1], $bgColor[2]);
            $this->SetDrawColor(200, 200, 200);
            $this->SetFont('Arial', 'B', 8);
            $this->SetTextColor($txtColor[0], $txtColor[1], $txtColor[2]);
            $this->Cell($w, $h, $displayText, 1, 0, 'C', true);
            // Restaurar color
            $this->SetTextColor(0, 0, 0);
        }
    }

    // Generar PDF profesional
    try {
        $sql = "SELECT * FROM inventario ORDER BY tipo, nombre";
        $result = $conn->query($sql);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="inventario_refugio_' . date('Y-m-d') . '.pdf"');

        // Crear PDF personalizado
        $pdf = new PDF_Inventario();
        $pdf->AliasNbPages();
        $pdf->SetAutoPageBreak(true, 25);
        $pdf->AddPage();
        
        // Agregar logo si existe
        $logoPath = dirname(__DIR__, 4) . '/img/logo.png';
        
        // Crear sección de resumen estadístico (antes de la tabla)
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetTextColor($pdf->darkColor[0], $pdf->darkColor[1], $pdf->darkColor[2]);
        $pdf->Cell(0, 10, 'Indicadores', 0, 1);
        $pdf->Ln(2);
        
        // Obtener estadísticas
        $sql_total = "SELECT COUNT(*) as total FROM inventario";
        $sql_bajo = "SELECT COUNT(*) as bajo FROM inventario WHERE cantidad_actual > 0 AND cantidad_actual <= cantidad_minima";
        $sql_vencido = "SELECT COUNT(*) as vencido FROM inventario WHERE fecha_vencimiento < CURDATE()";
        $sql_agotado = "SELECT COUNT(*) as agotado FROM inventario WHERE cantidad_actual <= 0";
        
        $total = $conn->query($sql_total)->fetch_assoc()['total'];
        $bajo = $conn->query($sql_bajo)->fetch_assoc()['bajo'];
        $vencido = $conn->query($sql_vencido)->fetch_assoc()['vencido'];
        $agotado = $conn->query($sql_agotado)->fetch_assoc()['agotado'];
        
        // Crear mini-cards para estadísticas
        $pdf->SetFont('Arial', '', 9);
        
        // Primera fila de stats
        $pdf->SetFillColor(255, 241, 242);
        $pdf->CellStyled(45, 20, 'TOTAL ITEMS', 1, 0, 'C', true, '', 'B', $pdf->darkColor);
        $pdf->SetFillColor(255, 251, 235);
        $pdf->CellStyled(45, 20, 'BAJO STOCK', 1, 0, 'C', true, '', 'B', $pdf->darkColor);
        $pdf->SetFillColor(239, 246, 255);
        $pdf->CellStyled(45, 20, 'VENCIDOS', 1, 0, 'C', true, '', 'B', $pdf->darkColor);
        $pdf->SetFillColor(255, 245, 245);
        $pdf->CellStyled(45, 20, 'AGOTADOS', 1, 0, 'C', true, '', 'B', $pdf->darkColor);
        $pdf->Ln();
        
        // Valores
        $pdf->SetFont('Arial', 'B', 16);
        $pdf->Cell(45, 15, $total, 1, 0, 'C');
        $pdf->Cell(45, 15, $bajo, 1, 0, 'C');
        $pdf->Cell(45, 15, $vencido, 1, 0, 'C');
        $pdf->Cell(45, 15, $agotado, 1, 0, 'C');
        $pdf->Ln(15);
        
        // Título de la tabla
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->SetTextColor($pdf->primaryColor[0], $pdf->primaryColor[1], $pdf->primaryColor[2]);
        $pdf->Cell(0, 10, 'DETALLE DEL INVENTARIO', 0, 1);
        $pdf->Ln(2);
        
        // Encabezado de la tabla con estilo
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetFillColor($pdf->darkColor[0], $pdf->darkColor[1], $pdf->darkColor[2]);
        $pdf->SetTextColor(255, 255, 255);
        
        // Encabezados de la tabla
        $pdf->Cell(10, 8, '#', 1, 0, 'C', true);
        $pdf->Cell(20, 8, 'TIPO', 1, 0, 'C', true);
        $pdf->Cell(50, 8, 'NOMBRE', 1, 0, 'C', true);
        $pdf->Cell(20, 8, 'CANTIDAD', 1, 0, 'C', true);
        $pdf->Cell(20, 8, 'UNIDAD', 1, 0, 'C', true);
        $pdf->Cell(20, 8, 'MÍNIMO', 1, 0, 'C', true);
        $pdf->Cell(30, 8, 'VENCIMIENTO', 1, 0, 'C', true);
        $pdf->Cell(20, 8, 'ESTADO', 1, 0, 'C', true);
        $pdf->Ln();
        
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFont('Arial', '', 9);
        
        // Variables para control
        $rowNum = 1;
        $fill = false;
        $currentType = '';
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                // Alternar color de fondo para mejor legibilidad
                $fill = !$fill;
                if ($fill) {
                    $pdf->SetFillColor(250, 250, 250);
                } else {
                    $pdf->SetFillColor(255, 255, 255);
                }
                
                // Determinar estado
                $hoy = new DateTime();
                $estado = '';
                $estadoClase = '';
                
                if ($row['cantidad_actual'] <= 0) {
                    $estado = 'AGOTADO';
                    $estadoClase = 'agotado';
                } elseif ($row['fecha_vencimiento']) {
                    $vencimiento = new DateTime($row['fecha_vencimiento']);
                    if ($vencimiento < $hoy) {
                        $estado = 'VENCIDO';
                        $estadoClase = 'vencido';
                    } elseif ($row['cantidad_actual'] <= $row['cantidad_minima']) {
                        $estado = 'BAJO STOCK';
                        $estadoClase = 'bajo-stock';
                    } else {
                        $estado = 'DISPONIBLE';
                        $estadoClase = 'disponible';
                    }
                } elseif ($row['cantidad_actual'] <= $row['cantidad_minima']) {
                    $estado = 'BAJO STOCK';
                    $estadoClase = 'bajo-stock';
                } else {
                    $estado = 'DISPONIBLE';
                    $estadoClase = 'disponible';
                }
                
                // Formatear fecha
                $fecha_venc = '--';
                if ($row['fecha_vencimiento']) {
                    $fecha = DateTime::createFromFormat('Y-m-d', $row['fecha_vencimiento']);
                    $fecha_venc = $fecha->format('d/m/Y');
                }
                
                // Número de fila
                $pdf->Cell(10, 8, $rowNum, 1, 0, 'C', $fill);
                
                // Tipo (con badge visual)
                $pdf->TipoBadge($row['tipo']);
                
                // Nombre (truncado si es muy largo)
                $nombre = mb_substr($row['nombre'], 0, 30);
                if (strlen($row['nombre']) > 30) {
                    $nombre .= '...';
                }
                $pdf->Cell(50, 8, $nombre, 1, 0, 'L', $fill);
                
                // Cantidad (con color según estado)
                if ($row['cantidad_actual'] <= 0) {
                    $pdf->SetTextColor(220, 38, 38); // Rojo para agotado
                } elseif ($row['cantidad_actual'] <= $row['cantidad_minima']) {
                    $pdf->SetTextColor(245, 158, 11); // Naranja para bajo stock
                }
                $pdf->Cell(20, 8, $row['cantidad_actual'], 1, 0, 'C', $fill);
                $pdf->SetTextColor(0, 0, 0); // Restaurar color
                
                // Unidad
                $pdf->Cell(20, 8, $row['unidad'], 1, 0, 'C', $fill);
                
                // Mínimo
                $pdf->Cell(20, 8, $row['cantidad_minima'], 1, 0, 'C', $fill);
                
                // Vencimiento (con color si está vencido)
                if ($row['fecha_vencimiento'] && $vencimiento < $hoy) {
                    $pdf->SetTextColor(220, 38, 38); // Rojo para vencido
                }
                $pdf->Cell(30, 8, $fecha_venc, 1, 0, 'C', $fill);
                $pdf->SetTextColor(0, 0, 0); // Restaurar color
                
                // Estado (con badge visual)
                $pdf->BadgeCell(20, 8, $estado, $estadoClase);
                
                $pdf->Ln();
                $rowNum++;
            }
        } else {
            $pdf->SetFont('Arial', 'I', 11);
            $pdf->Cell(0, 10, 'No hay datos en el inventario', 0, 1, 'C');
        }
        
        // Agregar sección de firmas al final
        $pdf->Ln(15);
        $pdf->SetDrawColor(200, 200, 200);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(30, $pdf->GetY(), 80, $pdf->GetY());
        $pdf->Line(110, $pdf->GetY(), 160, $pdf->GetY());
        $pdf->Ln(5);
        
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(50, 5, 'Firma Responsable', 0, 0, 'C');
        $pdf->Cell(30, 5, '', 0, 0);
        $pdf->Cell(50, 5, 'Fecha', 0, 0, 'C');
        $pdf->Ln(10);
        
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(50, 5, '__________________________', 0, 0, 'C');
        $pdf->Cell(30, 5, '', 0, 0);
        $pdf->Cell(50, 5, date('d/m/Y'), 0, 0, 'C');
        
        $pdf->Output('D', 'inventario_refugio_' . date('Y-m-d') . '.pdf');
        exit;
    } catch (Exception $e) {
        // Si falla la generación con FPDF, caemos al HTML de respaldo
        error_log('Error generando PDF con FPDF: ' . $e->getMessage());
    }
}

// El resto del código (HTML de respaldo) permanece igual...
header('Content-Type: text/html; charset=utf-8');

try {
    // Obtener datos del inventario
    $sql = "SELECT * FROM inventario ORDER BY tipo, nombre";
    $result = $conn->query($sql);

    // Crear HTML para imprimir
    $html = '
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Inventario Refugio</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .header h1 { color: #264653; margin: 0; }
            .header h2 { color: #FF6B35; margin: 10px 0; }
            .section { margin-bottom: 30px; page-break-inside: avoid; }
            .section-title { background: #f0f8ff; padding: 8px; font-weight: bold; border-left: 4px solid #FF6B35; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background: #f5f5f5; text-align: left; padding: 8px; border: 1px solid #ddd; }
            td { padding: 8px; border: 1px solid #ddd; }
            .agotado { color: #ff0000; font-weight: bold; }
            .vencido { color: #ff0000; font-weight: bold; }
            .bajo-stock { color: #ffa500; font-weight: bold; }
            .disponible { color: #008000; font-weight: bold; }
            .summary { background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 50px; font-style: italic; color: #666; }
            @media print {
                .no-print { display: none; }
                body { margin: 0; }
                .section { page-break-inside: avoid; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>REFUGIO CANINO</h1>
            <h2>Reporte de Inventario</h2>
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
    
    if ($result->num_rows > 0) {
        $tipos = [
            'medicamento' => 'Medicamentos',
            'alimento' => 'Alimentos',
            'insumo' => 'Insumos',
            'higiene' => 'Productos de Higiene',
            'equipo' => 'Equipo',
            'donacion' => 'Donaciones'
        ];
        
        $inventario_por_tipo = [];
        while($row = $result->fetch_assoc()) {
            $inventario_por_tipo[$row['tipo']][] = $row;
        }
        
        // Generar secciones por tipo
        foreach ($tipos as $tipo_key => $tipo_nombre) {
            if (isset($inventario_por_tipo[$tipo_key])) {
                $html .= '
                <div class="section">
                    <div class="section-title">' . $tipo_nombre . '</div>
                    <table>
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Cantidad</th>
                                <th>Unidad</th>
                                <th>Mínimo</th>
                                <th>Vencimiento</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>';
                
                foreach ($inventario_por_tipo[$tipo_key] as $item) {
                    // Determinar estado
                    $hoy = new DateTime();
                    $estado = '';
                    $estado_clase = '';
                    
                    if ($item['cantidad_actual'] <= 0) {
                        $estado = 'AGOTADO';
                        $estado_clase = 'agotado';
                    } elseif ($item['fecha_vencimiento']) {
                        $vencimiento = new DateTime($item['fecha_vencimiento']);
                        if ($vencimiento < $hoy) {
                            $estado = 'VENCIDO';
                            $estado_clase = 'vencido';
                        } elseif ($item['cantidad_actual'] <= $item['cantidad_minima']) {
                            $estado = 'BAJO STOCK';
                            $estado_clase = 'bajo-stock';
                        } else {
                            $estado = 'DISPONIBLE';
                            $estado_clase = 'disponible';
                        }
                    } elseif ($item['cantidad_actual'] <= $item['cantidad_minima']) {
                        $estado = 'BAJO STOCK';
                        $estado_clase = 'bajo-stock';
                    } else {
                        $estado = 'DISPONIBLE';
                        $estado_clase = 'disponible';
                    }
                    
                    // Formatear fecha
                    $fecha_venc = '--';
                    if ($item['fecha_vencimiento']) {
                        $fecha = DateTime::createFromFormat('Y-m-d', $item['fecha_vencimiento']);
                        $fecha_venc = $fecha->format('d/m/Y');
                    }
                    
                    $html .= '
                            <tr>
                                <td>' . htmlspecialchars($item['nombre']) . '</td>
                                <td>' . $item['cantidad_actual'] . '</td>
                                <td>' . $item['unidad'] . '</td>
                                <td>' . $item['cantidad_minima'] . '</td>
                                <td>' . $fecha_venc . '</td>
                                <td class="' . $estado_clase . '">' . $estado . '</td>
                            </tr>';
                }
                
                $html .= '
                        </tbody>
                    </table>
                </div>';
            }
        }
        
        // Resumen estadístico
        $sql_total = "SELECT COUNT(*) as total FROM inventario";
        $sql_bajo = "SELECT COUNT(*) as bajo FROM inventario WHERE cantidad_actual > 0 AND cantidad_actual <= cantidad_minima";
        $sql_vencido = "SELECT COUNT(*) as vencido FROM inventario WHERE fecha_vencimiento < CURDATE()";
        $sql_agotado = "SELECT COUNT(*) as agotado FROM inventario WHERE cantidad_actual <= 0";
        
        $total = $conn->query($sql_total)->fetch_assoc()['total'];
        $bajo = $conn->query($sql_bajo)->fetch_assoc()['bajo'];
        $vencido = $conn->query($sql_vencido)->fetch_assoc()['vencido'];
        $agotado = $conn->query($sql_agotado)->fetch_assoc()['agotado'];
        
        $html .= '
        <div class="summary">
            <h3>Resumen Estadístico</h3>
            <p><strong>Total de items en inventario:</strong> ' . $total . '</p>
            <p><strong>Items con bajo stock:</strong> ' . $bajo . '</p>
            <p><strong>Items vencidos:</strong> ' . $vencido . '</p>
            <p><strong>Items agotados:</strong> ' . $agotado . '</p>
        </div>';
        
    } else {
        $html .= '<p>No hay datos en el inventario</p>';
    }
    
    $html .= '
        <div class="footer">
            <p>_________________________________</p>
            <p>Responsable del Inventario</p>
            <p>Refugio Canino - ' . date('Y') . '</p>
        </div>
        
        <script>
            window.onload = function() {
                // Auto-print opcional (descomentar si quieres que imprima automáticamente)
                // window.print();
            };
        </script>
        
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    </body>
    </html>';
    
    echo $html;
    
} catch (Exception $e) {
    echo "Error al generar reporte: " . $e->getMessage();
}

$conn->close();
?>