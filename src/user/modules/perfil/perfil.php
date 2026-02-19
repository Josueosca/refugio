<?php
// src/user/modules/perfil/perfil.php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /proyecto-refugio/src/user/index.php');
    exit;
}

$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';

$userId = $_SESSION['usuario_id'];
$user = [];
$preguntas_seguridad = [];
$mensaje = '';
$error = '';

try {
    // Obtener datos del usuario
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    // Las preguntas de seguridad están en la tabla `usuarios` (columnas pregunta_seguridad, respuesta_seguridad, _2, _3)
    $preguntas_seguridad = [];
    for ($i = 1; $i <= 3; $i++) {
        $q_col = 'pregunta_seguridad' . ($i === 1 ? '' : '_' . $i);
        $r_col = 'respuesta_seguridad' . ($i === 1 ? '' : '_' . $i);
        if (isset($user[$q_col]) && ($user[$q_col] !== '' || ($user[$r_col] ?? '') !== '')) {
            $preguntas_seguridad[] = [
                'pregunta' => $user[$q_col] ?? '',
                'respuesta' => $user[$r_col] ?? '',
                'id_pregunta' => null
            ];
        }
    }
} catch (Exception $e) {
    $error = "Error al cargar datos: " . $e->getMessage();
}

$preguntas_disponibles = [
    '¿Cuál es el nombre de tu madre?',
    '¿Cuál es el nombre de tu primera mascota?',
    '¿En qué ciudad naciste?',
    '¿Cuál es el nombre de tu escuela primaria?',
    '¿Cuál es tu comida favorita?',
    '¿Cuál fue tu primer trabajo?',
    '¿Cuál es el nombre de tu abuela?'
];

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion === 'actualizar_perfil') {
        try {
            $nombre = trim($_POST['nombre'] ?? '');
            $apellido = trim($_POST['apellido'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefono = trim($_POST['telefono'] ?? '');
            $direccion = trim($_POST['direccion'] ?? '');
            
            if (empty($nombre) || empty($apellido) || empty($email)) {
                throw new Exception("Nombre, apellido y email son obligatorios");
            }
            
            $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = ? AND id_usuario != ?");
            $stmt->execute([$email, $userId]);
            if ($stmt->fetch()) {
                throw new Exception("El email ya está en uso por otro usuario");
            }
            
            $sql = "UPDATE usuarios SET 
                    nombre = ?, 
                    apellido = ?, 
                    email = ?, 
                    telefono = ?, 
                    direccion = ? 
                    WHERE id_usuario = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$nombre, $apellido, $email, $telefono, $direccion, $userId]);
            
            // Foto de perfil
            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                $foto = $_FILES['foto_perfil'];
                $ext = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));
                $extensiones_permitidas = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($ext, $extensiones_permitidas) && $foto['size'] <= 5 * 1024 * 1024) {
                    $nombre_archivo = "user_{$userId}_" . time() . ".{$ext}";
                    $ruta_dir = $root . "/public/uploads/usuarios/";
                    $ruta_destino = $ruta_dir . $nombre_archivo;

                    if (!is_dir($ruta_dir)) {
                        if (!@mkdir($ruta_dir, 0755, true) && !is_dir($ruta_dir)) {
                            throw new Exception('No se pudo crear la carpeta de uploads: ' . $ruta_dir);
                        }
                    }

                    if (move_uploaded_file($foto['tmp_name'], $ruta_destino)) {
                        if (!empty($user['foto_perfil'])) {
                            $foto_anterior = $ruta_dir . $user['foto_perfil'];
                            if (file_exists($foto_anterior)) {
                                @unlink($foto_anterior);
                            }
                            $thumb_anterior = $ruta_dir . 'thumbs/' . $user['foto_perfil'];
                            if (file_exists($thumb_anterior)) {
                                @unlink($thumb_anterior);
                            }
                        }

                        $stmt = $pdo->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id_usuario = ?");
                        $stmt->execute([$nombre_archivo, $userId]);
                        $user['foto_perfil'] = $nombre_archivo;
                        // actualizar sesión para que header muestre la nueva foto
                        $_SESSION['usuario_foto'] = $nombre_archivo;
                    } else {
                        throw new Exception('Error al mover el archivo subido a destino: ' . $ruta_destino);
                    }
                }
            }
            
            $mensaje = "Perfil actualizado correctamente";
            
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
    
    elseif ($accion === 'cambiar_password') {
        try {
            $password_actual = $_POST['password_actual'] ?? '';
            $password_nuevo = $_POST['password_nuevo'] ?? '';
            $password_confirmar = $_POST['password_confirmar'] ?? '';
            
            $stmt = $pdo->prepare("SELECT password_hash FROM usuarios WHERE id_usuario = ?");
            $stmt->execute([$userId]);
            $hash_actual = $stmt->fetchColumn();
            
            if (!password_verify($password_actual, $hash_actual)) {
                throw new Exception("La contraseña actual es incorrecta");
            }
            
            if (strlen($password_nuevo) < 6) {
                throw new Exception("La nueva contraseña debe tener al menos 6 caracteres");
            }
            
            if ($password_nuevo !== $password_confirmar) {
                throw new Exception("Las contraseñas no coinciden");
            }
            
            $hash_nuevo = password_hash($password_nuevo, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?");
            $stmt->execute([$hash_nuevo, $userId]);
            
            $mensaje = "Contraseña cambiada correctamente";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
    
    elseif ($accion === 'actualizar_preguntas') {
        try {
            // Actualizar columnas en `usuarios` (pregunta_seguridad, respuesta_seguridad, _2, _3)
            $updateCols = [];
            $updateVals = [];
            for ($i = 1; $i <= 3; $i++) {
                $preg_col = 'pregunta_seguridad' . ($i === 1 ? '' : '_' . $i);
                $res_col = 'respuesta_seguridad' . ($i === 1 ? '' : '_' . $i);

                $pregunta_nueva = trim($_POST["pregunta{$i}"] ?? '');
                $respuesta_nueva = trim($_POST["respuesta{$i}"] ?? '');

                // Si no envía nada para esta posición, conservar valor existente
                if ($pregunta_nueva === '' && $respuesta_nueva === '') {
                    continue;
                }

                if ($pregunta_nueva !== '') {
                    $updateCols[] = "$preg_col = ?";
                    $updateVals[] = $pregunta_nueva;
                }
                if ($respuesta_nueva !== '') {
                    $updateCols[] = "$res_col = ?";
                    $updateVals[] = $respuesta_nueva;
                }
            }

            if (!empty($updateCols)) {
                $sql = "UPDATE usuarios SET " . implode(', ', $updateCols) . " WHERE id_usuario = ?";
                $updateVals[] = $userId;
                $stmt = $pdo->prepare($sql);
                $stmt->execute($updateVals);
            }

            // Recargar datos de usuario y reconstruir preguntas
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();

            $preguntas_seguridad = [];
            for ($i = 1; $i <= 3; $i++) {
                $q_col = 'pregunta_seguridad' . ($i === 1 ? '' : '_' . $i);
                $r_col = 'respuesta_seguridad' . ($i === 1 ? '' : '_' . $i);
                if (isset($user[$q_col]) && ($user[$q_col] !== '' || ($user[$r_col] ?? '') !== '')) {
                    $preguntas_seguridad[] = [
                        'pregunta' => $user[$q_col] ?? '',
                        'respuesta' => $user[$r_col] ?? '',
                        'id_pregunta' => null
                    ];
                }
            }

            $mensaje = "Preguntas de seguridad actualizadas correctamente";
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="es" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Usuario</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- estilos del módulo de usuario -->
    <link rel="stylesheet" href="/proyecto-refugio/src/user/modules/perfil/css/perfil usuario.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/footer.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/sidebar.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/header.css">
    <link rel="stylesheet" href="/proyecto-refugio/src/user/css/estilos.css">
</head>
<?php include_once $root . '/config/verificar_sesion.php'; ?>
<body class="h-full">
    <?php include $root . '/src/includes/loader.php'; ?>
    <?php include $root . '/src/user/includes/sidebar_user.php'; ?>
    <?php include $root . '/src/user/includes/header_user.php'; ?>

    <main class="main-content perfil-user-container">
        <!-- Descomenta este encabezado si lo quieres -->
        <!--
        <div class="perfil-header">
            <div class="perfil-titulo">
                <h1><i class="fas fa-user"></i> Mi Perfil</h1>
                <p>Gestiona tu información personal y seguridad</p>
            </div>
        </div>
        -->

        <?php if ($mensaje): ?>
        <div class="message success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="message error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <div class="perfil-grid">
            <!-- COLUMNA IZQUIERDA: INFORMACIÓN BÁSICA -->
            <div class="perfil-columna">
                <div class="perfil-card">
                    <div class="perfil-card-header">
                        <h2><i class="fas fa-id-card"></i> Información Personal</h2>
                    </div>
                    
                    <form method="POST" action="" enctype="multipart/form-data" class="perfil-form">
                        <input type="hidden" name="accion" value="actualizar_perfil">
                        
                        <!-- FOTO DE PERFIL -->
                        <div class="perfil-foto-section">
                            <div class="foto-container">
                                <?php if(!empty($user['foto_perfil'])): ?>
                                    <img src="/proyecto-refugio/public/uploads/usuarios/<?php echo htmlspecialchars($user['foto_perfil']); ?>" 
                                         alt="Foto de perfil" 
                                         class="foto-perfil"
                                         id="fotoPreview">
                                <?php else: ?>
                                    <div class="foto-placeholder">
                                        <i class="fas fa-user-circle"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="foto-upload">
                                <label for="foto_perfil" class="btn btn-outline">
                                    <i class="fas fa-camera"></i> Cambiar foto
                                </label>
                                <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*" 
                                       onchange="previewPerfilImage(this)" hidden>
                                <p class="foto-info">JPG, PNG o GIF - Máx. 5MB</p>
                            </div>
                        </div>

                        <!-- DATOS BÁSICOS -->
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="nombre"><i class="fas fa-signature"></i> Nombre *</label>
                                <input type="text" id="nombre" name="nombre" required 
                                       value="<?php echo htmlspecialchars($user['nombre'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="apellido"><i class="fas fa-users"></i> Apellido *</label>
                                <input type="text" id="apellido" name="apellido" required 
                                       value="<?php echo htmlspecialchars($user['apellido'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="email"><i class="fas fa-envelope"></i> Email *</label>
                                <input type="email" id="email" name="email" required 
                                    value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                                <div id="emailFeedback" class="email-feedback" style="color: #dc2626; margin-top:6px; font-size:0.9rem; display:none;"></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="telefono"><i class="fas fa-phone"></i> Teléfono</label>
                                <input type="tel" id="telefono" name="telefono" 
                                       value="<?php echo htmlspecialchars($user['telefono'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="direccion"><i class="fas fa-home"></i> Dirección</label>
                                <textarea id="direccion" name="direccion" rows="3"><?php echo htmlspecialchars($user['direccion'] ?? ''); ?></textarea>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Guardar cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- COLUMNA DERECHA: SEGURIDAD -->
            <div class="perfil-columna">
                <!-- CAMBIO DE CONTRASEÑA -->
                <div class="perfil-card">
                    <div class="perfil-card-header">
                        <h2><i class="fas fa-lock"></i> Cambiar Contraseña</h2>
                    </div>
                    
                    <form method="POST" action="" class="perfil-form">
                        <input type="hidden" name="accion" value="cambiar_password">
                        
                        <div class="form-group">
                            <label for="password_actual"><i class="fas fa-key"></i> Contraseña Actual *</label>
                            <div class="password-container">
                                <input type="password" id="password_actual" name="password_actual" required>
                                <button type="button" class="password-toggle" onclick="togglePassword('password_actual')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="password_nuevo"><i class="fas fa-lock"></i> Nueva Contraseña *</label>
                            <div class="password-container">
                                <input type="password" id="password_nuevo" name="password_nuevo" required minlength="6">
                                <button type="button" class="password-toggle" onclick="togglePassword('password_nuevo')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength">
                                <div class="strength-bar" id="passwordStrength"></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="password_confirmar"><i class="fas fa-lock"></i> Confirmar Contraseña *</label>
                            <div class="password-container">
                                <input type="password" id="password_confirmar" name="password_confirmar" required minlength="6">
                                <button type="button" class="password-toggle" onclick="togglePassword('password_confirmar')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key"></i> Cambiar contraseña
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- PREGUNTAS DE SEGURIDAD (Mantengo la sección aunque no esté visible por defecto) -->
                <?php if (count($preguntas_seguridad) > 0 || true): // Cambia 'true' a 'false' si no quieres mostrar esta sección ?>
                <div class="perfil-card">
                    <div class="perfil-card-header">
                        <h2><i class="fas fa-shield-alt"></i> Preguntas de Seguridad</h2>
                    </div>
                    
                    <form method="POST" action="" class="perfil-form">
                        <input type="hidden" name="accion" value="actualizar_preguntas">
                        
                        <p class="form-description">
                            Elige y responde hasta 3 preguntas de seguridad para recuperar tu cuenta si olvidas tu contraseña.
                        </p>
                        
                        <?php for ($i = 1; $i <= 3; $i++): 
                            $pregunta_actual = $preguntas_seguridad[$i-1] ?? null;
                            $hasRespuesta = !empty($pregunta_actual['respuesta']);
                        ?>
                        <div class="pregunta-group">
                            <label>Pregunta <?php echo $i; ?> <?php echo $i === 1 ? '*': '(opcional)'; ?></label>
                            <select name="pregunta<?php echo $i; ?>" class="pregunta-select" data-index="<?php echo $i; ?>">
                                <option value=""><?php echo $i === 1 ? 'Selecciona una pregunta' : '(ninguna)'; ?></option>
                                <?php foreach ($preguntas_disponibles as $pregunta): ?>
                                <option value="<?php echo htmlspecialchars($pregunta); ?>" 
                                    <?php echo ($pregunta_actual['pregunta'] ?? '') === $pregunta ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pregunta); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            
                            <input type="text" name="respuesta<?php echo $i; ?>" 
                                placeholder="<?php echo $hasRespuesta ? '••••••' : 'Tu respuesta'; ?>" 
                                value="" 
                                <?php echo ($i === 1 && !$hasRespuesta) ? 'required' : ''; ?>>
                        </div>
                        <?php endfor; ?>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-shield-alt"></i> Guardar preguntas
                            </button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
                
                <!-- INFORMACIÓN DE CUENTA -->
                <div class="perfil-card">
                    <div class="perfil-card-header">
                        <h2><i class="fas fa-info-circle"></i> Información de Cuenta</h2>
                    </div>
                    
                    <div class="account-info">
                        <div class="info-item">
                            <span class="info-label"><i class="fas fa-id-card"></i> ID de Usuario:</span>
                            <span class="info-value"><?php echo htmlspecialchars($user['id_usuario'] ?? ''); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label"><i class="fas fa-user-tag"></i> Rol:</span>
                            <span class="info-value badge badge-user">Usuario</span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label"><i class="fas fa-calendar-alt"></i> Último acceso:</span>
                            <span class="info-value">
                                <?php 
                                $ultimo_acceso = $user['ultimo_acceso'] ?? date('Y-m-d H:i:s');
                                echo date('d/m/Y H:i', strtotime($ultimo_acceso));
                                ?>
                            </span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label"><i class="fas fa-calendar-plus"></i> Fecha de registro:</span>
                            <span class="info-value">
                                <?php 
                                $fecha_registro = $user['fecha_registro'] ?? date('Y-m-d H:i:s');
                                echo date('d/m/Y', strtotime($fecha_registro));
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
    // Previsualización de imagen de perfil
    function previewPerfilImage(input) {
        const preview = document.getElementById('fotoPreview');
        if (!preview) {
            const container = document.querySelector('.foto-container');
            const img = document.createElement('img');
            img.id = 'fotoPreview';
            img.className = 'foto-perfil';
            container.innerHTML = '';
            container.appendChild(img);
        }
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('fotoPreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
    
    // Mostrar/ocultar contraseña
    function togglePassword(inputId) {
        const input = document.getElementById(inputId);
        const toggleBtn = input.nextElementSibling;
        const icon = toggleBtn.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    
    // Validar fortaleza de contraseña
    document.getElementById('password_nuevo')?.addEventListener('input', function() {
        const password = this.value;
        const strengthBar = document.getElementById('passwordStrength');
        if (!strengthBar) return;
        
        let strength = 0;
        
        if (password.length >= 6) strength += 25;
        if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
        if (password.match(/\d/)) strength += 25;
        if (password.match(/[^a-zA-Z\d]/)) strength += 25;
        
        strengthBar.style.width = strength + '%';
        
        strengthBar.className = 'strength-bar';
        if (strength < 50) {
            strengthBar.classList.add('strength-weak');
        } else if (strength < 75) {
            strengthBar.classList.add('strength-fair');
        } else if (strength < 100) {
            strengthBar.classList.add('strength-good');
        } else {
            strengthBar.classList.add('strength-strong');
        }
    });
    
    // Sincronizar preguntas de seguridad para evitar duplicados
    function syncPreguntasSeguridad() {
        const selects = document.querySelectorAll('.pregunta-select');
        const values = Array.from(selects).map(s => s.value).filter(v => v);
        
        selects.forEach(select => {
            Array.from(select.options).forEach(opt => {
                if (opt.value && values.includes(opt.value) && opt.value !== select.value) {
                    opt.disabled = true;
                } else {
                    opt.disabled = false;
                }
            });
        });
    }
    
    // Inicializar sincronización de preguntas
    document.querySelectorAll('.pregunta-select').forEach(select => {
        select.addEventListener('change', syncPreguntasSeguridad);
    });
    
    window.addEventListener('load', syncPreguntasSeguridad);
    
    // Validación de formularios
    document.querySelectorAll('.perfil-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            // Validar cambio de contraseña
            if (this.querySelector('input[name="accion"]').value === 'cambiar_password') {
                const password = document.getElementById('password_nuevo').value;
                const confirmPassword = document.getElementById('password_confirmar').value;
                
                if (password !== confirmPassword) {
                    e.preventDefault();
                    alert('Las contraseñas no coinciden');
                    return false;
                }
                
                if (password.length < 6) {
                    e.preventDefault();
                    alert('La contraseña debe tener al menos 6 caracteres');
                    return false;
                }
            }
            
            // Validar preguntas de seguridad
            if (this.querySelector('input[name="accion"]').value === 'actualizar_preguntas') {
                const selected = [];
                for (let i = 1; i <= 3; i++) {
                    const pregunta = this.querySelector(`[name="pregunta${i}"]`).value;
                    const respuesta = this.querySelector(`[name="respuesta${i}"]`).value;
                    
                    if (pregunta && respuesta) {
                        if (selected.includes(pregunta)) {
                            e.preventDefault();
                            alert('No puede repetir la misma pregunta de seguridad');
                            return false;
                        }
                        selected.push(pregunta);
                    }
                }
                
                // Verificar que al menos una pregunta esté completa
                if (selected.length === 0) {
                    e.preventDefault();
                    alert('Debes completar al menos una pregunta de seguridad');
                    return false;
                }
            }
            
            return true;
        });
    });
    
    // Validar email único en tiempo real
    const emailInput = document.getElementById('email');
    const emailFeedback = document.getElementById('emailFeedback');
    const originalEmail = '<?php echo $user["email"] ?? ""; ?>';
    if (emailInput && emailFeedback) {
        let debounceTimer = null;

        emailInput.addEventListener('input', function() {
            const email = this.value.trim();
            emailFeedback.style.display = 'none';
            emailFeedback.dataset.exists = 'false';
            this.classList.remove('invalid');

            if (!email || email === originalEmail) return;

            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(async () => {
                try {
                    const response = await fetch('/proyecto-refugio/src/user/api/check_email.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ email: email, user_id: '<?php echo $userId; ?>' })
                    });

                    const result = await response.json();
                    if (result.error) {
                        emailFeedback.textContent = result.error;
                        emailFeedback.style.display = 'block';
                        emailFeedback.dataset.exists = 'false';
                        emailInput.classList.add('invalid');
                    } else if (result.exists) {
                        emailFeedback.textContent = 'Este email ya está registrado por otro usuario';
                        emailFeedback.style.display = 'block';
                        emailFeedback.dataset.exists = 'true';
                        emailInput.classList.add('invalid');
                    } else {
                        emailFeedback.textContent = '';
                        emailFeedback.style.display = 'none';
                        emailFeedback.dataset.exists = 'false';
                        emailInput.classList.remove('invalid');
                    }
                } catch (err) {
                    console.error('Error al verificar email:', err);
                }
            }, 500);
        });

        document.querySelectorAll('.perfil-form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const accion = this.querySelector('input[name="accion"]').value;
                if (accion === 'actualizar_perfil') {
                    if (emailFeedback.dataset.exists === 'true') {
                        e.preventDefault();
                        emailFeedback.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        alert('El email ingresado ya está en uso. Elige otro.');
                        emailInput.focus();
                        return false;
                    }
                }
            });
        });
    }
    
    // Agregar clase de validación visual
    document.querySelectorAll('input, select, textarea').forEach(input => {
        input.addEventListener('invalid', function() {
            this.classList.add('invalid');
        });
        
        input.addEventListener('input', function() {
            this.classList.remove('invalid');
        });
    });
    
    // Mostrar confirmación antes de enviar formularios
    document.querySelectorAll('.perfil-form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const accion = this.querySelector('input[name="accion"]').value;
            
            if (accion === 'cambiar_password') {
                if (!confirm('¿Estás seguro de cambiar tu contraseña?')) {
                    e.preventDefault();
                }
            }
        });
    });
    </script>
</body>
</html>