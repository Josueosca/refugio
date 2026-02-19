<?php
// Generar notificaciones para jornadas próximas (ejecutar vía cron o manualmente)
session_start();
$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';
header('Content-Type: application/json');

if ($pdo === null) {
    echo json_encode(['success'=>false,'message'=>'No hay conexión PDO']);
    exit;
}

try {
    // Buscar jornadas programadas dentro de los próximos 3 días
    $s = $pdo->prepare("SELECT id_jornada, titulo, fecha, hora_inicio, ubicacion FROM jornadas WHERE estado = 'programada' AND fecha >= CURDATE() AND DATEDIFF(fecha, CURDATE()) <= 3");
    $s->execute();
    $jornadas = $s->fetchAll();
    $created = 0;
    if (!empty($jornadas)) {
        // Obtener usuarios activos
        $u = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE activo = 1");
        $u->execute();
        $users = $u->fetchAll();
        foreach ($jornadas as $j) {
            $mensaje = "Jornada: {$j['titulo']} el {$j['fecha']} a las {$j['hora_inicio']} en {$j['ubicacion']}";
            // Notificar admin
            $ins = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('jornada', ?, ?, 'admin', 0)");
            $ins->execute([$j['id_jornada'], $mensaje]);
            $created++;
            // Notificar a cada usuario (puede ser muchas filas)
            $ins2 = $pdo->prepare("INSERT INTO notificaciones (tipo, tipo_id, mensaje, destino_usuario, leido) VALUES ('jornada', ?, ?, ?, 0)");
            foreach ($users as $usr) {
                $ins2->execute([$j['id_jornada'], $mensaje, $usr['id_usuario']]);
                $created++;
            }
        }
    }
    echo json_encode(['success'=>true,'created'=>$created]);
} catch (Exception $e) {
    error_log('generar_notifs_jornadas error: ' . $e->getMessage());
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

?>
