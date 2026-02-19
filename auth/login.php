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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Estilos específicos para login */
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
            max-width: 850px;
            display: flex;
            min-height: 500px;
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
        
        /* Panel izquierdo - Logo e información */
        .info-panel {
            flex: 1;
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px 30px;
            position: relative;
            overflow: hidden;
        }
        
        .info-panel::before {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            top: -100px;
            left: -100px;
        }
        
        .info-panel::after {
            content: '';
            position: absolute;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            bottom: -75px;
            right: -75px;
        }
        
        .logo-container {
            text-align: center;
            margin-bottom: 40px;
            z-index: 1;
        }
        
        .logo-wrapper {
            width: 120px;
            height: 120px;
            background: var(--color-white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 3px solid var(--color-white);
        }
        
        .logo-img {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .info-panel h1 {
            color: var(--color-white);
            font-size: 2rem;
            margin-bottom: 8px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }
        
        .info-panel p {
            color: rgba(255, 255, 255, 0.95);
            text-align: center;
            max-width: 300px;
            line-height: 1.5;
            font-size: 1rem;
            font-weight: 500;
        }
        
        .info-content {
            z-index: 1;
            max-width: 300px;
            text-align: center;
        }
        
        .info-content h2 {
            color: var(--color-white);
            font-size: 1.4rem;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .info-content p {
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.6;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        
        .benefits {
            background: rgba(255, 255, 255, 0.1);
            padding: 18px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .benefit-item {
            display: flex;
            align-items: center;
            margin-bottom: 12px;
            color: white;
            font-size: 0.9rem;
        }
        
        .benefit-item:last-child {
            margin-bottom: 0;
        }
        
        .benefit-item i {
            color: #4ade80;
            font-size: 1.1rem;
            margin-right: 10px;
            min-width: 20px;
        }
        
        /* Panel derecho - Formulario de login */
        .form-panel {
            flex: 1;
            padding: 40px 35px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .form-header {
            margin-bottom: 25px;
            text-align: center;
        }
        
        .form-header h2 {
            color: var(--color-dark);
            font-size: 1.8rem;
            margin-bottom: 8px;
            position: relative;
            display: inline-block;
        }
        
        .form-header h2::after {
            content: '';
            position: absolute;
            width: 50px;
            height: 4px;
            background: var(--color-primary);
            bottom: -8px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 2px;
        }
        
        .form-header p {
            color: var(--color-secondary);
            font-size: 0.95rem;
            margin-top: 15px;
        }
        
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 14px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
            border-left: 4px solid #c62828;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            animation: slideDown 0.5s ease-out;
            font-size: 0.9rem;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .input-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: var(--color-dark);
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .input-container {
            position: relative;
        }
        
        input {
            width: 100%;
            padding: 14px 16px 14px 45px;
            border: 2px solid #E5E7EB;
            border-radius: 10px;
            font-size: 0.98rem;
            background: var(--color-white);
            transition: var(--transition);
            color: var(--color-dark);
        }
        
        input:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(243, 208, 197, 0.2);
        }
        
        input::placeholder {
            color: #999;
        }
        
        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-secondary);
            font-size: 1.1rem;
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%);
            color: var(--color-white);
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(153, 125, 135, 0.25);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(153, 125, 135, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(0);
        }
        
        .btn-secondary {
            background: transparent;
            border: 2px solid var(--color-primary);
            color: var(--color-dark);
            padding: 14px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: block;
            width: 100%;
            text-align: center;
            margin-top: 12px;
            transition: var(--transition);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-secondary:hover {
            background: rgba(243, 208, 197, 0.1);
            border-color: var(--color-secondary);
        }
        
        .links {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }
        
        .links a {
            color: var(--color-secondary);
            text-decoration: none;
            display: block;
            margin: 8px 0;
            transition: var(--transition);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .links a:hover {
            color: var(--color-dark);
            text-decoration: underline;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
                max-width: 500px;
                min-height: auto;
            }
            
            .info-panel {
                padding: 30px 25px;
            }
            
            .form-panel {
                padding: 35px 30px;
            }
            
            .logo-wrapper {
                width: 100px;
                height: 100px;
            }
            
            .logo-img {
                width: 90px;
                height: 90px;
            }
            
            .info-panel h1 {
                font-size: 1.8rem;
            }
        }
        
        @media (max-width: 480px) {
            body {
                padding: 15px;
            }
            
            .info-panel, .form-panel {
                padding: 25px 20px;
            }
            
            .logo-wrapper {
                width: 90px;
                height: 90px;
            }
            
            .logo-img {
                width: 80px;
                height: 80px;
            }
            
            .info-panel h1 {
                font-size: 1.6rem;
            }
            
            .form-header h2 {
                font-size: 1.6rem;
            }
            
            input {
                padding: 12px 14px 12px 42px;
            }
            
            .btn-login, .btn-secondary {
                padding: 14px;
            }
        }

        /* CHATBOT FLOTANTE */
.chatbot-container {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 1000;
}

.chatbot-btn {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #FF6B35, #FF8E53);
    border-radius: 50%;
    border: none;
    box-shadow: 0 4px 15px rgba(255, 107, 53, 0.4);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    transition: all 0.3s ease;
    position: relative;
}

.chatbot-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 20px rgba(255, 107, 53, 0.6);
}

.chatbot-btn-pulse {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(255, 107, 53, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(255, 107, 53, 0); }
    100% { box-shadow: 0 0 0 0 rgba(255, 107, 53, 0); }
}

.chatbot-window {
    position: absolute;
    bottom: 70px;
    right: 0;
    width: 350px;
    height: 500px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    display: none;
}

.chatbot-header {
    background: linear-gradient(135deg, #FF6B35, #FF8E53);
    color: white;
    padding: 15px 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.chatbot-avatar {
    width: 40px;
    height: 40px;
    background: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.chatbot-title h3 {
    margin: 0;
    font-size: 1rem;
}

.chatbot-title p {
    margin: 0;
    font-size: 0.8rem;
    opacity: 0.9;
}

.chatbot-close {
    margin-left: auto;
    background: none;
    border: none;
    color: white;
    font-size: 1.2rem;
    cursor: pointer;
}

.chatbot-messages {
    flex: 1;
    padding: 20px;
    overflow-y: auto;
    background: #f8f9fa;
}

.chatbot-message {
    max-width: 80%;
    padding: 10px 15px;
    margin-bottom: 10px;
    border-radius: 15px;
    font-size: 0.9rem;
    line-height: 1.4;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.chatbot-message-bot {
    background: white;
    color: #333;
    align-self: flex-start;
    border-bottom-left-radius: 5px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.chatbot-message-user {
    background: #FF6B35;
    color: white;
    align-self: flex-end;
    border-bottom-right-radius: 5px;
    margin-left: auto;
}

.chatbot-input-area {
    padding: 15px;
    border-top: 1px solid #eee;
    display: flex;
    gap: 10px;
    background: white;
}

.chatbot-input {
    flex: 1;
    padding: 10px 15px;
    border: 1px solid #ddd;
    border-radius: 20px;
    font-size: 0.9rem;
}

.chatbot-input:focus {
    outline: none;
    border-color: #FF6B35;
}

.chatbot-send {
    background: #FF6B35;
    color: white;
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}

.chatbot-typing {
    display: flex;
    align-items: center;
    gap: 5px;
    padding: 10px 15px;
    background: white;
    border-radius: 15px;
    margin-bottom: 10px;
    width: fit-content;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.chatbot-typing span {
    width: 8px;
    height: 8px;
    background: #ccc;
    border-radius: 50%;
    animation: typing 1.4s infinite;
}

.chatbot-typing span:nth-child(1) { animation-delay: -0.32s; }
.chatbot-typing span:nth-child(2) { animation-delay: -0.16s; }

@keyframes typing {
    0%, 80%, 100% { transform: scale(0); }
    40% { transform: scale(1); }
}

/* SUGERENCIAS */
.chatbot-suggestions {
    padding: 10px 20px;
    background: #f0f7ff;
    border-top: 1px solid #e1e8f0;
}

.chatbot-suggestions-title {
    font-size: 0.8rem;
    color: #666;
    margin-bottom: 8px;
}

.chatbot-suggestion-btns {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.chatbot-suggestion-btn {
    background: white;
    border: 1px solid #ddd;
    border-radius: 15px;
    padding: 6px 12px;
    font-size: 0.8rem;
    cursor: pointer;
    transition: all 0.2s;
}

.chatbot-suggestion-btn:hover {
    background: #FF6B35;
    color: white;
    border-color: #FF6B35;
}

/* RESPONSIVE */
@media (max-width: 480px) {
    .chatbot-window {
        width: 300px;
        height: 450px;
        right: -20px;
    }
    
    .chatbot-container {
        bottom: 10px;
        right: 10px;
    }
}
    </style>
</head>
<body>
    <?php // Incluir welcome overlay (solo en login) ?>
    <?php include __DIR__ . '/../src/includes/welcome_loader.php'; ?>
    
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
        <!-- Panel izquierdo - Logo e información -->
        <div class="info-panel">
            <div class="logo-container">
                <div class="logo-wrapper">
                    <img src="../public/images/logo.png" alt="Snow Soldier" class="logo-img">
                </div>
                <h1>Snow Soldier</h1>
                <p>Protectora de Animales</p>
            </div>
            
            <div class="info-content">
                <h2>Únete a nuestra misión</h2>
                <p>Inicia sesión para ser parte de nuestra comunidad dedicada al cuidado y protección de animales necesitados.</p>
                
                <div class="benefits">
                    <div class="benefit-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Adopción responsable</span>
                    </div>
                    <div class="benefit-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Seguimiento veterinario</span>
                    </div>
                    <div class="benefit-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Comunidad activa</span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Panel derecho - Formulario de login -->
        <div class="form-panel">
            <div class="form-header">
                <h2>Iniciar Sesión</h2>
                <p>Ingresa tus credenciales para acceder a tu cuenta</p>
            </div>
            
            <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="input-group">
                    <label for="email">CORREO ELECTRÓNICO</label>
                    <div class="input-container">
                        <input type="email" id="email" name="email" required 
                               placeholder="ejemplo@correo.com"
                               autocomplete="email"
                               required minlength="6" maxlength="30"
                           title="La el correo electronico es muy largo 6y 30 caracteres">

                               
                        <i class="fas fa-envelope input-icon"></i>
                    </div>
                </div>
                
                <div class="input-group">
                    <label for="password">CONTRASEÑA</label>
                    <div class="input-container">
                        <input type="password" id="password" name="password" required 
                               placeholder="••••••••"
                                required minlength="5" maxlength="20"
                           title="La contraseña debe tener entre 5 y 20 caracteres"
                               autocomplete="current-password">
                        <i class="fas fa-lock input-icon"></i>
                    </div>
                </div>
                
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> INICIAR SESIÓN
                </button>
                
                <a href="../index.html" class="btn-secondary">
                    <i class="fas fa-home"></i> IR AL INICIO
                </a>
            </form>
            
            <div class="links">
                <a href="register.php">
                    <i class="fas fa-user-plus"></i> ¿No tienes cuenta? Regístrate
                </a>
                <a href="recuperar-password.php">
                    <i class="fas fa-key"></i> ¿Olvidaste tu contraseña?
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // Efecto de foco en inputs
        const inputs = document.querySelectorAll('input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
    </script>
    <!-- CHATBOT FLOTANTE -->
<div class="chatbot-container">
    <div class="chatbot-window" id="chatbotWindow">
        <div class="chatbot-header">
            <div class="chatbot-avatar">
                🦊
            </div>
            <div class="chatbot-title">
                <h3>Zorrito</h3>
                <p>Tu asistente virtual</p>
            </div>
            <button class="chatbot-close" onclick="toggleChatbot()">×</button>
        </div>
        
        <div class="chatbot-messages" id="chatbotMessages">
            <!-- Mensajes se cargarán aquí -->
        </div>
        
        <div class="chatbot-suggestions">
            <div class="chatbot-suggestions-title">Preguntas frecuentes:</div>
            <div class="chatbot-suggestion-btns">
                <button class="chatbot-suggestion-btn" onclick="sendSuggestion('¿Qué medicamentos tienen?')">
                    💊 Medicamentos
                </button>
                <button class="chatbot-suggestion-btn" onclick="sendSuggestion('¿Perros en adopción?')">
                    🐶 Adopción
                </button>
                <button class="chatbot-suggestion-btn" onclick="sendSuggestion('¿Horarios de atención?')">
                    🕒 Horarios
                </button>
                <button class="chatbot-suggestion-btn" onclick="sendSuggestion('¿Cómo donar?')">
                    💰 Donaciones
                </button>
            </div>
        </div>
        
        <div class="chatbot-input-area">
            <input type="text" class="chatbot-input" id="chatbotInput" 
                   placeholder="Escribe tu pregunta..." onkeypress="handleChatbotKeyPress(event)">
            <button class="chatbot-send" onclick="sendChatbotMessage()">
                <i class="fas fa-paper-plane"></i>
            </button>
        </div>
    </div>
    
    <button class="chatbot-btn chatbot-btn-pulse" onclick="toggleChatbot()" id="chatbotBtn">
        🦊
    </button>
</div>

<script>
// Variables globales
let chatbotOpen = false;

// Alternar visibilidad del chatbot
function toggleChatbot() {
    const window = document.getElementById('chatbotWindow');
    const btn = document.getElementById('chatbotBtn');
    
    chatbotOpen = !chatbotOpen;
    
    if (chatbotOpen) {
        window.style.display = 'flex';
        btn.classList.remove('chatbot-btn-pulse');
        // Agregar mensaje de bienvenida si no hay mensajes
        if (document.getElementById('chatbotMessages').children.length === 0) {
            addBotMessage("¡Hola! Soy Zorrito, tu asistente virtual del refugio. 🦊<br><br>Estoy aquí para ayudarte con información sobre adopciones, medicamentos, horarios y más. ¿En qué puedo asistirte hoy?");
        }
        // Enfocar el input
        document.getElementById('chatbotInput').focus();
    } else {
        window.style.display = 'none';
    }
}

// Agregar mensaje del usuario
function addUserMessage(text) {
    const messagesDiv = document.getElementById('chatbotMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = 'chatbot-message chatbot-message-user';
    messageDiv.innerHTML = text;
    messagesDiv.appendChild(messageDiv);
    scrollToBottom();
}

// Agregar mensaje del bot
function addBotMessage(text) {
    const messagesDiv = document.getElementById('chatbotMessages');
    const messageDiv = document.createElement('div');
    messageDiv.className = 'chatbot-message chatbot-message-bot';
    messageDiv.innerHTML = text;
    messagesDiv.appendChild(messageDiv);
    scrollToBottom();
}

// Mostrar indicador de "escribiendo"
function showTyping() {
    const messagesDiv = document.getElementById('chatbotMessages');
    const typingDiv = document.createElement('div');
    typingDiv.className = 'chatbot-typing';
    typingDiv.id = 'typingIndicator';
    typingDiv.innerHTML = `
        <span></span>
        <span></span>
        <span></span>
        <small style="margin-left: 5px; color: #666;">Zorrito está escribiendo...</small>
    `;
    messagesDiv.appendChild(typingDiv);
    scrollToBottom();
}

// Remover indicador de "escribiendo"
function removeTyping() {
    const typingDiv = document.getElementById('typingIndicator');
    if (typingDiv) {
        typingDiv.remove();
    }
}

// Enviar mensaje
async function sendChatbotMessage() {
    const input = document.getElementById('chatbotInput');
    const message = input.value.trim();
    
    if (!message) return;
    
    // Agregar mensaje del usuario
    addUserMessage(message);
    input.value = '';
    
    // Mostrar "escribiendo"
    showTyping();
    
    try {
        const response = await fetch('chatbot.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ pregunta: message })
        });
        
        const data = await response.json();
        removeTyping();
        
        if (data.success) {
            addBotMessage(data.respuesta);
        } else {
            addBotMessage('Lo siento, hubo un error. Intenta nuevamente.');
        }
        
    } catch (error) {
        console.error('Error:', error);
        removeTyping();
        addBotMessage('Error de conexión. Por favor, intenta nuevamente.');
    }
}

// Enviar sugerencia
function sendSuggestion(text) {
    document.getElementById('chatbotInput').value = text;
    sendChatbotMessage();
}

// Manejar tecla Enter
function handleChatbotKeyPress(event) {
    if (event.key === 'Enter') {
        sendChatbotMessage();
    }
}

// Scroll al final
function scrollToBottom() {
    const messagesDiv = document.getElementById('chatbotMessages');
    setTimeout(() => {
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }, 100);
}

// Cerrar chatbot al hacer clic fuera
document.addEventListener('click', function(event) {
    const chatbotWindow = document.getElementById('chatbotWindow');
    const chatbotBtn = document.getElementById('chatbotBtn');
    
    if (chatbotOpen && 
        !chatbotWindow.contains(event.target) && 
        !chatbotBtn.contains(event.target)) {
        toggleChatbot();
    }
});

// Inicializar con mensaje de bienvenida después de 3 segundos
setTimeout(() => {
    if (!chatbotOpen) {
        const btn = document.getElementById('chatbotBtn');
        btn.classList.add('chatbot-btn-pulse');
    }
}, 3000);
</script>
</body>
</html>
