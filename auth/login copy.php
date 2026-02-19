<?php
// login.php
session_start();
require_once '../config/config.php';
$error = '';

// Verificar si ya está logueado
if (isset($_SESSION['usuario_id'])) {
    $rol = $_SESSION['usuario_rol'] ?? 'publico';
    
    if ($rol === 'admin') {
        header('Location: /proyecto-refugio/src/admin/index.php');
    } else {
        header('Location: /proyecto-refugio/src/user/index.php');
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/funciones.php';
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $resultado = iniciarSesion($email, $password, $mysqli);
    
    if ($resultado['success']) {
        // Guardar datos en sesión
        $_SESSION['usuario_id'] = $resultado['usuario']['id_usuario'];
        $_SESSION['usuario_email'] = $resultado['usuario']['email'];
        $_SESSION['usuario_nombre'] = $resultado['usuario']['nombre'];
        $_SESSION['usuario_rol'] = $resultado['usuario']['rol'];
        
        // Redireccionar según rol (SOLO admin o publico)
        if ($resultado['usuario']['rol'] === 'admin') {
            header('Location: ../src/admin/index.php');
        } else {
            // publico o cualquier otro caso (aunque solo debería ser 'publico')
            header('Location: /proyecto-refugio/src/user/index.php');
        }
        exit();
    } else {
        $error = $resultado['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - MISION</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Estilos específicos para login */
        body {
            background-color: #F8F2F0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        
        .login-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            width: 90%;
            max-width: 400px;
            padding: 40px;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo-img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #F3D0C5;
        }
        
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .input-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            color: #4C4444;
            font-weight: 600;
        }
        
        input {
            width: 100%;
            padding: 10px;
            border: 1px solid #B6A1A7;
            border-radius: 4px;
            font-size: 16px;
        }
        
        .btn-login {
            background-color: #F3D0C5;
            color: #4C4444;
            border: none;
            padding: 12px;
            border-radius: 4px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: background 0.3s;
        }
        
        .btn-login:hover {
            background-color: #e8c2b5;
        }

        .btn-secondary {
            background: transparent;
            border: 2px solid #F3D0C5;
            color: #4C4444;
            padding: 10px 14px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            display: inline-block;
            text-decoration: none;
            margin-top: 10px;
        }

        .btn-secondary:hover {
            background: #F8F2F0;
        }
        
        .links {
            text-align: center;
            margin-top: 20px;
        }
        
        .links a {
            color: #997D87;
            text-decoration: none;
            display: block;
            margin: 5px 0;
        }
        
        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php // Incluir welcome overlay (solo en login) ?>
    <?php include __DIR__ . '/../src/includes/welcome_loader.php'; ?>
    <div class="login-container">
        <div class="logo">
             <img src="../public/images/logo.png" alt="Mi Refugio Canino" style="width: 80px; height: 80px;">
            <h2>MISIÓN</h2>
            <p>Protectora de Animales</p>
        </div>
        
        <?php if ($error): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="input-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" required 
                       placeholder="ejemplo@correo.com">
            </div>
            
            <div class="input-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required 
                       placeholder="••••••••">
            </div>
            
            <button type="submit" class="btn-login">Iniciar Sesión</button>
        </form>
        
        <div class="links">
            <a href="register.php">¿No tienes cuenta? Regístrate</a>
            <a href="recuperar-password.php">¿Olvidaste tu contraseña?</a>
            <a href="../index.html" class="btn-secondary" role="button">Ir al inicio</a>
        </div>
    </div>
</body>
</html>