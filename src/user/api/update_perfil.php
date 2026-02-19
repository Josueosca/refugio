<?php
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['usuario_id'])) { echo json_encode(['success'=>false,'message'=>'No autorizado']); exit; }

$root = dirname(__DIR__, 3);
require_once $root . '/config/conexion.php';

if ($pdo === null) { echo json_encode(['success'=>false,'message'=>'Error BD']); exit; }

$id = $_SESSION['usuario_id'];
$nombre = $_POST['nombre'] ?? '';
$apellido = $_POST['apellido'] ?? '';
$email = $_POST['email'] ?? '';
$tipo_documento = $_POST['tipo_documento'] ?? '';
$telefono = $_POST['telefono'] ?? '';
$direccion = $_POST['direccion'] ?? '';
// Seguridad
$preg1 = $_POST['pregunta_seguridad_1'] ?? null;
$resp1 = $_POST['respuesta_seguridad_1'] ?? null;
$preg2 = $_POST['pregunta_seguridad_2'] ?? null;
$resp2 = $_POST['respuesta_seguridad_2'] ?? null;
$preg3 = $_POST['pregunta_seguridad_3'] ?? null;
$resp3 = $_POST['respuesta_seguridad_3'] ?? null;

try {
    // Preparar actualización básica
    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, tipo_documento = ?, telefono = ?, direccion = ? WHERE id_usuario = ?");
    $stmt->execute([$nombre, $apellido, $email, $tipo_documento, $telefono, $direccion, $id]);

    // Actualizar preguntas/respuestas de seguridad si se enviaron
    $updates = [];
    $params = [];
    if (!is_null($preg1) && $preg1 !== '') { $updates[] = 'pregunta_seguridad = ?'; $params[] = $preg1; }
    if (!is_null($resp1) && $resp1 !== '') { $updates[] = 'respuesta_seguridad = ?'; $params[] = $resp1; }
    if (!is_null($preg2)) { $updates[] = 'pregunta_seguridad_2 = ?'; $params[] = $preg2; }
    if (!is_null($resp2)) { $updates[] = 'respuesta_seguridad_2 = ?'; $params[] = $resp2; }
    if (!is_null($preg3)) { $updates[] = 'pregunta_seguridad_3 = ?'; $params[] = $preg3; }
    if (!is_null($resp3)) { $updates[] = 'respuesta_seguridad_3 = ?'; $params[] = $resp3; }

    if (!empty($updates)) {
        $sqlUp = "UPDATE usuarios SET " . implode(', ', $updates) . " WHERE id_usuario = ?";
        $params[] = $id;
        $stmt2 = $pdo->prepare($sqlUp);
        $stmt2->execute($params);
    }

    // Manejar subida de foto de perfil si la hay
    if (!empty($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $uploadsDir = $root . '/public/uploads/usuarios';
        if (!is_dir($uploadsDir)) @mkdir($uploadsDir, 0755, true);
        // obtener foto anterior para eliminarla
        try {
            $oldStmt = $pdo->prepare("SELECT foto_perfil FROM usuarios WHERE id_usuario = ?");
            $oldStmt->execute([$id]);
            $oldFoto = $oldStmt->fetchColumn();
        } catch (Exception $e) {
            $oldFoto = null;
        }

        $tmp = $_FILES['foto_perfil']['tmp_name'];
        $orig = basename($_FILES['foto_perfil']['name']);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];
        if (in_array($ext, $allowed)) {
            $newName = $id . '_' . time() . '.' . $ext;
            $dest = $uploadsDir . '/' . $newName;
            if (move_uploaded_file($tmp, $dest)) {
                // eliminar foto anterior (y su thumb si existe)
                if (!empty($oldFoto)) {
                    $oldPath = $uploadsDir . '/' . $oldFoto;
                    if (file_exists($oldPath)) @unlink($oldPath);
                    $oldThumb = $uploadsDir . '/thumbs/' . $oldFoto;
                    if (file_exists($oldThumb)) @unlink($oldThumb);
                }

                // actualizar campo foto_perfil
                $s2 = $pdo->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id_usuario = ?");
                $s2->execute([$newName, $id]);

                // actualizar valor en sesión para que header muestre la nueva foto
                $_SESSION['usuario_foto'] = $newName;
            }
        }
    }

    // Insertar notificación: para admin (informar que usuario cambió datos)
    $mensaje_admin = "El usuario {$nombre} {$apellido} (ID: {$id}) actualizó sus datos.";
    $ins = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('sistema', NULL, ?, 'admin', 0)");
    $ins->execute([$mensaje_admin]);

    // Insertar notificación para el propio usuario (confirmación)
    $mensaje_user = "Has actualizado tu perfil correctamente.";
    $ins2 = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('sistema', NULL, ?, ?, 0)");
    $ins2->execute([$mensaje_user, $id]);

    // Contar notifs del usuario no leídas
    $c = $pdo->prepare("SELECT COUNT(*) AS c FROM notificaciones WHERE destino_usuario = ? AND leido = 0");
    $c->execute([$id]);
    $row = $c->fetch();
    $count = $row['c'] ?? 0;

    echo json_encode(['success'=>true,'notif_count'=>$count]);
} catch (PDOException $e) {
    error_log('update_perfil error: '.$e->getMessage());
    echo json_encode(['success'=>false,'message'=>'Error interno']);
}

?>
