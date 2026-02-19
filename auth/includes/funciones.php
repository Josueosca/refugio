<?php
// includes/funciones.php

/**
 * Verificar si usuario ya existe
 */
function usuarioExiste($email, $id_usuario, $mysqli) {
    // Buscar por email o por id_usuario (que es el número de documento)
    $sql = "SELECT id_usuario FROM usuarios WHERE email = ? OR id_usuario = ?";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        error_log("Error en prepare: " . $mysqli->error);
        return false;
    }
    $stmt->bind_param("ss", $email, $id_usuario);
    $stmt->execute();
    $stmt->store_result();
    $existe = $stmt->num_rows > 0;
    $stmt->close();
    return $existe;
}

/**
 * Verifica si un email ya existe
 */
function emailExiste($email, $mysqli) {
    $sql = "SELECT id_usuario FROM usuarios WHERE email = ?";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    $existe = $stmt->num_rows > 0;
    $stmt->close();
    return $existe;
}

/**
 * Verifica si una cédula (id_usuario) ya existe
 */
function cedulaExiste($id_usuario, $mysqli) {
    $sql = "SELECT id_usuario FROM usuarios WHERE id_usuario = ?";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) return false;
    $stmt->bind_param("s", $id_usuario);
    $stmt->execute();
    $stmt->store_result();
    $existe = $stmt->num_rows > 0;
    $stmt->close();
    return $existe;
}

/**
 * Subir imagen de perfil
 */
function subirImagenPerfil($file, $id_usuario) {
    // Configuración
    $upload_dir = __DIR__ . '/../assets/uploads/perfil/';
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    // Crear directorio si no existe
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Error al subir archivo'];
    }
    
    // Validar tamaño
    if ($file['size'] > $max_size) {
        return ['success' => false, 'error' => 'La imagen es muy grande (máximo 5MB)'];
    }
    
    // Validar tipo
    $file_type = mime_content_type($file['tmp_name']);
    if (!in_array($file_type, $allowed_types)) {
        return ['success' => false, 'error' => 'Formato no permitido. Solo JPG, PNG o GIF'];
    }
    
    // Obtener extensión
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $nombre_archivo = 'perfil_' . $id_usuario . '_' . time() . '.' . $extension;
    $ruta_destino = $upload_dir . $nombre_archivo;
    
    // Mover archivo
    if (move_uploaded_file($file['tmp_name'], $ruta_destino)) {
        return [
            'success' => true, 
            'nombre_archivo' => $nombre_archivo,
            'ruta_relativa' => 'assets/uploads/perfil/' . $nombre_archivo
        ];
    }
    
    return ['success' => false, 'error' => 'No se pudo guardar la imagen'];
}

/**
 * Registrar nuevo usuario
 */
function registrarUsuario($datos, $mysqli) {
    // Validar datos requeridos (al menos la primera pregunta)
    $required = ['id_usuario', 'tipo_documento', 'email', 'nombre', 'apellido', 'password', 'pregunta1', 'respuesta1'];
    foreach ($required as $field) {
        if (empty($datos[$field])) {
            return ['success' => false, 'error' => "El campo $field es requerido"];
        }
    }

    // Validaciones adicionales
    // 1) Email único
    if (emailExiste($datos['email'], $mysqli)) {
        return ['success' => false, 'error' => 'El correo electrónico ya está registrado'];
    }

    // 2) id_usuario único
    // 2) id_usuario: validar que sea sólo dígitos y tenga entre 7 y 9 caracteres
    $id_clean = preg_replace('/\D/', '', $datos['id_usuario']);
    if ($id_clean === '' || mb_strlen($id_clean) < 7 || mb_strlen($id_clean) > 9) {
        return ['success' => false, 'error' => 'La cédula debe tener entre 7 y 9 números'];
    }
    if (cedulaExiste($id_clean, $mysqli)) {
        return ['success' => false, 'error' => 'El número de documento ya está registrado'];
    }
    // asegurar que el valor se use normalizado
    $datos['id_usuario'] = $id_clean;

    // 3) Email: la parte local (antes de @) debe ser solo dígitos y tener entre 6 y 10 caracteres
    $parts = explode('@', $datos['email']);
    if (count($parts) !== 2) {
        return ['success' => false, 'error' => 'Formato de correo inválido'];
    }
    $local = $parts[0];
        // Permitir letras y números (alfanumérico) entre 6 y 10 caracteres
        if (!preg_match('/^[\p{L}\d]{6,10}$/u', $local)) {
            return ['success' => false, 'error' => 'La parte antes de @ debe contener sólo letras y/o números y tener entre 6 y 10 caracteres'];
    }

    // 4) Nombre y apellido solo letras y espacios, máximo 20 caracteres
    $nombre = $datos['nombre'];
    $apellido = $datos['apellido'];
    if (mb_strlen($nombre) > 20 || !preg_match('/^[\p{L} ]{1,20}$/u', $nombre)) {
        return ['success' => false, 'error' => 'El nombre sólo debe contener letras y espacios, máximo 20 caracteres'];
    }
    if (mb_strlen($apellido) > 20 || !preg_match('/^[\p{L} ]{1,20}$/u', $apellido)) {
        return ['success' => false, 'error' => 'El apellido sólo debe contener letras y espacios, máximo 20 caracteres'];
    }

    // 5) Validar que las preguntas de seguridad no se repitan y respuestas para las seleccionadas
    $preguntas = [];
    if (!empty($datos['pregunta1'])) $preguntas[] = $datos['pregunta1'];
    if (!empty($datos['pregunta2'])) $preguntas[] = $datos['pregunta2'];
    if (!empty($datos['pregunta3'])) $preguntas[] = $datos['pregunta3'];
    if (count($preguntas) !== count(array_unique($preguntas))) {
        return ['success' => false, 'error' => 'No puede repetir la misma pregunta de seguridad'];
    }

    // Asegurar que si pregunta está seleccionada, su respuesta no esté vacía
    if (!empty($datos['pregunta1']) && empty($datos['respuesta1'])) {
        return ['success' => false, 'error' => 'Debe responder la pregunta 1'];
    }
    if (!empty($datos['pregunta2']) && empty($datos['respuesta2'])) {
        return ['success' => false, 'error' => 'Debe responder la pregunta 2'];
    }
    if (!empty($datos['pregunta3']) && empty($datos['respuesta3'])) {
        return ['success' => false, 'error' => 'Debe responder la pregunta 3'];
    }

    // Hash de contraseña
    $password_hash = password_hash($datos['password'], PASSWORD_DEFAULT);

    // Preparar consulta - soporta hasta 3 preguntas/respuestas (columnas nuevas)
    $sql = "INSERT INTO usuarios (
        id_usuario, tipo_documento, email, password_hash, nombre, apellido, 
        pregunta_seguridad, respuesta_seguridad, pregunta_seguridad_2, respuesta_seguridad_2, pregunta_seguridad_3, respuesta_seguridad_3, rol, fecha_registro
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'publico', NOW())";

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        error_log("Error en prepare: " . $mysqli->error);
        return ['success' => false, 'error' => 'Error al preparar consulta: ' . $mysqli->error];
    }

    // Preparar variables locales: bind_param requiere variables (paso por referencia)
    $id_usuario_v     = $datos['id_usuario'];
    $tipo_documento_v = $datos['tipo_documento'];
    $email_v          = $datos['email'];
    $nombre_v         = $datos['nombre'];
    $apellido_v       = $datos['apellido'];
    $preg1_v          = $datos['pregunta1'];
    $res1_v           = $datos['respuesta1'];
    $preg2_v          = $datos['pregunta2'] ?? null;
    $res2_v           = $datos['respuesta2'] ?? null;
    $preg3_v          = $datos['pregunta3'] ?? null;
    $res3_v           = $datos['respuesta3'] ?? null;

    $stmt->bind_param(
        "ssssssssssss",
        $id_usuario_v,
        $tipo_documento_v,
        $email_v,
        $password_hash,
        $nombre_v,
        $apellido_v,
        $preg1_v,
        $res1_v,
        $preg2_v,
        $res2_v,
        $preg3_v,
        $res3_v
    );

    if ($stmt->execute()) {
        $id = $datos['id_usuario'];  // El ID es el número de documento que ingresó el usuario
        $stmt->close();
        return ['success' => true, 'id_usuario' => $id];
    } else {
        $error = $mysqli->error;
        $stmt->close();
        error_log("Error en execute: " . $error);
        return ['success' => false, 'error' => 'Error al registrar: ' . $error];
    }
}

/**
 * Iniciar sesión - Modificado para aceptar email o id_usuario (documento)
 */
function iniciarSesion($identificador, $password, $mysqli) {
    // $identificador puede ser email o id_usuario (número de documento)
    $sql = "SELECT id_usuario, email, password_hash, nombre, apellido, rol, foto_perfil, activo 
            FROM usuarios WHERE email = ? OR id_usuario = ?";
    
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return ['success' => false, 'error' => 'Error en la consulta'];
    }
    
    $stmt->bind_param("ss", $identificador, $identificador);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        // Verificar contraseña
        if (password_verify($password, $usuario['password_hash'])) {
            if ($usuario['activo'] == 1) {
                // Crear sesión
                $_SESSION['usuario_id'] = $usuario['id_usuario'];  // Ahora es el documento
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_apellido'] = $usuario['apellido'];
                $_SESSION['usuario_rol'] = $usuario['rol'];
                $_SESSION['usuario_foto'] = $usuario['foto_perfil'];
                
                return ['success' => true, 'usuario' => $usuario];
            } else {
                return ['success' => false, 'error' => 'Usuario inactivo'];
            }
        }
    }
    
    return ['success' => false, 'error' => 'Credenciales incorrectas'];
}

/**
 * Recuperar contraseña
 */
function recuperarContraseña($email, $mysqli) {
    $sql = "SELECT id_usuario, pregunta_seguridad, pregunta_seguridad_2, pregunta_seguridad_3 FROM usuarios WHERE email = ?";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return ['success' => false, 'error' => 'Error en la consulta'];
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        // Recoger preguntas no vacías
        $preguntas = [];
        if (!empty($usuario['pregunta_seguridad'])) $preguntas[1] = $usuario['pregunta_seguridad'];
        if (!empty($usuario['pregunta_seguridad_2'])) $preguntas[2] = $usuario['pregunta_seguridad_2'];
        if (!empty($usuario['pregunta_seguridad_3'])) $preguntas[3] = $usuario['pregunta_seguridad_3'];

        if (empty($preguntas)) {
            return ['success' => false, 'error' => 'No hay preguntas de seguridad registradas'];
        }

        // Seleccionar una pregunta aleatoria
        $indices = array_keys($preguntas);
        $chosenIndex = $indices[array_rand($indices)];
        $chosenQuestion = $preguntas[$chosenIndex];

        return [
            'success' => true,
            'pregunta' => $chosenQuestion,
            'id_usuario' => $usuario['id_usuario'],
            'index' => $chosenIndex
        ];
    }

    return ['success' => false, 'error' => 'Email no encontrado'];
}

/**
 * Verificar respuesta de seguridad
 */
function verificarRespuesta($id_usuario, $respuesta, $index, $mysqli) {
    // index indica qué respuesta comparar (1,2,3)
    $col = '';
    switch ($index) {
        case 1: $col = 'respuesta_seguridad'; break;
        case 2: $col = 'respuesta_seguridad_2'; break;
        case 3: $col = 'respuesta_seguridad_3'; break;
        default: return false;
    }

    $sql = "SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND $col = ?";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param("ss", $id_usuario, $respuesta);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->close();
        return true;
    }

    $stmt->close();
    return false;
}

/**
 * Actualizar contraseña
 */
function actualizarPassword($id_usuario, $nueva_password, $mysqli) {
    $password_hash = password_hash($nueva_password, PASSWORD_DEFAULT);
    
    $sql = "UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return false;
    }
    
    // Cambiado "si" a "ss" porque id_usuario ahora es VARCHAR
    $stmt->bind_param("ss", $password_hash, $id_usuario);
    
    if ($stmt->execute()) {
        $stmt->close();
        return true;
    }
    
    $stmt->close();
    return false;
}
?>