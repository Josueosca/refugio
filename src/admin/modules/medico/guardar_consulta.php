<?php
session_start();
// Evitar que warnings/avisos rompan la salida JSON
ini_set('display_errors', 0);
error_reporting(E_ALL);
require_once '../../../../config/conexion.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // Validar que sea administrador o veterinario
    $ses_rol = $_SESSION['usuario_rol'] ?? $_SESSION['rol'] ?? '';
    $roles_permitidos = ['admin', 'veterinario'];
    
    if (!isset($_SESSION['usuario_id']) || !in_array($ses_rol, $roles_permitidos)) {
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        exit;
    }

    // Verificar conexión a la base de datos
    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'No hay conexión a la base de datos']);
        exit;
    }
    
    // Obtener datos del formulario
    $id_consulta = isset($_POST['id_consulta']) ? intval($_POST['id_consulta']) : 0;
    $id_animal = intval($_POST['id_animal'] ?? 0);
    $fecha_consulta = trim($_POST['fecha_consulta'] ?? '');
    $veterinario = trim($_POST['veterinario'] ?? '');
    $diagnostico = trim($_POST['diagnostico'] ?? '');
    $tratamiento = trim($_POST['tratamiento'] ?? '');
    $peso = !empty($_POST['peso']) ? floatval($_POST['peso']) : null;
    $temperatura = !empty($_POST['temperatura']) ? floatval($_POST['temperatura']) : null;
    $estado_salud = trim($_POST['estado_salud'] ?? '');
    // Aceptar ambos nombres de campo: preferir 'proximo_control' si viene, sino 'proxima_cita'
    if (!empty($_POST['proximo_control'])) {
        $proxima_cita = trim($_POST['proximo_control']);
    } else {
        $proxima_cita = !empty($_POST['proxima_cita']) ? trim($_POST['proxima_cita']) : null;
    }
    $costo = !empty($_POST['costo']) ? floatval($_POST['costo']) : 0;
    $observaciones = trim($_POST['observaciones'] ?? '');
    $id_usuario = $_SESSION['usuario_id'];
    
    // Validaciones
    if (empty($id_animal) || empty($fecha_consulta) || empty($veterinario) || 
        empty($diagnostico) || empty($tratamiento) || empty($estado_salud)) {
        echo json_encode(['success' => false, 'message' => 'Todos los campos obligatorios deben completarse']);
        exit;
    }
    
    // Obtener datos previos del animal (peso y estado) para validaciones
    $sql_animal = "SELECT id_animal, peso, estado_salud FROM animales WHERE id_animal = ?";
    $stmt_animal = $conn->prepare($sql_animal);
    $stmt_animal->bind_param("i", $id_animal);
    $stmt_animal->execute();
    $result_animal = $stmt_animal->get_result();

    if ($result_animal->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'El animal seleccionado no existe']);
        exit;
    }

    $animal_row = $result_animal->fetch_assoc();
    $peso_prev = is_null($animal_row['peso']) ? null : floatval($animal_row['peso']);
    $estado_prev = $animal_row['estado_salud'] ?? '';

    // Validación: el nuevo peso no puede disminuir más de 10% respecto al peso previo
    if (!is_null($peso) && !is_null($peso_prev) && $peso_prev > 0) {
        $min_allowed = $peso_prev * 0.9; // no más del 10% de disminución
        if ($peso < $min_allowed) {
            echo json_encode(['success' => false, 'message' => sprintf('El peso ingresado (%.2f kg) disminuye más del 10%% respecto al último registro (%.2f kg).', $peso, $peso_prev)]);
            exit;
        }
    }

    // Determinar estado final a guardar: si ya estaba en tratamiento y se vuelve a atender, escalar a 'grave'
    $estado_salud_to_save = $estado_salud;
    if ($estado_prev === 'en_tratamiento' && $estado_salud === 'en_tratamiento') {
        $estado_salud_to_save = 'grave';
    }

    // Actualizar estado de salud del animal (usar estado calculado)
    $sql_update_animal = "UPDATE animales SET estado_salud = ?";
    $params = [$estado_salud_to_save, $id_animal];
    $sql_update_animal .= " WHERE id_animal = ?";
    $stmt_update = $conn->prepare($sql_update_animal);
    $stmt_update->bind_param("si", $estado_salud_to_save, $id_animal);
    $stmt_update->execute();
    
    if ($id_consulta > 0) {
        // Actualizar consulta existente
        $sql = "UPDATE historial_medico SET 
                id_animal = ?, 
                fecha_consulta = ?, 
                veterinario = ?, 
                diagnostico = ?, 
                tratamiento = ?, 
                peso = ?, 
                temperatura = ?, 
                estado_salud = ?, 
                proxima_cita = ?, 
                proximo_control = ?, 
                costo = ?, 
                observaciones = ?,
                id_usuario = ?,
                fecha_actualizacion = NOW()
                WHERE id_consulta = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "issssddsssdsii",
            $id_animal, $fecha_consulta, $veterinario,
            $diagnostico, $tratamiento, $peso, $temperatura,
            $estado_salud_to_save, $proxima_cita, $proxima_cita, $costo, $observaciones,
            $id_usuario, $id_consulta
        );
        
        $mensaje = 'Consulta actualizada correctamente';
    } else {
        // Insertar nueva consulta
        $sql = "INSERT INTO historial_medico (
                id_animal, fecha_consulta, veterinario, diagnostico, 
                tratamiento, peso, temperatura, estado_salud, 
                proxima_cita, proximo_control, costo, observaciones, id_usuario
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "issssddsssdsi",
            $id_animal, $fecha_consulta, $veterinario,
            $diagnostico, $tratamiento, $peso, $temperatura,
            $estado_salud_to_save, $proxima_cita, $proxima_cita, $costo, $observaciones,
            $id_usuario
        );
        
        $mensaje = 'Consulta registrada correctamente';
    }
    
    if ($stmt->execute()) {
        // Si es una nueva consulta, descontar medicamentos mencionados en el tratamiento
        if ($id_consulta === 0 && !empty($tratamiento)) {
            descontarMedicamentos($conn, $tratamiento);
        }

            // Si se proporcionó peso, actualizar el peso del animal en la tabla animales
            if (!is_null($peso)) {
                $sql_up_peso = "UPDATE animales SET peso = ? WHERE id_animal = ?";
                if ($upd = $conn->prepare($sql_up_peso)) {
                    $upd->bind_param('di', $peso, $id_animal);
                    $upd->execute();
                    $upd->close();
                }
            }

        echo json_encode(['success' => true, 'message' => $mensaje]);
    } else {
        $err = $stmt->error ?: $conn->error;
        echo json_encode(['success' => false, 'message' => 'Error al guardar la consulta: ' . $err]);
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

    // ---------------------------------------------------------------------------
    // Función para descontar medicamentos en el inventario
    function descontarMedicamentos($conn, $tratamiento) {
        // Separar por líneas y normalizar
        $lines = preg_split('/\r\n|\r|\n/', $tratamiento);

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;

            // Quitar viñetas como • - * y espacios iniciales
            $line = preg_replace('/^[\x{2022}\*\-\u2023\s]+/u', '', $line);

            // Si el formato incluye ' - ' separar dosis (ej: "Nombre - 2ml")
            $parts = preg_split('/\s-\s/', $line, 2);
            $nombre = trim($parts[0]);

            if (strlen($nombre) < 2) continue;

            // Buscar en inventario (tipo medicamento) por nombre parcial
            $sql = "SELECT id_item, cantidad_actual FROM inventario WHERE nombre LIKE ? AND tipo = 'medicamento' LIMIT 1";
            if ($stmt2 = $conn->prepare($sql)) {
                $like = '%' . $nombre . '%';
                $stmt2->bind_param('s', $like);
                $stmt2->execute();
                $res = $stmt2->get_result();
                if ($row = $res->fetch_assoc()) {
                    $id_item = intval($row['id_item']);
                    $cantidad_actual = intval($row['cantidad_actual']);

                    if ($cantidad_actual > 0) {
                        $sqlUp = "UPDATE inventario SET cantidad_actual = GREATEST(0, cantidad_actual - 1) WHERE id_item = ?";
                        if ($u = $conn->prepare($sqlUp)) {
                            $u->bind_param('i', $id_item);
                            $u->execute();
                            $u->close();
                        }
                    }
                }
                $stmt2->close();
            }
        }
    }

    $conn->close();
?>