<?php
session_start();
require_once '../../../../config/conexion.php';

header('Content-Type: application/json');

try {
    // Validar que sea administrador
    $ses_rol = $_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '';
    if (!isset($_SESSION['usuario_id']) || $ses_rol !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        exit;
    }

    // Verificar conexión a la base de datos
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'No hay conexión a la base de datos']);
        exit;
    }
    
    // Obtener datos del formulario y registrar para depuración
    $id_item = isset($_POST['id_item']) ? intval($_POST['id_item']) : 0;
    $nombre = trim($_POST['nombre'] ?? '');
    $tipo = trim($_POST['tipo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $cantidad_actual = intval($_POST['cantidad_actual'] ?? 0);
    $cantidad_minima = intval($_POST['cantidad_minima'] ?? 5);
    $unidad = trim($_POST['unidad'] ?? '');
    $proveedor = trim($_POST['proveedor'] ?? '');
    $fecha_vencimiento = !empty($_POST['fecha_vencimiento']) ? $_POST['fecha_vencimiento'] : null;
    $ubicacion = trim($_POST['ubicacion'] ?? '');

    // Truncar texto por BYTES para ajustarse a campos VARCHAR en MySQL (evita "Data truncated")
    function truncate_for_mysql($str, $maxBytes) {
        if ($str === null || $str === '') return $str;

        // Asegurar UTF-8
        if (!mb_check_encoding($str, 'UTF-8')) {
            $str = mb_convert_encoding($str, 'UTF-8', mb_detect_encoding($str));
        }

        // Eliminar caracteres de control y normalizar espacios
        $str = preg_replace('/[\x00-\x1F\x7F]/u', '', $str);
        $str = preg_replace('/\s+/u', ' ', $str);

        // Usar mb_strcut para truncar por bytes sin romper caracteres multibyte
        $trunc = mb_strcut($str, 0, (int)$maxBytes, 'UTF-8');
        return $trunc;
    }

    // Aplicar truncado a todos los campos según límites de la BD
    $nombre = truncate_for_mysql($nombre, 200);
    $proveedor = truncate_for_mysql($proveedor, 200);
    $unidad = truncate_for_mysql($unidad, 50);
    $ubicacion = truncate_for_mysql($ubicacion, 100); // ¡Este es el campo problemático!
    
    // Para depuración, verificar longitudes
    error_log("Depuración - Longitud ubicacion: " . strlen($ubicacion) . " bytes, " . mb_strlen($ubicacion, 'UTF-8') . " caracteres");
    error_log("Depuración - Valor ubicacion: " . $ubicacion);
    
    // Normalize tipo a valores permitidos por la BD
    $tipo_permitidos_db = ['medicamento','alimento','insumo','higiene','equipo','donacion'];
    if (!in_array($tipo, $tipo_permitidos_db)) {
        $tipo = 'insumo';
    }
    
    // Validaciones básicas
    if (empty($nombre) || empty($tipo) || empty($unidad)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos obligatorios deben completarse']);
        exit;
    }
    
    if ($cantidad_actual < 0) {
        echo json_encode(['success' => false, 'message' => 'La cantidad no puede ser negativa']);
        exit;
    }
    
    if ($cantidad_minima < 1) {
        echo json_encode(['success' => false, 'message' => 'La cantidad mínima debe ser al menos 1']);
        exit;
    }

    // Validación y normalización de unidad
    $unidades_por_tipo = [
        'medicamento' => ['comprimidos','cápsulas','ml','mg','dosis','ampollas','viales'],
        'alimento' => ['kg','g','unidad','l','litros'],
        'insumo' => ['unidades','paquete','set'],
        'higiene' => ['unidades','ml','g'],
        'equipo' => ['unidad','set'],
        'donacion' => ['unidades','kg','l','litros']
    ];

    $tipo_key = $tipo ?: 'insumo';
    $allowed_units = $unidades_por_tipo[$tipo_key] ?? $unidades_por_tipo['insumo'];
    if (!in_array($unidad, $allowed_units)) {
        $unidad = $allowed_units[0] ?? 'unidades';
    }
    
    // Validar fecha
    if ($fecha_vencimiento) {
        $fecha_venc = DateTime::createFromFormat('Y-m-d', $fecha_vencimiento);
        if (!$fecha_venc) {
            echo json_encode(['success' => false, 'message' => 'Formato de fecha inválido']);
            exit;
        }
        // Asegurar formato correcto
        $fecha_vencimiento = $fecha_venc->format('Y-m-d');
    } else {
        $fecha_vencimiento = null;
    }
    
    // Determinar estado
    $estado = 'disponible';
    if ($cantidad_actual <= 0) {
        $estado = 'agotado';
    } elseif ($fecha_vencimiento) {
        $hoy = new DateTime();
        $fecha_venc = new DateTime($fecha_vencimiento);
        if ($fecha_venc < $hoy) {
            $estado = 'vencido';
        } elseif ($cantidad_actual <= $cantidad_minima) {
            $estado = 'baja';
        }
    } elseif ($cantidad_actual <= $cantidad_minima) {
        $estado = 'baja';
    }
    
    // DEPURACIÓN: Mostrar todos los valores antes de insertar
    error_log("Depuración - Valores a insertar:");
    error_log("  nombre: " . $nombre . " (len: " . strlen($nombre) . ")");
    error_log("  tipo: " . $tipo);
    error_log("  unidad: " . $unidad . " (len: " . strlen($unidad) . ")");
    error_log("  proveedor: " . $proveedor . " (len: " . strlen($proveedor) . ")");
    error_log("  ubicacion: " . $ubicacion . " (len: " . strlen($ubicacion) . ")");
    error_log("  estado: " . $estado);
    
    if ($id_item > 0) {
        // Actualizar item existente
        $sql = "UPDATE inventario SET 
            nombre = ?, 
            tipo = ?, 
            descripcion = ?, 
            cantidad_actual = ?, 
            cantidad_minima = ?, 
            unidad = ?, 
            proveedor = ?, 
            fecha_vencimiento = ?, 
            ubicacion = ?, 
            estado = ? 
            WHERE id_item = ?";
            
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Error preparando UPDATE: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Error en la consulta UPDATE: ' . $conn->error]);
            exit;
        }
        
        // Usar el tipo correcto para cada parámetro
        // s = string, i = integer, d = double, b = blob
        $null = null;
        if ($fecha_vencimiento === null) {
            $stmt->bind_param('sssiisssssi', 
                $nombre, 
                $tipo, 
                $descripcion, 
                $cantidad_actual, 
                $cantidad_minima, 
                $unidad, 
                $proveedor, 
                $null,  // fecha_vencimiento es NULL
                $ubicacion, 
                $estado, 
                $id_item
            );
        } else {
            $stmt->bind_param('sssiisssssi', 
                $nombre, 
                $tipo, 
                $descripcion, 
                $cantidad_actual, 
                $cantidad_minima, 
                $unidad, 
                $proveedor, 
                $fecha_vencimiento, 
                $ubicacion, 
                $estado, 
                $id_item
            );
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Item actualizado correctamente']);
        } else {
            error_log("Error ejecutando UPDATE: " . $stmt->error);
            echo json_encode(['success' => false, 'message' => 'Error al actualizar: ' . $stmt->error]);
        }
        
        $stmt->close();
    } else {
        // Insertar nuevo item
        $sql = "INSERT INTO inventario (
                nombre, tipo, descripcion, cantidad_actual, 
                cantidad_minima, unidad, proveedor, fecha_vencimiento, 
                ubicacion, estado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Error preparando INSERT: " . $conn->error);
            echo json_encode(['success' => false, 'message' => 'Error en la consulta INSERT: ' . $conn->error]);
            exit;
        }
        
        // Manejar NULL para fecha_vencimiento
        $null = null;
        if ($fecha_vencimiento === null) {
            $stmt->bind_param('sssiisssss', 
                $nombre, 
                $tipo, 
                $descripcion, 
                $cantidad_actual, 
                $cantidad_minima, 
                $unidad, 
                $proveedor, 
                $null,  // fecha_vencimiento es NULL
                $ubicacion, 
                $estado
            );
        } else {
            $stmt->bind_param('sssiisssss', 
                $nombre, 
                $tipo, 
                $descripcion, 
                $cantidad_actual, 
                $cantidad_minima, 
                $unidad, 
                $proveedor, 
                $fecha_vencimiento, 
                $ubicacion, 
                $estado
            );
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Item agregado correctamente']);
        } else {
            error_log("Error ejecutando INSERT: " . $stmt->error);
            echo json_encode(['success' => false, 'message' => 'Error al insertar: ' . $stmt->error]);
        }
        
        $stmt->close();
    }
    
} catch (Exception $e) {
    error_log("Excepción en guardar_item.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>