<?php
// src/user/modules/mis_animales/solicitar_adopcion.php
header('Content-Type: application/json');
session_start();

// Validar sesión
if (!isset($_SESSION['usuario_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

// Incluir conexión PDO/Mysqli
if (!file_exists($conexion_path)) {
    echo json_encode(['success' => false, 'message' => "Archivo de conexión no encontrado: $conexion_path"]);
    exit;
}
require_once $conexion_path;

if ($pdo === null) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión con la base de datos']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Obtener datos del formulario (no JSON)
    $id_usuario = $_SESSION['usuario_id'];
    $id_animal = isset($_POST['id_animal']) ? intval($_POST['id_animal']) : 0;
    $observaciones = isset($_POST['observaciones']) ? trim($_POST['observaciones']) : '';
    $marcar_tratamiento = isset($_POST['marcar_tratamiento']) && $_POST['marcar_tratamiento'] === '1';
    
    // Validaciones básicas
    if (empty($id_animal)) {
        echo json_encode(['success' => false, 'message' => 'ID de animal inválido']);
        exit;
    }
    
    try {
        // Verificar si el animal existe y está disponible para adopción
        $stmt = $pdo->prepare("SELECT * FROM animales WHERE id_animal = ? AND estado = 'adoptable'");
        $stmt->execute([$id_animal]);
        $animal = $stmt->fetch();
        
        if (!$animal) {
            echo json_encode(['success' => false, 'message' => 'Animal no disponible para adopción']);
            exit;
        }
        
        // Verificar si ya existe una solicitud pendiente
        $stmt = $pdo->prepare("SELECT * FROM adopciones WHERE id_animal = ? AND id_adoptante = ? AND estado IN ('solicitada', 'entrevista')");
        $stmt->execute([$id_animal, $id_usuario]);
        $solicitud_existente = $stmt->fetch();
        
        if ($solicitud_existente) {
            echo json_encode(['success' => false, 'message' => 'Ya tienes una solicitud pendiente para este animal']);
            exit;
        }
        
        // Crear la solicitud de adopción
        $fecha_solicitud = date('Y-m-d');
        $estado = 'solicitada';
        
        $stmt = $pdo->prepare("INSERT INTO adopciones (id_animal, id_adoptante, fecha_solicitud, estado, observaciones) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$id_animal, $id_usuario, $fecha_solicitud, $estado, $observaciones]);

        // Si el usuario marca que el animal requiere tratamiento (ej. viene enfermo),
        // actualizar su estado a 'tratamiento'. Esto es opcional y proviene del formulario.
        if ($marcar_tratamiento) {
            try {
                $u = $pdo->prepare("UPDATE animales SET estado = 'tratamiento' WHERE id_animal = ?");
                $u->execute([$id_animal]);
            } catch (PDOException $e) {
                error_log('Error marcando tratamiento en solicitar_adopcion: ' . $e->getMessage());
            }
        }
        
        // Insertar notificación para admin con las observaciones
        try {
            $id_adopcion = $pdo->lastInsertId();
            $mensaje = "Nueva solicitud de adopción (ID: $id_adopcion) por usuario {$id_usuario}. Observaciones: " . ($observaciones ?: '—');
            $ins = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('adopcion', ?, ?, 'admin', 0)");
            $ins->execute([$id_adopcion, $mensaje]);
        } catch (PDOException $e) {
            error_log('Error creando notificación adopcion: ' . $e->getMessage());
        }
        
        echo json_encode([
            'success' => true, 
            'message' => 'Solicitud de adopción enviada correctamente',
            'id_adopcion' => $pdo->lastInsertId()
        ]);
        
    } catch (PDOException $e) {
        error_log("Error en solicitar_adopcion.php: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
?>