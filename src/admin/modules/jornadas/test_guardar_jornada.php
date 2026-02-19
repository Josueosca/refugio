<?php
// test_guardar_jornada.php
// Script de prueba para simular un POST a guardar_jornada.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Asegurar que corra desde CLI
if (PHP_SAPI !== 'cli') {
    echo "Este script debe ejecutarse desde la línea de comandos (CLI).\n";
    exit;
}

// Preparar datos de prueba
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'tipo' => 'esterilizacion',
    'titulo' => 'Prueba Automatizada '.time(),
    'descripcion' => 'Descripción de prueba',
    'fecha' => date('Y-m-d', strtotime('+2 days')),
    'hora_inicio' => '09:00',
    'hora_fin' => '12:00',
    'ubicacion' => 'Centro de pruebas',
    'direccion' => 'Calle Falsa 123',
    'capacidad_maxima' => 50,
    'veterinarios_asignados' => 'Dr. Prueba'
];

ob_start();
require __DIR__ . '/guardar_jornada.php';
$output = ob_get_clean();

echo "Respuesta del endpoint:\n";
echo $output . "\n\n";

$result = json_decode($output, true);
if (!$result) {
    echo "No se pudo decodificar JSON de respuesta.\n";
    exit(1);
}

if ($result['success']) {
    $id = $result['id'] ?? null;
    echo "Inserción reportada exitosa. id: $id\n";

    // Verificar en base de datos usando la conexión cargada por guardar_jornada.php
    if (isset($mysqli) && $mysqli) {
        $stmt = $mysqli->prepare('SELECT * FROM jornadas WHERE id_jornada = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $fila = $res->fetch_assoc();

        if ($fila) {
            echo "Registro encontrado en BD:\n";
            print_r($fila);

            // Limpiar: eliminar registro de prueba
            $stmtDel = $mysqli->prepare('DELETE FROM jornadas WHERE id_jornada = ?');
            $stmtDel->bind_param('i', $id);
            $stmtDel->execute();
            echo "Registro de prueba eliminado.\n";
            $stmtDel->close();
        } else {
            echo "No se encontró el registro en la BD, a pesar de la respuesta de éxito.\n";
        }

        $stmt->close();
    } else {
        echo "La variable \$mysqli no está disponible para verificar la BD.\n";
    }

    exit(0);
} else {
    echo "La petición devolvió error: " . ($result['message'] ?? 'sin mensaje') . "\n";
    exit(2);
}
