<?php
// src/user/modules/chatbot/chatbot.php
session_start();
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['usuario_id'])) {
    header('Location: /proyecto-refugio/src/user/index.php');
    exit;
}

$root = dirname(__DIR__, 4);
require_once $root . '/config/conexion.php';

$userId = $_SESSION['usuario_id'];
?>
<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistente Virtual - Refugio Animal</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Estilos del chatbot -->
    <style>
        /* ESTILOS GENERALES */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #3b82f6;
            --primary-dark: #2563eb;
            --secondary: #10b981;
            --dark: #1f2937;
            --light: #f8f9fa;
            --gray: #6b757d;
            --gray-light: #e5e7eb;
            --success: #10b981;
            --error: #ef4444;
            --warning: #f59e0b;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        /* CONTENEDOR PRINCIPAL DEL CHAT */
        .chat-container {
            width: 100%;
            max-width: 800px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 85vh;
        }

        /* HEADER DEL CHAT */
        .chat-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 20px 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .chat-header-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .chat-avatar {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 1.5rem;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .chat-title h1 {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .chat-title p {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .chat-status {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
        }

        .status-indicator {
            width: 10px;
            height: 10px;
            background: #10b981;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }

        /* ÁREA DE MENSAJES */
        .chat-messages {
            flex: 1;
            padding: 25px;
            overflow-y: auto;
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* MENSAJES */
        .message {
            max-width: 75%;
            padding: 16px 20px;
            border-radius: 18px;
            line-height: 1.5;
            font-size: 0.95rem;
            animation: fadeIn 0.3s ease-out;
            position: relative;
            word-wrap: break-word;
        }

        .message-user {
            align-self: flex-end;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border-bottom-right-radius: 4px;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.2);
        }

        .message-bot {
            align-self: flex-start;
            background: white;
            color: var(--dark);
            border: 1px solid var(--gray-light);
            border-bottom-left-radius: 4px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }

        .message-time {
            font-size: 0.75rem;
            opacity: 0.7;
            margin-top: 6px;
            display: block;
        }

        .message-user .message-time {
            color: rgba(255, 255, 255, 0.8);
        }

        .message-bot .message-time {
            color: var(--gray);
        }

        /* INDICADOR DE ESCRIBIENDO */
        .typing-indicator {
            align-self: flex-start;
            background: white;
            padding: 12px 20px;
            border-radius: 18px;
            border: 1px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .typing-dots {
            display: flex;
            gap: 4px;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            background: var(--gray);
            border-radius: 50%;
            animation: typing 1.4s infinite ease-in-out;
        }

        .typing-dot:nth-child(1) { animation-delay: -0.32s; }
        .typing-dot:nth-child(2) { animation-delay: -0.16s; }

        @keyframes typing {
            0%, 80%, 100% { transform: scale(0); }
            40% { transform: scale(1); }
        }

        /* SUGERENCIAS */
        .suggestions-container {
            padding: 0 25px 15px;
        }

        .suggestions-title {
            font-size: 0.85rem;
            color: var(--gray);
            margin-bottom: 10px;
            font-weight: 500;
        }

        .suggestions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .suggestion-btn {
            background: #f1f5f9;
            border: 1px solid #e5e7eb;
            border-radius: 50px;
            padding: 10px 18px;
            font-size: 0.9rem;
            color: var(--dark);
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .suggestion-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.2);
        }

        /* ÁREA DE ENTRADA */
        .chat-input-container {
            padding: 20px 25px;
            border-top: 1px solid var(--gray-light);
            background: white;
        }

        .chat-input-wrapper {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .chat-input {
            flex: 1;
            padding: 16px 20px;
            border: 2px solid var(--gray-light);
            border-radius: 50px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .chat-input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .send-btn {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: none;
            border-radius: 50%;
            color: white;
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .send-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.4);
        }

        .send-btn:active {
            transform: scale(0.95);
        }

        /* BOTONES ADICIONALES */
        .chat-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            justify-content: center;
        }

        .action-btn {
            padding: 8px 16px;
            background: #f1f5f9;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.85rem;
            color: var(--dark);
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .action-btn:hover {
            background: var(--primary);
            color: white;
        }

        /* ANIMACIONES */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* SCROLLBAR PERSONALIZADO */
        .chat-messages::-webkit-scrollbar {
            width: 8px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 4px;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .chat-container {
                height: 90vh;
                border-radius: 15px;
            }
            
            .chat-header {
                padding: 15px 20px;
            }
            
            .chat-messages {
                padding: 20px;
            }
            
            .message {
                max-width: 85%;
            }
            
            .chat-input-container {
                padding: 15px 20px;
            }
            
            .chat-actions {
                flex-wrap: wrap;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 10px;
            }
            
            .chat-container {
                height: 95vh;
            }
            
            .chat-title h1 {
                font-size: 1.2rem;
            }
            
            .suggestions {
                gap: 8px;
            }
            
            .suggestion-btn {
                padding: 8px 14px;
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <!-- HEADER -->
        <div class="chat-header">
            <div class="chat-header-info">
                <div class="chat-avatar" aria-hidden="true">
                    <span style="font-size:2.5rem;">🦊</span>
                </div>
                <div class="chat-title">
                    <h1>Zorrito tu asistente virtual</h1>
                    <p>Refugio Animal - Centro de Ayuda</p>
                </div>
            </div>
            <div class="chat-status">
                <span class="status-indicator"></span>
                <span>En línea</span>
            </div>
        </div>

        <!-- ÁREA DE MENSAJES -->
        <div class="chat-messages" id="chatMessages">
            <!-- Mensaje de bienvenida -->
            <div class="message message-bot">
                ¡Hola! 👋 Soy tu asistente virtual del refugio. 
                <br><br>
                Estoy aquí para ayudarte con información sobre:
                • 🐶 Adopciones
                • 🏥 Jornadas de salud
                • 💰 Donaciones
                • 🏥 Medicamentos
                • ℹ️ Información general
                <br><br>
                ¿En qué puedo asistirte hoy?
                <span class="message-time" id="welcomeTime"></span>
            </div>
        </div>

        <!-- SUGERENCIAS -->
        <div class="suggestions-container">
            <div class="suggestions-title">Preguntas frecuentes:</div>
            <div class="suggestions" id="suggestions">
                <button class="suggestion-btn" onclick="sendSuggestion(this)">
                    <i class="fas fa-dog"></i> ¿Cómo adoptar?
                </button>
                <button class="suggestion-btn" onclick="sendSuggestion(this)">
                    <i class="fas fa-syringe"></i> ¿Próxima jornada?
                </button>
                <button class="suggestion-btn" onclick="sendSuggestion(this)">
                    <i class="fas fa-hand-holding-heart"></i> ¿Cómo donar?
                </button>
                <button class="suggestion-btn" onclick="sendSuggestion(this)">
                    <i class="fas fa-clock"></i> ¿Horarios?
                </button>
            </div>
        </div>

        <!-- ÁREA DE ENTRADA -->
        <div class="chat-input-container">
            <div class="chat-input-wrapper">
                <input type="text" 
                       class="chat-input" 
                       id="chatInput" 
                       placeholder="Escribe tu pregunta aquí..."
                       autocomplete="off"
                       onkeypress="handleKeyPress(event)">
                <button class="send-btn" onclick="sendMessage()">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
            
            <!-- BOTONES DE ACCIÓN -->
            <div class="chat-actions">
                <button class="action-btn" onclick="clearChat()">
                    <i class="fas fa-trash-alt"></i> Limpiar chat
                </button>
                <button class="action-btn" onclick="showHelp()">
                    <i class="fas fa-question-circle"></i> Ayuda
                </button>
                <button class="action-btn" onclick="toggleSuggestions()">
                    <i class="fas fa-lightbulb"></i> Sugerencias
                </button>
            </div>
        </div>
    </div>

    <!-- SCRIPT PRINCIPAL -->
    <script>
        // Configuración inicial
        const chatMessages = document.getElementById('chatMessages');
        const chatInput = document.getElementById('chatInput');
        const suggestionsDiv = document.getElementById('suggestions');
        const welcomeTime = document.getElementById('welcomeTime');
        
        // Establecer hora de bienvenida
        welcomeTime.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        
        // Cargar historial del localStorage
        loadChatHistory();
        
        // Función para enviar mensaje
        async function sendMessage() {
            const message = chatInput.value.trim();
            if (!message) return;
            
            // Agregar mensaje del usuario
            addMessage(message, true);
            
            // Limpiar input
            chatInput.value = '';
            
            // Mostrar indicador de "escribiendo"
            showTypingIndicator();
            
            try {
                // Enviar al servidor (ruta relativa al directorio `chat`)
                const response = await fetch('api/chatbot_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ 
                        pregunta: message,
                        usuario_id: '<?php echo $userId; ?>'
                    })
                });
                
                const data = await response.json();
                
                // Remover indicador de "escribiendo"
                removeTypingIndicator();
                
                // Agregar respuesta del bot
                if (data.success) {
                    addMessage(data.respuesta, false);
                } else {
                    addMessage('Lo siento, hubo un error al procesar tu pregunta. Intenta nuevamente.', false);
                }
                
            } catch (error) {
                console.error('Error:', error);
                removeTypingIndicator();
                addMessage('Error de conexión. Por favor, intenta nuevamente.', false);
            }
        }
        
        // Función para agregar mensaje al chat
        function addMessage(text, isUser) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${isUser ? 'message-user' : 'message-bot'}`;
            
            // Formatear texto (mantener saltos de línea)
            const formattedText = text.replace(/\n/g, '<br>');
            
            // Crear hora actual
            const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            
            messageDiv.innerHTML = `
                ${formattedText}
                <span class="message-time">${time}</span>
            `;
            
            chatMessages.appendChild(messageDiv);
            
            // Guardar en historial
            saveToHistory(text, isUser);
            
            // Scroll al final
            scrollToBottom();
            
            // Animación
            messageDiv.style.animation = 'fadeIn 0.3s ease-out';
        }
        
        // Función para mostrar indicador de "escribiendo"
        function showTypingIndicator() {
            const typingDiv = document.createElement('div');
            typingDiv.className = 'typing-indicator';
            typingDiv.id = 'typingIndicator';
            typingDiv.innerHTML = `
                <i class="fas fa-robot" style="color: var(--gray);"></i>
                <div class="typing-dots">
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                    <div class="typing-dot"></div>
                </div>
                <span style="color: var(--gray); font-size: 0.9rem;">Escribiendo...</span>
            `;
            
            chatMessages.appendChild(typingDiv);
            scrollToBottom();
        }
        
        // Función para remover indicador de "escribiendo"
        function removeTypingIndicator() {
            const typingDiv = document.getElementById('typingIndicator');
            if (typingDiv) {
                typingDiv.remove();
            }
        }
        
        // Función para enviar sugerencia
        function sendSuggestion(button) {
            const text = button.textContent || button.innerText;
            chatInput.value = text.replace(/[^¿A-Za-z0-9\s]/g, '').trim();
            sendMessage();
        }
        
        // Función para manejar tecla Enter
        function handleKeyPress(event) {
            if (event.key === 'Enter') {
                sendMessage();
            }
        }
        
        // Función para limpiar el chat
        function clearChat() {
            if (confirm('¿Estás seguro de que quieres limpiar toda la conversación?')) {
                // Limpiar mensajes (excepto el de bienvenida)
                while (chatMessages.children.length > 1) {
                    chatMessages.removeChild(chatMessages.lastChild);
                }
                
                // Limpiar historial del localStorage
                localStorage.removeItem('chatbot_history');
                
                // Restaurar sugerencias
                showSuggestions();
            }
        }
        
        // Función para mostrar ayuda
        function showHelp() {
            const helpMessage = `
                <strong>Guía de uso:</strong><br><br>
                • Puedes preguntar sobre adopciones, jornadas, donaciones, etc.<br>
                • Usa las sugerencias para preguntas comunes<br>
                • Escribe "limpiar" para borrar el historial<br>
                • Presiona Enter para enviar<br><br>
                <em>Ejemplos:</em><br>
                - ¿Cómo adoptar un perro?<br>
                - ¿Tienen gatos disponibles?<br>
                - ¿Qué medicamentos necesitan?<br>
                - ¿Cuándo es la próxima jornada?<br>
                - ¿Cómo ser voluntario?
            `;
            addMessage(helpMessage, false);
        }
        
        // Función para alternar sugerencias
        function toggleSuggestions() {
            const suggestionsContainer = document.querySelector('.suggestions-container');
            if (suggestionsContainer.style.display === 'none') {
                suggestionsContainer.style.display = 'block';
            } else {
                suggestionsContainer.style.display = 'none';
            }
        }
        
        // Función para mostrar sugerencias
        function showSuggestions() {
            const suggestionsContainer = document.querySelector('.suggestions-container');
            suggestionsContainer.style.display = 'block';
        }
        
        // Función para hacer scroll al final
        function scrollToBottom() {
            setTimeout(() => {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }, 100);
        }
        
        // Función para guardar en historial
        function saveToHistory(text, isUser) {
            const history = getHistory();
            history.push({
                text: text,
                isUser: isUser,
                timestamp: new Date().toISOString()
            });
            
            // Mantener solo las últimas 100 mensajes
            if (history.length > 100) {
                history.splice(0, history.length - 100);
            }
            
            localStorage.setItem('chatbot_history', JSON.stringify(history));
        }
        
        // Función para cargar historial
        function loadChatHistory() {
            const history = getHistory();
            if (history.length > 0) {
                history.forEach(msg => {
                    addMessage(msg.text, msg.isUser);
                });
            }
        }
        
        // Función para obtener historial
        function getHistory() {
            try {
                return JSON.parse(localStorage.getItem('chatbot_history')) || [];
            } catch {
                return [];
            }
        }
        
        // Enfocar el input al cargar
        window.onload = function() {
            chatInput.focus();
            
            // Agregar más sugerencias dinámicas
            const extraSuggestions = [
                { text: '🐱 ¿Tienen gatos?', icon: 'fa-cat' },
                { text: '💊 ¿Medicamentos disponibles?', icon: 'fa-pills' },
                { text: '📍 ¿Dónde están ubicados?', icon: 'fa-map-marker-alt' },
                { text: '👨‍⚕️ ¿Necesitan veterinarios?', icon: 'fa-user-md' }
            ];
            
            // Puedes agregar más sugerencias aquí si lo deseas
        };
    </script>
</body>
</html>