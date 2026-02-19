<?php
session_start();
require_once '../../../../config/conexion.php';

// Verificar que sea administrador
$ses_rol = $_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '';
if (!isset($_SESSION['usuario_id']) || $ses_rol !== 'admin') {
    die('Acceso denegado. Solo administradores pueden exportar.');
}

// Crear el archivo Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="inventario_refugio_' . date('Y-m-d_H-i') . '.xls"');
header('Cache-Control: max-age=0');
header('Pragma: no-cache');

// Obtener datos del inventario
$sql = "SELECT 
            id_item,
            tipo,
            nombre,
            descripcion,
            cantidad_actual,
            cantidad_minima,
            unidad,
            proveedor,
            fecha_vencimiento,
            ubicacion,
            estado,
            DATE_FORMAT(fecha_registro, '%d/%m/%Y %H:%i') as fecha_registro,
            DATE_FORMAT(ultima_actualizacion, '%d/m/%Y %H:%i') as ultima_actualizacion
        FROM inventario 
        ORDER BY tipo, nombre";
        
$result = $conn->query($sql);
$total_registros = $result ? $result->num_rows : 0;

// Columnas de la tabla
$columnas = [
    'ID' => 'id_item',
    'Tipo' => 'tipo',
    'Nombre' => 'nombre',
    'Descripción' => 'descripcion',
    'Cantidad Actual' => 'cantidad_actual',
    'Stock Mínimo' => 'cantidad_minima',
    'Unidad' => 'unidad',
    'Proveedor' => 'proveedor',
    'Fecha Vencimiento' => 'fecha_vencimiento',
    'Ubicación' => 'ubicacion',
    'Estado' => 'estado',
    'Fecha Registro' => 'fecha_registro',
    'Última Actualización' => 'ultima_actualizacion'
];

// Función para limpiar texto para Excel
function limpiarExcel($valor) {
    if ($valor === null || $valor === '') {
        return '';
    }
    
    $valor = strval($valor);
    
    // Prevenir inyección de fórmulas Excel
    $primerCaracter = substr($valor, 0, 1);
    if (in_array($primerCaracter, ['=', '+', '-', '@'])) {
        $valor = "'" . $valor;
    }
    
    return $valor;
}

// Función para obtener color según estado
function getColorEstado($estado) {
    $estado = strtolower($estado);
    switch ($estado) {
        case 'agotado':
            return '#FFE4E4';
        case 'vencido':
            return '#F5F5F5';
        case 'baja':
            return '#FFF3CD';
        case 'disponible':
        default:
            return '#D4EDDA';
    }
}

// CARGAR LOGO COMO BASE64
function getLogoBase64($logo_path) {
    $candidates = [];

    // Si el path empieza con / asumiendo ruta web desde DOCUMENT_ROOT
    if (strpos($logo_path, '/') === 0) {
        $candidates[] = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . $logo_path;
        // También intentar sin el posible prefijo del proyecto (ej: /proyecto-refugio)
        $candidates[] = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . '/' . ltrim($logo_path, '/');
    } else {
        // Ruta relativa: intentar desde DOCUMENT_ROOT y desde la ruta del script
        $candidates[] = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . '/' . ltrim($logo_path, '/');
    }

    // Ruta relativa desde la ubicación del script (subir hasta la raíz del proyecto)
    $candidates[] = realpath(dirname(__FILE__) . '/../../../../') . '/' . ltrim($logo_path, '/');
    $candidates[] = realpath(dirname(__FILE__) . '/../../../../public/images') . '/logo.png';
    $candidates[] = realpath(dirname(__FILE__) . '/../../../../public/img') . '/logo.png';

    foreach ($candidates as $ruta_logo) {
        if (!$ruta_logo) continue;
        // Normalizar path
        $ruta_logo = str_replace('\\', '/', $ruta_logo);
        if (file_exists($ruta_logo)) {
            $image_info = @getimagesize($ruta_logo);
            if ($image_info !== false) {
                $image_data = @file_get_contents($ruta_logo);
                if ($image_data !== false) {
                    $base64 = 'data:' . $image_info['mime'] . ';base64,' . base64_encode($image_data);
                    return $base64;
                }
            }
        }
    }

    return false;
}

// Intentar cargar el logo (preferir URL absoluto para compatibilidad con Excel; fallback a base64)
$logo_base64 = getLogoBase64('/proyecto-refugio/public/images/logo.png');

$logo_html = '';

// Construir posible URL absoluta pública al logo (si el archivo existe en el servidor)
$logo_rel_webpath = '/proyecto-refugio/public/images/logo.png';
$logo_server_candidate = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . $logo_rel_webpath;
if (!file_exists($logo_server_candidate)) {
    $alt = realpath(dirname(__FILE__) . '/../../../../public/images/logo.png');
    if ($alt && file_exists($alt)) {
        $logo_server_candidate = $alt;
    }
}

$logo_url = false;
if (file_exists($logo_server_candidate)) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $logo_url = $scheme . '://' . $_SERVER['HTTP_HOST'] . $logo_rel_webpath;
}

if ($logo_url) {
    // Usar URL absoluta (Excel suele cargar imágenes remotas mejor que data URIs al abrir HTML .xls)
    $logo_html = '<img src="' . $logo_url . '" alt="Logo Refugio Canino" style="max-width: 100px; max-height: 80px; display: block;">';
} elseif ($logo_base64) {
    // Fallback a data URI (si el navegador/Excel lo soporta)
    $logo_html = '<img src="' . $logo_base64 . '" alt="Logo Refugio Canino" style="max-width: 100px; max-height: 80px; display: block;">';
} else {
    // Placeholder si no se encuentra imagen
    $logo_html = '<div style="width: 100px; height: 80px; background: linear-gradient(135deg, #FF6B35, #FFA500); color: white; font-weight: bold; font-size: 14px; text-align: center; line-height: 80px; border-radius: 8px; border: 2px solid #FF6B35;">
                    <div style="line-height: 1.2; padding-top: 15px;">REFUGIO<br><span style="font-size: 12px;">CANINO</span></div>
                  </div>';
}
?>
<html>
<head>
    <meta charset="UTF-8">
    <title>Inventario Snow Soldier</title>
    <style>
        /* Estilos básicos que Excel puede entender */
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        table { border-collapse: collapse; }
        td, th { padding: 6px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-bold { font-weight: bold; }
        .bg-primary { background-color: #2C3E50; color: white; }
        .bg-secondary { background-color: #f8f9fa; }
        .border-bottom { border-bottom: 2px solid #FF6B35; }
    </style>
</head>
<body>
    <!-- ENCABEZADO CON LOGO -->
    <table width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-bottom: 20px; border-bottom: 3px solid #FF6B35; padding-bottom: 15px;">
        <tr>
            <td width="20%" style="vertical-align: middle; padding-right: 15px;">
                <!-- LOGO -->
                <div style="text-align: center;">
                    <?php echo $logo_html; ?>
                </div>
            </td>
            <td width="60%" style="vertical-align: middle;">
                <h1 style="color: #2C3E50; margin: 0 0 5px 0; font-size: 24px; font-weight: bold;">INVENTARIO - SNOW SOLDIER</h1>
                <h2 style="color: #2C3E50; margin: 0 0 8px 0; font-size: 18px; font-weight: normal;">Sistema de Gestión de Inventarios</h2>
                <p style="color: #666; margin: 0; font-size: 12px;">
                    <strong>Reporte generado:</strong> <?php echo date('d/m/Y H:i'); ?> | 
                    <strong>Administrador:</strong> <?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Administrador'); ?>
                </p>
            </td>
            <td width="20%" style="vertical-align: middle; text-align: right;">
                <div style="border: 1px solid #ddd; padding: 10px; border-radius: 5px; background-color: #f8f9fa; display: inline-block;">
                    <p style="margin: 0; font-size: 11px; color: #666;"><strong>Código:</strong><br>INV-<?php echo date('YmdHis'); ?></p>
                    <p style="margin: 5px 0 0 0; font-size: 11px; color: #666;"><strong>Registros:</strong><br><?php echo $total_registros; ?> items</p>
                </div>
            </td>
        </tr>
    </table>
    
    <!-- RESUMEN EJECUTIVO MEJORADO -->
    <table width="100%" border="0" cellpadding="10" cellspacing="0" style="background-color: #f8f9fa; border: 1px solid #ddd; margin-bottom: 20px; border-radius: 8px;">
        <tr>
            <td colspan="4" style="background-color: #2C3E50; color: white; font-weight: bold; padding: 12px; font-size: 14px; border-radius: 8px 8px 0 0;">
                📊 RESUMEN EJECUTIVO
            </td>
        </tr>
        <tr>
            <td width="25%" style="padding: 15px; text-align: center; border-right: 1px solid #ddd; vertical-align: middle;">
                <div style="font-size: 28px; font-weight: bold; color: #2C3E50; margin-bottom: 5px;"><?php echo $total_registros; ?></div>
                <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px;">Total de Items</div>
            </td>
            <td width="25%" style="padding: 15px; text-align: center; border-right: 1px solid #ddd; vertical-align: middle;">
                <div style="font-size: 28px; font-weight: bold; color: #2C3E50; margin-bottom: 5px;">6</div>
                <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px;">Categorías</div>
            </td>
            <td width="25%" style="padding: 15px; text-align: center; border-right: 1px solid #ddd; vertical-align: middle;">
                <div style="font-size: 24px; font-weight: bold; color: #FF6B35; margin-bottom: 5px;"><?php echo date('d/m/Y'); ?></div>
                <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px;">Fecha de Corte</div>
            </td>
            <td width="25%" style="padding: 15px; text-align: center; vertical-align: middle;">
                <div style="font-size: 22px; font-weight: bold; color: #27AE60; margin-bottom: 5px;">Sistema</div>
                <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.5px;">Generado por</div>
            </td>
        </tr>
    </table>
    
    <!-- TABLA PRINCIPAL MEJORADA -->
    <div style="margin-bottom: 10px;">
        <h3 style="color: #2C3E50; margin: 0 0 10px 0; font-size: 16px; padding-bottom: 8px; border-bottom: 2px solid #e9ecef;">
            📋 DETALLE DEL INVENTARIO
        </h3>
    </div>
    
    <table border="1" cellpadding="6" cellspacing="0" width="100%" style="font-size: 11px; border-collapse: collapse; border: 1px solid #ddd;">
        <thead>
            <tr style="background-color: #2C3E50; color: white; font-weight: bold;">
                <?php foreach (array_keys($columnas) as $titulo): ?>
                    <th style="padding: 10px; text-align: center; border: 1px solid #1a252f; font-size: 11px;"><?php echo $titulo; ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if ($result && $result->num_rows > 0): 
                $contador = 0;
                while ($row = $result->fetch_assoc()): 
                    $contador++;
                    $bg_color = ($contador % 2 == 0) ? '#f9f9f9' : '#ffffff';
            ?>
                <tr style="background-color: <?php echo $bg_color; ?>;">
                    <?php foreach ($columnas as $campo_db): ?>
                        <?php
                        $valor = $row[$campo_db] ?? '';
                        $estilo = 'padding: 6px; border: 1px solid #ddd;';
                        $valor_mostrar = $valor;
                        
                        // Formatear valores vacíos
                        if ($valor === '' || $valor === null) {
                            $valor_mostrar = '-';
                        }
                        
                        // Formatear fecha de vencimiento
                        if ($campo_db === 'fecha_vencimiento' && $valor !== '-' && $valor !== '') {
                            if ($valor === '0000-00-00') {
                                $valor_mostrar = 'Sin fecha';
                            } else {
                                $valor_mostrar = date('d/m/Y', strtotime($valor));
                            }
                        }
                        
                        // Aplicar estilos según tipo de dato
                        if ($campo_db === 'cantidad_actual' || $campo_db === 'cantidad_minima') {
                            $estilo .= ' text-align: right; font-family: "Courier New", monospace; font-weight: bold;';
                            
                            // Resaltar si está por debajo del stock mínimo
                            if ($campo_db === 'cantidad_actual' && is_numeric($valor) && $valor < ($row['cantidad_minima'] ?? 0)) {
                                $estilo .= ' color: #dc3545; background-color: #ffeaea;';
                            }
                        } 
                        elseif ($campo_db === 'estado') {
                            $estilo .= ' text-align: center; font-weight: bold;';
                            $color_fondo = getColorEstado($valor);
                            $estilo .= ' background-color: ' . $color_fondo . ';';
                            
                            // Color de texto según estado
                            switch(strtolower($valor)) {
                                case 'agotado': 
                                    $estilo .= ' color: #721c24;';
                                    $valor_mostrar = '⚠️ ' . $valor_mostrar;
                                    break;
                                case 'vencido': 
                                    $estilo .= ' color: #6c757d;';
                                    $valor_mostrar = '⏳ ' . $valor_mostrar;
                                    break;
                                case 'baja': 
                                    $estilo .= ' color: #856404;';
                                    $valor_mostrar = '📉 ' . $valor_mostrar;
                                    break;
                                default: 
                                    $estilo .= ' color: #155724;';
                                    $valor_mostrar = '✅ ' . $valor_mostrar;
                                    break;
                            }
                        }
                        elseif (in_array($campo_db, ['tipo', 'unidad'])) {
                            $estilo .= ' text-align: center;';
                        }
                        ?>
                        <td style="<?php echo $estilo; ?>">
                            <?php echo limpiarExcel($valor_mostrar); ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?php echo count($columnas); ?>" style="text-align: center; padding: 30px; color: #6c757d; font-style: italic; background-color: #f8f9fa;">
                        No se encontraron registros en el inventario
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <!-- PIE DE PÁGINA MEJORADO -->
    <table width="100%" border="0" cellpadding="0" cellspacing="0" style="margin-top: 30px; padding-top: 15px; border-top: 2px solid #e9ecef;">
        <tr>
            <td width="40%" style="vertical-align: top; font-size: 10px; color: #666; padding-top: 10px;">
                <strong>🌍 Snow Soldier "Amigos Fieles"</strong><br>
                Sistema de Gestión de Inventarios v1.0<br>
                <?php echo date('Y'); ?> © Todos los derechos reservados
            </td>
            <td width="20%" style="vertical-align: top; text-align: center; font-size: 10px; color: #666; padding-top: 10px;">
                <div style="background-color: #f8f9fa; padding: 8px 20px; display: inline-block; border-radius: 4px; border: 1px solid #ddd;">
                    <strong>Página 1 de 1</strong>
                </div>
            </td>
            <td width="40%" style="vertical-align: top; text-align: right; font-size: 10px; color: #666; padding-top: 10px;">
                <strong>📄 Documento confidencial</strong><br>
                Para uso interno exclusivo<br>
                Generado automáticamente por el sistema
            </td>
        </tr>
        <tr>
            <td colspan="3" style="text-align: center; font-size: 9px; color: #95a5a6; padding-top: 15px; font-style: italic;">
                Este reporte fue generado el <?php echo date('d/m/Y H:i:s'); ?> y refleja el estado del inventario en ese momento.
            </td>
        </tr>
    </table>
</body>
</html>

<?php
if ($conn) {
    $conn->close();
}
?>