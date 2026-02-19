<?php
// modules/animales/guardar_animal.php
session_start();
$root_path = dirname(__DIR__, 4); // C:\xampp\htdocs\proyecto-refugio
$conexion_path = $root_path . '/config/conexion.php';

// Incluir archivo de conexión y validar la conexión
if (file_exists($conexion_path)) {
    require_once $conexion_path;
} else {
    // Redirigir con error si no existe el archivo de conexión
    header('Location: animales.php?error=' . urlencode('No se encontró el archivo de conexión'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: animales.php');
    exit();
}

$id_animal = $_POST['id_animal'] ?? 0;
$nombre = trim($_POST['nombre']);
$especie = $_POST['especie'];
$raza = trim($_POST['raza'] ?? '');
$edad_meses = $_POST['edad_meses'] ? intval($_POST['edad_meses']) : null;
$tamaño = $_POST['tamaño'] ?? null;
$peso = $_POST['peso'] ? floatval($_POST['peso']) : null;
$color = trim($_POST['color'] ?? '');
$sexo = $_POST['sexo'];
$fecha_rescate = $_POST['fecha_rescate'] ?: null;
$lugar_rescate = trim($_POST['lugar_rescate'] ?? '');
$estado_salud = trim($_POST['estado_salud'] ?? '');
$temperamento = trim($_POST['temperamento'] ?? '');
$observaciones = trim($_POST['observaciones'] ?? '');
$estado = $_POST['estado'];

// Validaciones del servidor
$errors = [];
if (empty($nombre)) { $errors[] = 'El nombre es obligatorio'; }
if (empty($especie)) { $errors[] = 'La especie es obligatoria'; }
$allowed_especies = ['caninos','felinos','aves','ofidios','roedores','tortugas','otros'];
if (!in_array($especie, $allowed_especies)) { $errors[] = 'Especie no válida'; }
$allowed_sexos = ['m','h','hembra','macho','M','H'];
if (!empty($sexo) && !in_array(strtolower($sexo), array_map('strtolower',$allowed_sexos))) { $errors[] = 'Sexo no válido'; }
if (!is_null($edad_meses) && $edad_meses < 0) { $errors[] = 'Edad no válida'; }
if (!is_null($peso) && $peso < 0) { $errors[] = 'Peso no válido'; }

// Límites máximos de edad por especie (en meses)
$max_by_species = [
    'caninos' => 240,   // 20 años
    'felinos' => 300,   // 25 años
    'aves' => 600,      // 50 años
    'ofidios' => 240,   // 20 años
    'roedores' => 60,   // 5 años
    'tortugas' => 1200, // 100 años
    'otros' => 840      // 70 años
];

$especie_key = $especie ?? 'otros';
$max_allowed = $max_by_species[$especie_key] ?? 840;
if (!is_null($edad_meses) && $edad_meses > $max_allowed) {
    $errors[] = 'Edad demasiado alta para la especie seleccionada. Máximo: ' . ($max_allowed/12) . ' años (' . $max_allowed . ' meses).';
}

// Validar archivo de imagen (si se envió)
if (!empty($_FILES['foto']['name'])) {
    $allowed_ext = ['jpg','jpeg','png','gif','webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    if ($_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext)) {
            $errors[] = 'Formato de imagen no permitido: ' . $_FILES['foto']['name'];
        }
        if ($_FILES['foto']['size'] > $max_size) {
            $errors[] = 'La imagen es demasiado grande (máx 5MB): ' . $_FILES['foto']['name'];
        }
    }
}

if (!empty($errors)) {
    $err = implode(' | ', $errors);
    header('Location: animales.php?error=' . urlencode($err));
    exit();
}

try {
    // Verificar que la conexión MySQLi está disponible
    if (!isset($mysqli) || !$mysqli) {
        throw new Exception('No hay conexión a la base de datos');
    }

    if ($id_animal > 0) {
        // Verificar estado actual: si está adoptado, no permitir editar
        $check_sql = "SELECT estado FROM animales WHERE id_animal = ? LIMIT 1";
        $check_stmt = $mysqli->prepare($check_sql);
        if (!$check_stmt) { throw new Exception('Error preparando verificación: ' . $mysqli->error); }
        $check_stmt->bind_param('i', $id_animal);
        $check_stmt->execute();
        $check_res = $check_stmt->get_result();
        $row = $check_res->fetch_assoc();
        $check_stmt->close();
        if ($row && $row['estado'] === 'adoptado') {
            header('Location: animales.php?error=' . urlencode('No se puede editar un animal que ya fue adoptado'));
            exit();
        }

        // Actualizar animal existente
        $sql = "UPDATE animales SET 
                nombre = ?, especie = ?, raza = ?, 
                edad_meses = ?, tamaño = ?, peso = ?, color = ?, 
                sexo = ?, fecha_rescate = ?, lugar_rescate = ?, 
                estado_salud = ?, temperamento = ?, observaciones = ?, 
                estado = ? 
                WHERE id_animal = ?";
        
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) { throw new Exception('Error en la preparación de la consulta: ' . $mysqli->error); }
        $stmt->bind_param("sssissssssssssi", 
            $nombre, $especie, $raza, 
            $edad_meses, $tamaño, $peso, $color, 
            $sexo, $fecha_rescate, $lugar_rescate, 
            $estado_salud, $temperamento, $observaciones, 
            $estado, $id_animal
        );
    } else {
        // Insertar nuevo animal
        $sql = "INSERT INTO animales (
                nombre, especie, raza, 
                edad_meses, tamaño, peso, color, 
                sexo, fecha_rescate, lugar_rescate, 
                estado_salud, temperamento, observaciones, 
                estado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $mysqli->prepare($sql);
        if (!$stmt) { throw new Exception('Error en la preparación de la consulta: ' . $mysqli->error); }
        $stmt->bind_param("sssissssssssss", 
            $nombre, $especie, $raza, 
            $edad_meses, $tamaño, $peso, $color, 
            $sexo, $fecha_rescate, $lugar_rescate, 
            $estado_salud, $temperamento, $observaciones, 
            $estado
        );
    }
    
    $stmt->execute();
    
    $nuevo_id = $id_animal ?: $mysqli->insert_id;
    
    // Procesar foto única si se envió
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../../uploads/animales/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Si estamos editando, eliminar fotos antiguas (archivo + registros)
        if ($id_animal > 0) {
            $sel_sql = "SELECT foto_url FROM animal_fotos WHERE id_animal = ?";
            $sel_stmt = $mysqli->prepare($sel_sql);
            if ($sel_stmt) {
                $sel_stmt->bind_param('i', $id_animal);
                $sel_stmt->execute();
                $res = $sel_stmt->get_result();
                while ($rowf = $res->fetch_assoc()) {
                    $old_path = $upload_dir . $rowf['foto_url'];
                    if (is_file($old_path)) @unlink($old_path);
                }
                $sel_stmt->close();
            }

            $del_sql = "DELETE FROM animal_fotos WHERE id_animal = ?";
            $del_stmt = $mysqli->prepare($del_sql);
            if ($del_stmt) {
                $del_stmt->bind_param('i', $id_animal);
                $del_stmt->execute();
                $del_stmt->close();
            }
        }

        $tmp_name = $_FILES['foto']['tmp_name'];
        $extension = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nombre_archivo = uniqid() . '_' . $nuevo_id . '.' . $extension;
        $destino = $upload_dir . $nombre_archivo;

        if (move_uploaded_file($tmp_name, $destino)) {
            // Guardar en base de datos; la foto será principal
            $sql_foto = "INSERT INTO animal_fotos (id_animal, foto_url, es_principal) VALUES (?, ?, ?)";
            $stmt_foto = $mysqli->prepare($sql_foto);
            if (!$stmt_foto) { throw new Exception('Error en la preparación de la consulta de foto: ' . $mysqli->error); }
            $es_principal = 1;
            $stmt_foto->bind_param("isi", $nuevo_id, $nombre_archivo, $es_principal);
            $stmt_foto->execute();
            $stmt_foto->close();
        }
    }
    
    $stmt->close();
    
    $mensaje = $id_animal ? 'Animal actualizado correctamente' : 'Animal registrado correctamente';
    header("Location: animales.php?mensaje=" . urlencode($mensaje));
    
} catch (Exception $e) {
    $error = "Error: " . $e->getMessage();
    header("Location: animales.php?error=" . urlencode($error));
}
exit();