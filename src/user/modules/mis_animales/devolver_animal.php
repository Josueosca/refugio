<?php
// src/user/modules/mis_animales/devolver_animal.php
header('Content-Type: application/json');
session_start();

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
    $id_usuario = $_SESSION['usuario_id'];
    $id_animal = isset($_POST['id_animal']) ? intval($_POST['id_animal']) : 0;
    $razon = isset($_POST['razon']) ? trim($_POST['razon']) : '';
    
    if (empty($id_animal)) {
        echo json_encode(['success' => false, 'message' => 'ID de animal inválido']);
        exit;
    }
    
    if (empty($razon)) {
        echo json_encode(['success' => false, 'message' => 'Debe especificar una razón para la devolución']);
        exit;
    }
    
    try {
        error_log("devolver_animal: id_usuario={$id_usuario} id_animal={$id_animal}");
        // Verificar que el animal está asignado al usuario
        // Aceptar también solicitudes en estados previos para evitar bloqueo
        $stmt = $pdo->prepare("SELECT a.*, ad.id_adopcion, ad.estado as estado_adopcion
                              FROM animales a
                              LEFT JOIN adopciones ad ON a.id_animal = ad.id_animal
                              WHERE a.id_animal = ?
                              AND ad.id_adoptante = ?
                              AND ad.estado IN ('aprobada', 'completada', 'solicitada', 'entrevista')");
        $stmt->execute([$id_animal, $id_usuario]);
        $animal = $stmt->fetch();
        
        if (!$animal) {
            // Diagnóstico: ver si existen registros de adopciones distintos para este usuario/animal
            try {
                $diag = $pdo->prepare("SELECT id_adopcion, id_adoptante, estado FROM adopciones WHERE id_animal = ? AND id_adoptante = ?");
                $diag->execute([$id_animal, $id_usuario]);
                $rows = $diag->fetchAll();
                error_log('devolver_animal: diagnostico adopciones: ' . json_encode($rows));
            } catch (Exception $e) {
                error_log('devolver_animal: error diagnostico: ' . $e->getMessage());
            }

            echo json_encode(['success' => false, 'message' => 'Animal no encontrado o no tienes permiso para devolverlo']);
            exit;
        }
        
        // Actualizar estado de la adopción a 'devuelto' y anexar observación
        $stmt = $pdo->prepare("UPDATE adopciones SET estado = 'devuelto', observaciones = CONCAT(IFNULL(observaciones, ''), '\nDEVUELTO: ', ?) WHERE id_adopcion = ?");
        $stmt->execute([$razon, $animal['id_adopcion']]);

        // Devolver animal al refugio (marcar como adoptable)
        $stmt = $pdo->prepare("UPDATE animales SET estado = 'adoptable' WHERE id_animal = ?");
        $stmt->execute([$id_animal]);

        // Insertar registro en historial_devoluciones
        try {
            $insertSql = "INSERT INTO historial_devoluciones (id_animal, id_usuario, razon) VALUES (?, ?, ?)";
            $ins = $pdo->prepare($insertSql);
            $ins->execute([$id_animal, $id_usuario, $razon]);
        } catch (PDOException $e) {
            // Si la columna 'leido' existe y la versión anterior requería incluirla, intentar con la columna
            try {
                $insertSql2 = "INSERT INTO historial_devoluciones (id_animal, id_usuario, razon, leido) VALUES (?, ?, ?, 0)";
                $ins2 = $pdo->prepare($insertSql2);
                $ins2->execute([$id_animal, $id_usuario, $razon]);
            } catch (Exception $ex) {
                error_log('No se pudo insertar en historial_devoluciones: ' . $ex->getMessage());
            }
        }

        echo json_encode([
            'success' => true,
            'message' => 'Solicitud de devolución procesada correctamente'
        ]);
        
    } catch (PDOException $e) {
        error_log("Error en devolver_animal.php: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
?>