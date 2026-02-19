 
<?php
// recuperar-password.php
require_once '../config/config.php';

// Asegurar que la sesión esté iniciada (se usa para recovery_id)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$paso = 1;
$mensaje = '';
$error = '';
$pregunta = '';
$id_usuario = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'includes/funciones.php';
    
    if (isset($_POST['email'])) {
        // Paso 1: Solicitar email
        $email = trim($_POST['email']);
        $resultado = recuperarContraseña($email, $mysqli);
        
        if ($resultado['success']) {
            $pregunta = $resultado['pregunta'];
            $id_usuario = $resultado['id_usuario'];
            $_SESSION['recovery_id'] = $id_usuario;
            // Guardar índice de la pregunta elegida
            $_SESSION['recovery_question_index'] = $resultado['index'] ?? 1;
            $paso = 2;
        } else {
            $error = $resultado['error'];
        }
    } 
    elseif (isset($_POST['respuesta']) && isset($_SESSION['recovery_id'])) {
        // Paso 2: Verificar respuesta
        $respuesta = trim($_POST['respuesta']);
        $id_usuario = $_SESSION['recovery_id'];
        
        $index = $_SESSION['recovery_question_index'] ?? 1;
        if (verificarRespuesta($id_usuario, $respuesta, $index, $mysqli)) {
            $paso = 3;
        } else {
            $error = 'Respuesta incorrecta';
            $paso = 2;
            // Recuperar pregunta nuevamente
            $sql = "SELECT pregunta_seguridad, pregunta_seguridad_2, pregunta_seguridad_3 FROM usuarios WHERE id_usuario = ?";
            $stmt = $mysqli->prepare($sql);
            $stmt->bind_param("s", $id_usuario);
            $stmt->execute();
            $res = $stmt->get_result();
            $row = $res->fetch_assoc();
            $p1 = $row['pregunta_seguridad'] ?? null;
            $p2 = $row['pregunta_seguridad_2'] ?? null;
            $p3 = $row['pregunta_seguridad_3'] ?? null;
            $questions = [];
            if ($p1) $questions[1] = $p1;
            if ($p2) $questions[2] = $p2;
            if ($p3) $questions[3] = $p3;
            $index = $_SESSION['recovery_question_index'] ?? 1;
            $pregunta = $questions[$index] ?? ($p1 ?? '');
            $stmt->close();
        }
    }
    elseif (isset($_POST['nueva_password']) && isset($_SESSION['recovery_id'])) {
        // Paso 3: Cambiar contraseña
        $nueva_password = $_POST['nueva_password'];
        $confirm_password = $_POST['confirm_password'];
        $id_usuario = $_SESSION['recovery_id'];
        
        if ($nueva_password !== $confirm_password) {
            $error = 'Las contraseñas no coinciden';
            $paso = 3;
        } elseif (strlen($nueva_password) < 6) {
            $error = 'La contraseña debe tener al menos 6 caracteres';
            $paso = 3;
        } else {
            if (actualizarPassword($id_usuario, $nueva_password, $mysqli)) {
                $mensaje = '¡Contraseña actualizada exitosamente!';
                unset($_SESSION['recovery_id']);
                
                // Redireccionar después de 3 segundos
                header("refresh:3;url=login.php");
            } else {
                $error = 'Error al actualizar la contraseña';
                $paso = 3;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - MISION</title>
    <style>
        body {
            background-color: #F8F2F0;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .recovery-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            width: 90%;
            max-width: 500px;
            padding: 40px;
        }
        
        h2 {
            color: #4C4444;
            text-align: center;
            margin-bottom: 30px;
        }
        
        .step-indicator {
            text-align: center;
            color: #997D87;
            margin-bottom: 20px;
            font-weight: 500;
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
        
        .security-question {
            background-color: #F5E8E5;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
            color: #4C4444;
        }
        
        .btn {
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
        
        .btn:hover {
            background-color: #e8c2b5;
        }
        
        .message {
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .success {
            background-color: #e8f5e9;
            color: #2e7d32;
        }
        
        .error {
            background-color: #ffebee;
            color: #c62828;
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color: #997D87;
            text-decoration: none;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="recovery-container">
        <h2>Recuperar Contraseña</h2>
        
        <?php if ($mensaje): ?>
        <div class="message success"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if ($paso == 1): ?>
        <div class="step-indicator">Paso 1 de 3: Ingresa tu correo</div>
        <form method="POST" action="">
            <div class="input-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" required 
                       placeholder="ejemplo@correo.com">
            </div>
            <button type="submit" class="btn">Siguiente</button>
        </form>
        
        <?php elseif ($paso == 2): ?>
        <div class="step-indicator">Paso 2 de 3: Pregunta de seguridad</div>
        <div class="security-question">
            <strong>Pregunta:</strong> <?php echo htmlspecialchars($pregunta); ?>
        </div>
        <form method="POST" action="">
            <div class="input-group">
                <label for="respuesta">Respuesta</label>
                <input type="text" id="respuesta" name="respuesta" required 
                       placeholder="Tu respuesta">
            </div>
            <button type="submit" class="btn">Verificar</button>
        </form>
        
        <?php elseif ($paso == 3): ?>
        <div class="step-indicator">Paso 3 de 3: Nueva contraseña</div>
        <form method="POST" action="" id="passwordForm">
            <div class="input-group">
                <label for="nueva_password">Nueva contraseña</label>
                <input type="password" id="nueva_password" name="nueva_password" required 
                       placeholder="Mínimo 6 caracteres" minlength="6">
            </div>
            <div class="input-group">
                <label for="confirm_password">Confirmar contraseña</label>
                <input type="password" id="confirm_password" name="confirm_password" required 
                       placeholder="Repite tu contraseña" minlength="6">
            </div>
            <button type="submit" class="btn">Cambiar Contraseña</button>
        </form>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="login.php">← Volver al inicio de sesión</a>
        </div>
    </div>

    <script>
        // Validación de contraseñas en paso 3
        document.getElementById('passwordForm')?.addEventListener('submit', function(e) {
            const password = document.getElementById('nueva_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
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
            
            return true;
        });
    </script>
</body>
</html>