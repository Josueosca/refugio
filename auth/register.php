<?php
// register.php
require_once '../config/config.php';

$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/funciones.php';
    
    // Recoger datos
    $datos = [
        'id_usuario' => trim($_POST['id_usuario'] ?? ''),        // Cambiado: cedula -> id_usuario
        'tipo_documento' => $_POST['tipo_documento'] ?? '',      // Nuevo campo
        'email' => trim($_POST['email'] ?? ''),
        'nombre' => trim($_POST['nombre'] ?? ''),
        'apellido' => trim($_POST['apellido'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'pregunta1' => $_POST['pregunta_seguridad_1'] ?? '',
        'respuesta1' => trim($_POST['respuesta_seguridad_1'] ?? ''),
        'pregunta2' => $_POST['pregunta_seguridad_2'] ?? '',
        'respuesta2' => trim($_POST['respuesta_seguridad_2'] ?? ''),
        'pregunta3' => $_POST['pregunta_seguridad_3'] ?? '',
        'respuesta3' => trim($_POST['respuesta_seguridad_3'] ?? ''),
        'telefono' => trim($_POST['telefono'] ?? '')
    ];
    
    // Validar contraseñas
    if ($datos['password'] !== $datos['confirm_password']) {
        $error = 'Las contraseñas no coinciden';
    } elseif (strlen($datos['password']) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Registrar usuario
        $resultado = registrarUsuario($datos, $mysqli);
        
        if ($resultado['success']) {
            $id_usuario = $resultado['id_usuario'];  // Esto ya es la cédula
            
            // Subir foto de perfil si se envió
            if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
                $upload_result = subirImagenPerfil($_FILES['foto_perfil'], $id_usuario);
                
                if ($upload_result['success']) {
                    // Actualizar base de datos con la foto
                    $sql = "UPDATE usuarios SET foto_perfil = ? WHERE id_usuario = ?";
                    $stmt = $mysqli->prepare($sql);
                    $stmt->bind_param("ss", $upload_result['nombre_archivo'], $id_usuario);  // Cambiado "si" a "ss"
                    $stmt->execute();
                    $stmt->close();
                }
            }
            
            // Actualizar teléfono si se proporcionó
            if (!empty($datos['telefono'])) {
                $sql = "UPDATE usuarios SET telefono = ? WHERE id_usuario = ?";
                $stmt = $mysqli->prepare($sql);
                $stmt->bind_param("ss", $datos['telefono'], $id_usuario);  // Cambiado "si" a "ss"
                $stmt->execute();
                $stmt->close();
            }
            
            $mensaje = '¡Registro exitoso! Ahora puedes iniciar sesión.';
            
            // Redireccionar después de 3 segundos
            header("refresh:3;url=login.php");
        } else {
            $error = $resultado['error'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - MISION</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --color-primary: #F3D0C5;
            --color-primary-dark: #e8c2b5;
            --color-secondary: #997D87;
            --color-dark: #4C4444;
            --color-light: #F8F2F0;
            --color-white: #FFFFFF;
            --shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            --border-radius: 16px;
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        /* Fondo de mascotas decorativo */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('https://images.unsplash.com/photo-1548199973-03cce0bbc87b?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0.08;
            z-index: -1;
        }
        
        .animal-icons {
            position: fixed;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
        }
        
        .animal-icon {
            position: absolute;
            font-size: 2rem;
            color: rgba(255, 255, 255, 0.15);
            animation: float 15s infinite ease-in-out;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(5deg); }
        }
        
        .container {
            width: 100%;
            max-width: 1100px;
            display: flex;
            min-height: 700px;
            background: var(--color-white);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            animation: fadeIn 0.8s ease-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Panel izquierdo - Imagen */
        .image-panel {
            flex: 1;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .image-panel::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -150px;
            left: -150px;
        }
        
        .image-panel::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            bottom: -100px;
            right: -100px;
        }
        
        .logo-container {
            text-align: center;
            margin-bottom: 40px;
            z-index: 1;
        }
        
        .logo {
            width: 120px;
            height: 120px;
            background: var(--color-white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .logo i {
            font-size: 3.5rem;
            color: var(--color-secondary);
        }
        
        .image-panel h1 {
            color: var(--color-white);
            font-size: 2.2rem;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .image-panel p {
            color: rgba(255, 255, 255, 0.9);
            text-align: center;
            max-width: 400px;
            line-height: 1.6;
            font-size: 1.1rem;
        }
        
        /* Panel derecho - Formulario */
        .form-panel {
            flex: 1.5;
            padding: 50px 40px;
            overflow-y: auto;
            max-height: 700px;
        }
        
        .form-panel::-webkit-scrollbar {
            width: 6px;
        }
        
        .form-panel::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .form-panel::-webkit-scrollbar-thumb {
            background: var(--color-primary);
            border-radius: 10px;
        }
        
        .form-header {
            margin-bottom: 30px;
            text-align: center;
        }
        
        .form-header h2 {
            color: var(--color-dark);
            font-size: 2.2rem;
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }
        
        .form-header h2::after {
            content: '';
            position: absolute;
            width: 60px;
            height: 4px;
            background: var(--color-primary);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }
        
        .form-header p {
            color: var(--color-secondary);
            font-size: 1rem;
            margin-top: 20px;
        }
        
        /* Mensajes */
        .message {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            animation: slideDown 0.5s ease-out;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        
        .error {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid #c62828;
        }
        
        /* Grid del formulario */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }
        
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .input-group {
            margin-bottom: 0;
        }
        
        .full-width {
            grid-column: span 2;
        }
        
        @media (max-width: 768px) {
            .full-width {
                grid-column: span 1;
            }
        }
        
        label {
            display: block;
            margin-bottom: 10px;
            color: var(--color-dark);
            font-weight: 600;
            font-size: 0.95rem;
            transition: var(--transition);
        }
        
        .input-container {
            position: relative;
        }
        
        input, select {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            font-size: 1rem;
            background: var(--color-white);
            transition: var(--transition);
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(243, 208, 197, 0.2);
        }
        
        .input-container i {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-secondary);
            font-size: 1rem;
        }
        
        /* Preview de foto */
        .photo-upload {
            border: 2px dashed var(--color-primary);
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            transition: var(--transition);
            cursor: pointer;
        }
        
        .photo-upload:hover {
            background: rgba(243, 208, 197, 0.1);
            border-color: var(--color-secondary);
        }
        
        .photo-upload label {
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            color: var(--color-dark);
        }
        
        .photo-upload i {
            font-size: 2.5rem;
            color: var(--color-secondary);
        }
        
        .preview-foto {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--color-primary);
            margin: 0 auto 15px;
            display: none;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        /* Botón */
        .btn-submit {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            color: var(--color-white);
            border: none;
            padding: 18px;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(153, 125, 135, 0.3);
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(153, 125, 135, 0.4);
        }
        
        .btn-submit:active {
            transform: translateY(0);
        }
        
        /* Enlace de login */
        .login-link {
            text-align: center;
            margin-top: 25px;
            color: var(--color-secondary);
            font-size: 0.95rem;
        }
        
        .login-link a {
            color: var(--color-dark);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            border-bottom: 2px solid transparent;
            padding-bottom: 2px;
        }
        
        .login-link a:hover {
            color: var(--color-secondary);
            border-bottom-color: var(--color-primary);
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .container {
                flex-direction: column;
                max-width: 600px;
            }
            
            .image-panel {
                padding: 30px;
            }
            
            .form-panel {
                padding: 40px 30px;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .image-panel, .form-panel {
                padding: 25px 20px;
            }
            
            .form-header h2 {
                font-size: 1.8rem;
            }
            
            input, select {
                padding: 14px 16px;
            }
        }
        
        /* Efectos de validación */
        .valid {
            border-color: #10B981 !important;
        }
        
        .invalid {
            border-color: #EF4444 !important;
        }
        
        .password-strength {
            height: 4px;
            background: #E5E7EB;
            border-radius: 2px;
            margin-top: 5px;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
            border-radius: 2px;
        }
        
        .strength-weak { background: #EF4444; }
        .strength-fair { background: #F59E0B; }
        .strength-good { background: #10B981; }
        .strength-strong { background: #059669; }
        .field-feedback { margin-top:8px; font-size:0.9rem; color:#c62828; }
        .field-feedback.valid { color: #059669; }
    </style>
</head>
<body>
    <?php // Incluir loader reutilizable (overlay) ?>
    <?php include __DIR__ . '/../src/includes/loader.php'; ?>
    <!-- Iconos decorativos de mascotas -->
    <div class="animal-icons">
        <div class="animal-icon" style="top: 10%; left: 5%;"><i class="fas fa-paw"></i></div>
        <div class="animal-icon" style="top: 20%; right: 8%;"><i class="fas fa-dog"></i></div>
        <div class="animal-icon" style="bottom: 15%; left: 10%;"><i class="fas fa-cat"></i></div>
        <div class="animal-icon" style="bottom: 25%; right: 5%;"><i class="fas fa-heart"></i></div>
        <div class="animal-icon" style="top: 50%; left: 3%;"><i class="fas fa-bone"></i></div>
        <div class="animal-icon" style="top: 40%; right: 3%;"><i class="fas fa-home"></i></div>
    </div>
  
    <div class="container">
        <!-- Panel izquierdo - Imagen e información -->
        <div class="image-panel">
            <div class="logo-container">
                <div class="logo">
                    <img src="../public/images/logo.png" alt="Mi Refugio Canino" style="width: 200px; height: 200px;">
                </div>
                <h1>Snow Soldier</h1>
                <p>Protectora de Animales</p>
            </div>
            
            <div style="z-index: 1; max-width: 400px;">
                <h2 style="color: white; font-size: 1.6rem; margin-bottom: 20px;">Únete a nuestra misión</h2>
                <p style="color: rgba(255, 255, 255, 0.9); line-height: 1.7; margin-bottom: 25px;">
                    Regístrate para ser parte de nuestra comunidad dedicada al cuidado y protección de animales necesitados.
                </p>
                
                <div style="background: rgba(255, 255, 255, 0.1); padding: 20px; border-radius: 10px; margin-top: 30px;">
                    <div style="display: flex; align-items: center; margin-bottom: 15px;">
                        <i class="fas fa-check-circle" style="color: #4ade80; font-size: 1.2rem; margin-right: 10px;"></i>
                        <span style="color: white;">Adopción responsable</span>
                    </div>
                    <div style="display: flex; align-items: center; margin-bottom: 15px;">
                        <i class="fas fa-check-circle" style="color: #4ade80; font-size: 1.2rem; margin-right: 10px;"></i>
                        <span style="color: white;">Seguimiento veterinario</span>
                    </div>
                    <div style="display: flex; align-items: center;">
                        <i class="fas fa-check-circle" style="color: #4ade80; font-size: 1.2rem; margin-right: 10px;"></i>
                        <span style="color: white;">Comunidad activa</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Panel derecho - Formulario -->
        <div class="form-panel">
            <div class="form-header">
                <h2>Crea tu cuenta</h2>
                <p>Completa el formulario para registrarte en nuestra plataforma</p>
            </div>
            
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
            
            <form method="POST" action="" enctype="multipart/form-data" id="registroForm">
                <div class="form-grid">
                    <!-- Nuevo campo: Tipo de Documento -->
                    <div class="input-group">
                        <label for="tipo_documento"><i class="fas fa-id-card"></i> Tipo de Documento *</label>
                        <div class="input-container">
                            <select id="tipo_documento" name="tipo_documento" required>
                                <option value="">Selecciona tipo</option>
                                <option value="CC" <?php echo ($_POST['tipo_documento'] ?? '') == 'CC' ? 'selected' : ''; ?>>venezolano</option>
                                
                                <option value="CE" <?php echo ($_POST['tipo_documento'] ?? '') == 'CE' ? 'selected' : ''; ?>>Cédula de Extranjería</option>
                                <option value="Pasaporte" <?php echo ($_POST['tipo_documento'] ?? '') == 'Pasaporte' ? 'selected' : ''; ?>>Pasaporte</option>
                                <option value="NIT" <?php echo ($_POST['tipo_documento'] ?? '') == 'NIT' ? 'selected' : ''; ?>>NIT</option>
                            </select>
                            <i class="fas fa-address-card"></i>
                        </div>
                    </div>
                    
                    <!-- Cambiado: cedula -> id_usuario -->
                    <div class="input-group">
                        <label for="id_usuario"><i class="fas fa-id-card"></i> Número de Documento *</label>
                        <div class="input-container">
                            <input type="text" id="id_usuario" name="id_usuario" required 
                                   placeholder="Ej: 123456789"
                                   value="<?php echo htmlspecialchars($_POST['id_usuario'] ?? $_POST['cedula'] ?? ''); ?>">
                            <i class="fas fa-user"></i>
                            <div id="idFeedback" class="field-feedback"></div>
                        </div>
                    </div>
                    
                    <!-- Los demás campos se mantienen igual -->
                    <div class="input-group">
                        <label for="email"><i class="fas fa-envelope"></i> Correo electrónico *</label>
                        <div class="input-container">
                            <input type="email" id="email" name="email" required 
                                   placeholder="ejemplo@correo.com"
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            <i class="fas fa-at"></i>
                            <div id="emailFeedback" class="field-feedback"></div>
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label for="nombre"><i class="fas fa-user"></i> Nombre *</label>
                        <div class="input-container">
                            <input type="text" id="nombre" name="nombre" required maxlength="20"
                                placeholder="Tu nombre"
                                value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>">
                            <i class="fas fa-signature"></i>
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label for="apellido"><i class="fas fa-user"></i> Apellido *</label>
                        <div class="input-container">
                            <input type="text" id="apellido" name="apellido" required maxlength="20"
                                placeholder="Tu apellido"
                                value="<?php echo htmlspecialchars($_POST['apellido'] ?? ''); ?>">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    
                    <!-- Columna 2 -->
                    <div class="input-group">
                        <label for="telefono"><i class="fas fa-phone"></i> Teléfono</label>
                        <div class="input-container">
                            <input type="tel" id="telefono" name="telefono" 
                                   placeholder="300 123 4567"
                                   value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                    </div>
                    
                    <div class="input-group full-width">
                        <div class="photo-upload">
                            <input type="file" id="foto_perfil" name="foto_perfil" 
                                   accept="image/*" onchange="previewImage(this)" hidden>
                            <label for="foto_perfil">
                                <i class="fas fa-camera"></i>
                                <span>Haz clic para subir tu foto de perfil (opcional)</span>
                                <span style="font-size: 0.85rem; color: var(--color-secondary);">JPG, PNG o GIF - Máx. 5MB</span>
                            </label>
                            <img id="fotoPreview" class="preview-foto" src="#" alt="Vista previa">
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label for="password"><i class="fas fa-lock"></i> Contraseña *</label>
                        <div class="input-container">
                            <input type="password" id="password" name="password" required 
                                   placeholder="Mínimo 6 caracteres" minlength="6">
                            <i class="fas fa-key"></i>
                        </div>
                        <div class="password-strength">
                            <div class="strength-bar" id="passwordStrength"></div>
                        </div>
                    </div>
                    
                    <div class="input-group">
                        <label for="confirm_password"><i class="fas fa-lock"></i> Confirmar Contraseña *</label>
                        <div class="input-container">
                            <input type="password" id="confirm_password" name="confirm_password" required 
                                   placeholder="Repite tu contraseña" minlength="6">
                            <i class="fas fa-lock"></i>
                        </div>
                    </div>
                    
                    <div class="input-group full-width">
                        <label><i class="fas fa-shield-alt"></i> Preguntas de seguridad (elige y responde hasta 3)</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                            <div>
                                <label for="pregunta_seguridad_1">Pregunta 1 *</label>
                                <select id="pregunta_seguridad_1" name="pregunta_seguridad_1" required>
                                    <option value="">Selecciona una pregunta</option>
                                    <option value="¿Cuál es el nombre de tu madre?" <?php echo ($_POST['pregunta_seguridad_1'] ?? '') == '¿Cuál es el nombre de tu madre?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre?</option>
                                    <option value="¿Cuál es el nombre de tu primera mascota?" <?php echo ($_POST['pregunta_seguridad_1'] ?? '') == '¿Cuál es el nombre de tu primera mascota?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera mascota?</option>
                                    <option value="¿En qué ciudad naciste?" <?php echo ($_POST['pregunta_seguridad_1'] ?? '') == '¿En qué ciudad naciste?' ? 'selected' : ''; ?>>¿En qué ciudad naciste?</option>
                                    <option value="¿Cuál es el nombre de tu escuela primaria?" <?php echo ($_POST['pregunta_seguridad_1'] ?? '') == '¿Cuál es el nombre de tu escuela primaria?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu escuela primaria?</option>
                                    <option value="¿Cuál es tu comida favorita?" <?php echo ($_POST['pregunta_seguridad_1'] ?? '') == '¿Cuál es tu comida favorita?' ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                    <option value="¿Cuál fue tu primer trabajo?" <?php echo ($_POST['pregunta_seguridad_1'] ?? '') == '¿Cuál fue tu primer trabajo?' ? 'selected' : ''; ?>>¿Cuál fue tu primer trabajo?</option>
                                    <option value="¿Cuál es el nombre de tu abuela?" <?php echo ($_POST['pregunta_seguridad_1'] ?? '') == '¿Cuál es el nombre de tu abuela?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu abuela?</option>
                                </select>
                                <input type="text" id="respuesta_seguridad_1" name="respuesta_seguridad_1" required placeholder="Respuesta" value="<?php echo htmlspecialchars($_POST['respuesta_seguridad_1'] ?? ''); ?>">
                            </div>

                            <div>
                                <label for="pregunta_seguridad_2">Pregunta 2 (opcional)</label>
                                <select id="pregunta_seguridad_2" name="pregunta_seguridad_2">
                                    <option value="">(ninguna)</option>
                                    <option value="¿Cuál es el nombre de tu madre?" <?php echo ($_POST['pregunta_seguridad_2'] ?? '') == '¿Cuál es el nombre de tu madre?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre?</option>
                                    <option value="¿Cuál es el nombre de tu primera mascota?" <?php echo ($_POST['pregunta_seguridad_2'] ?? '') == '¿Cuál es el nombre de tu primera mascota?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera mascota?</option>
                                    <option value="¿En qué ciudad naciste?" <?php echo ($_POST['pregunta_seguridad_2'] ?? '') == '¿En qué ciudad naciste?' ? 'selected' : ''; ?>>¿En qué ciudad naciste?</option>
                                    <option value="¿Cuál es el nombre de tu escuela primaria?" <?php echo ($_POST['pregunta_seguridad_2'] ?? '') == '¿Cuál es el nombre de tu escuela primaria?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu escuela primaria?</option>
                                    <option value="¿Cuál es tu comida favorita?" <?php echo ($_POST['pregunta_seguridad_2'] ?? '') == '¿Cuál es tu comida favorita?' ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                    <option value="¿Cuál fue tu primer trabajo?" <?php echo ($_POST['pregunta_seguridad_2'] ?? '') == '¿Cuál fue tu primer trabajo?' ? 'selected' : ''; ?>>¿Cuál fue tu primer trabajo?</option>
                                    <option value="¿Cuál es el nombre de tu abuela?" <?php echo ($_POST['pregunta_seguridad_2'] ?? '') == '¿Cuál es el nombre de tu abuela?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu abuela?</option>
                                </select>
                                <input type="text" id="respuesta_seguridad_2" name="respuesta_seguridad_2" placeholder="Respuesta (opcional)" value="<?php echo htmlspecialchars($_POST['respuesta_seguridad_2'] ?? ''); ?>">
                            </div>
                        </div>

                        <div style="margin-top:10px;display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                            <div>
                                <label for="pregunta_seguridad_3">Pregunta 3 (opcional)</label>
                                <select id="pregunta_seguridad_3" name="pregunta_seguridad_3">
                                    <option value="">(ninguna)</option>
                                    <option value="¿Cuál es el nombre de tu madre?" <?php echo ($_POST['pregunta_seguridad_3'] ?? '') == '¿Cuál es el nombre de tu madre?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu madre?</option>
                                    <option value="¿Cuál es el nombre de tu primera mascota?" <?php echo ($_POST['pregunta_seguridad_3'] ?? '') == '¿Cuál es el nombre de tu primera mascota?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu primera mascota?</option>
                                    <option value="¿En qué ciudad naciste?" <?php echo ($_POST['pregunta_seguridad_3'] ?? '') == '¿En qué ciudad naciste?' ? 'selected' : ''; ?>>¿En qué ciudad naciste?</option>
                                    <option value="¿Cuál es el nombre de tu escuela primaria?" <?php echo ($_POST['pregunta_seguridad_3'] ?? '') == '¿Cuál es el nombre de tu escuela primaria?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu escuela primaria?</option>
                                    <option value="¿Cuál es tu comida favorita?" <?php echo ($_POST['pregunta_seguridad_3'] ?? '') == '¿Cuál es tu comida favorita?' ? 'selected' : ''; ?>>¿Cuál es tu comida favorita?</option>
                                    <option value="¿Cuál fue tu primer trabajo?" <?php echo ($_POST['pregunta_seguridad_3'] ?? '') == '¿Cuál fue tu primer trabajo?' ? 'selected' : ''; ?>>¿Cuál fue tu primer trabajo?</option>
                                    <option value="¿Cuál es el nombre de tu abuela?" <?php echo ($_POST['pregunta_seguridad_3'] ?? '') == '¿Cuál es el nombre de tu abuela?' ? 'selected' : ''; ?>>¿Cuál es el nombre de tu abuela?</option>
                                </select>
                                <input type="text" id="respuesta_seguridad_3" name="respuesta_seguridad_3" placeholder="Respuesta (opcional)" value="<?php echo htmlspecialchars($_POST['respuesta_seguridad_3'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="fas fa-user-plus"></i> Crear cuenta
                </button>
                
                <div class="login-link">
                    ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Previsualización de imagen
        function previewImage(input) {
            const preview = document.getElementById('fotoPreview');
            const label = input.closest('.photo-upload').querySelector('label span');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    label.textContent = 'Imagen seleccionada';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Validación de contraseña en tiempo real
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('passwordStrength');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Validar fortaleza
            if (password.length >= 6) strength += 25;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength += 25;
            if (password.match(/\d/)) strength += 25;
            if (password.match(/[^a-zA-Z\d]/)) strength += 25;
            
            // Actualizar barra
            strengthBar.style.width = strength + '%';
            
            // Cambiar color
            if (strength < 50) {
                strengthBar.className = 'strength-bar strength-weak';
            } else if (strength < 75) {
                strengthBar.className = 'strength-bar strength-fair';
            } else if (strength < 100) {
                strengthBar.className = 'strength-bar strength-good';
            } else {
                strengthBar.className = 'strength-bar strength-strong';
            }
        });
        
        // Validación de formulario
        document.getElementById('registroForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const email = document.getElementById('email').value.trim();
            const nombre = document.getElementById('nombre').value.trim();
            const apellido = document.getElementById('apellido').value.trim();
            const pregunta1 = document.getElementById('pregunta_seguridad_1').value;
            const pregunta2 = document.getElementById('pregunta_seguridad_2').value;
            const pregunta3 = document.getElementById('pregunta_seguridad_3').value;
            let errors = [];

            // Validar cédula (id_usuario) localmente: sólo números y longitud 7-9
            const idVal = document.getElementById('id_usuario').value.trim();
            if (!/^\d{7,9}$/.test(idVal)) {
                errors.push('La cédula debe contener sólo números y tener entre 7 y 9 dígitos');
                document.getElementById('id_usuario').classList.add('invalid');
            } else {
                document.getElementById('id_usuario').classList.remove('invalid');
            }

            // Validar contraseñas
            if (password !== confirmPassword) {
                errors.push('Las contraseñas no coinciden');
                document.getElementById('confirm_password').classList.add('invalid');
            } else {
                document.getElementById('confirm_password').classList.remove('invalid');
            }

            if (password.length < 6) {
                errors.push('La contraseña debe tener al menos 6 caracteres');
                document.getElementById('password').classList.add('invalid');
            } else {
                document.getElementById('password').classList.remove('invalid');
            }

            // Email: la parte local (antes de @) debe ser alfanumérica y tener entre 6 y 10 caracteres
            const atIndex = email.indexOf('@');
            const localPart = atIndex === -1 ? '' : email.substring(0, atIndex);
            const localRegex = /^[\p{L}\d]{6,17}$/u;
            if (atIndex === -1 || !localRegex.test(localPart)) {
                errors.push('La parte antes de @ debe contener sólo letras y/o números y tener entre 6 y 17 caracteres');
                document.getElementById('email').classList.add('invalid');
            } else {
                document.getElementById('email').classList.remove('invalid');
            }

            // Nombre y apellido solo letras y espacios, máximo 20 caracteres (cliente)
            const namePattern = /^[\p{L} ]{1,20}$/u;
            if (!namePattern.test(nombre)) {
                errors.push('El nombre sólo debe contener letras y espacios, máximo 20 caracteres');
                document.getElementById('nombre').classList.add('invalid');
            } else {
                document.getElementById('nombre').classList.remove('invalid');
            }
            if (!namePattern.test(apellido)) {
                errors.push('El apellido sólo debe contener letras y espacios, máximo 20 caracteres');
                document.getElementById('apellido').classList.add('invalid');
            } else {
                document.getElementById('apellido').classList.remove('invalid');
            }

            // Preguntas de seguridad no repetidas (cliente)
            const selected = [pregunta1, pregunta2, pregunta3].filter(Boolean);
            const unique = Array.from(new Set(selected));
            if (selected.length !== unique.length) {
                errors.push('No puede repetir la misma pregunta de seguridad');
            }

            // Si hay errores, mostrar alerta y prevenir envío
            if (errors.length > 0) {
                e.preventDefault();
                alert('Por favor corrige los siguientes errores:\n\n' + errors.join('\n'));
                return false;
            }

            return true;
        });

        // Sincronizar opciones de preguntas para que no se puedan seleccionar duplicadas
        function syncSecurityQuestions() {
            const selects = [
                document.getElementById('pregunta_seguridad_1'),
                document.getElementById('pregunta_seguridad_2'),
                document.getElementById('pregunta_seguridad_3')
            ];

            // Resetear disabled
            selects.forEach(s => {
                Array.from(s.options).forEach(opt => opt.disabled = false);
            });

            // Deshabilitar en otros selects las opciones ya elegidas (excepto el valor "")
            const values = selects.map(s => s.value).filter(v => v);
            selects.forEach(s => {
                Array.from(s.options).forEach(opt => {
                    if (opt.value && values.includes(opt.value) && opt.value !== s.value) {
                        opt.disabled = true;
                    }
                });
            });
        }

        ['pregunta_seguridad_1','pregunta_seguridad_2','pregunta_seguridad_3'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.addEventListener('change', syncSecurityQuestions);
        });

        // Ejecutar al cargar para aplicar estado inicial
        window.addEventListener('load', syncSecurityQuestions);
        
        // Efecto de foco en inputs
        const inputs = document.querySelectorAll('input, select');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
        
        // Validación en tiempo real de número de documento (solo números)
        const idUsuarioInput = document.getElementById('id_usuario');
        if (idUsuarioInput) {
            idUsuarioInput.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '');
            });
        }

        // Validación en tiempo real de teléfono
        const telefonoInput = document.getElementById('telefono');
        if (telefonoInput) {
            telefonoInput.addEventListener('input', function() {
                this.value = this.value.replace(/\D/g, '');
            });
        }

        // --- Validaciones en tiempo real (AJAX) para email y cédula ---
        function debounce(fn, wait) {
            let t;
            return function(...args) {
                clearTimeout(t);
                t = setTimeout(() => fn.apply(this, args), wait);
            }
        }

        async function checkUnique(type, value) {
            if (!value) return { ok: false, error: 'vacío' };
            try {
                const res = await fetch('check_unique.php?type=' + encodeURIComponent(type) + '&value=' + encodeURIComponent(value), {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' }
                });
                return await res.json();
            } catch (e) {
                return { ok: false, error: 'Error de red' };
            }
        }

        const emailEl = document.getElementById('email');
        const emailFb = document.getElementById('emailFeedback');
        if (emailEl) {
            const doCheckEmail = debounce(async function() {
                const v = emailEl.value.trim();
                const at = v.indexOf('@');
                // Si aún no escribió @, no mostrar el mensaje de 6 dígitos
                if (at === -1) {
                    emailFb.textContent = '';
                    emailFb.classList.remove('valid');
                    emailEl.classList.remove('invalid');
                    return;
                }

                const local = v.substring(0, at);
                // La parte local debe tener entre 6 y 10 caracteres y ser alfanumérica
                if (local.length < 6 || local.length > 17) {
                    emailFb.textContent = 'La parte antes de @ debe tener entre 6 y 17 caracteres';
                    emailFb.classList.remove('valid');
                    emailEl.classList.add('invalid');
                    return;
                }

                // Verificar que toda la parte local sean letras o números
                if (!/^([\p{L}\d]{6,17})$/u.test(local)) {
                    emailFb.textContent = 'Los caracteres antes de @ deben ser sólo letras y/o números';
                    emailFb.classList.remove('valid');
                    emailEl.classList.add('invalid');
                    return;
                }

                emailFb.textContent = 'Comprobando...';
                const r = await checkUnique('email', v);
                if (r.ok && r.exists) {
                    emailFb.textContent = 'El correo ya está registrado';
                    emailFb.classList.remove('valid');
                    emailEl.classList.add('invalid');
                } else if (r.ok && !r.exists) {
                    emailFb.textContent = 'Correo disponible';
                    emailFb.classList.add('valid');
                    emailEl.classList.remove('invalid');
                } else {
                    emailFb.textContent = r.error || 'No se pudo verificar';
                    emailFb.classList.remove('valid');
                    emailEl.classList.add('invalid');
                }
            }, 600);

            emailEl.addEventListener('input', doCheckEmail);
            window.addEventListener('load', doCheckEmail);
        }

        const idEl = document.getElementById('id_usuario');
        const idFb = document.getElementById('idFeedback');
        if (idEl) {
            const doCheckId = debounce(async function() {
                const v = idEl.value.trim();
                if (!v) {
                    idFb.textContent = '';
                    idFb.classList.remove('valid');
                    idEl.classList.remove('invalid');
                    return;
                }

                // validar longitud antes de llamar al endpoint
                const onlyDigits = v.replace(/\D/g, '');
                if (onlyDigits.length < 7 || onlyDigits.length > 9) {
                    idFb.textContent = 'La cédula debe tener entre 7 y 9 números';
                    idFb.classList.remove('valid');
                    idEl.classList.add('invalid');
                    return;
                }

                idFb.textContent = 'Comprobando...';
                const r = await checkUnique('id', onlyDigits);
                if (r.ok && r.exists) {
                    idFb.textContent = 'El número de documento ya está registrado';
                    idFb.classList.remove('valid');
                    idEl.classList.add('invalid');
                } else if (r.ok && !r.exists) {
                    idFb.textContent = 'Documento disponible';
                    idFb.classList.add('valid');
                    idEl.classList.remove('invalid');
                } else {
                    idFb.textContent = r.error || 'No se pudo verificar';
                    idFb.classList.remove('valid');
                    idEl.classList.add('invalid');
                }
            }, 500);

            idEl.addEventListener('input', doCheckId);
            window.addEventListener('load', doCheckId);
        }
    </script>
</body>
</html>