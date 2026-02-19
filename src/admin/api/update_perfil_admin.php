<?php
header('Content-Type: application/json');
session_start();
if (!isset($_SESSION['usuario_id']) || ($_SESSION['rol'] ?? '') !== 'admin') { echo json_encode(['success'=>false,'message'=>'No autorizado']); exit; }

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

try {
    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, email = ?, tipo_documento = ?, telefono = ?, direccion = ? WHERE id_usuario = ?");
    $stmt->execute([$nombre, $apellido, $email, $tipo_documento, $telefono, $direccion, $id]);

    // Manejar subida de foto de perfil si la hay
    if (!empty($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
        $uploadsDir = $root . '/public/uploads/usuarios';
        if (!is_dir($uploadsDir)) @mkdir($uploadsDir, 0755, true);
        // obtener foto anterior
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
                // eliminar anterior
                if (!empty($oldFoto)) {
                    $oldPath = $uploadsDir . '/' . $oldFoto;
                    if (file_exists($oldPath)) @unlink($oldPath);
                    $oldThumb = $uploadsDir . '/thumbs/' . $oldFoto;
                    if (file_exists($oldThumb)) @unlink($oldThumb);
                }

                $s2 = $pdo->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id_usuario = ?");
                $s2->execute([$newName, $id]);

                // actualizar sesión también para admin
                $_SESSION['usuario_foto'] = $newName;
            }
        }
    }

    // Notificación: admin actualizado (para admin mismo) and system log
    $mensaje_admin = "Perfil admin actualizado.";
    $ins = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('sistema', NULL, ?, 'admin', 0)");
    $ins->execute([$mensaje_admin]);

    // Contar notifs admin no leídas
    $c = $pdo->prepare("SELECT COUNT(*) AS c FROM notificaciones WHERE destino_usuario = 'admin' AND leido = 0");
    $c->execute(); $row = $c->fetch(); $count = $row['c'] ?? 0;

    echo json_encode(['success'=>true,'notif_count'=>$count]);
} catch (PDOException $e) {
    error_log('update_perfil_admin error: '.$e->getMessage());
    echo json_encode(['success'=>false,'message'=>'Error interno']);
}

?>
