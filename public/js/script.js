// Menú móvil y funcionalidades de la página
        // Menú móvil
        // Comentario: alterna la visibilidad del menú principal en pantallas pequeñas
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mainMenu = document.getElementById('mainMenu');
        
        mobileMenuBtn.addEventListener('click', () => {
            mainMenu.style.display = mainMenu.style.display === 'flex' ? 'none' : 'flex';
            if (mainMenu.style.display === 'flex') {
                mainMenu.style.flexDirection = 'column';
                mainMenu.style.position = 'absolute';
                mainMenu.style.top = '100%';
                mainMenu.style.left = '0';
                mainMenu.style.width = '100%';
                mainMenu.style.backgroundColor = 'white';
                mainMenu.style.padding = '20px';
                mainMenu.style.boxShadow = '0 5px 10px rgba(0,0,0,0.1)';
                
                const menuItems = mainMenu.querySelectorAll('li');
                menuItems.forEach(item => {
                    item.style.margin = '10px 0';
                });
            }
        });
        
        // Formulario de contacto
        // Comentario: Envío simulado con alert; en producción enviar datos al backend (fetch/AJAX)
        const contactForm = document.getElementById('contactForm');
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            alert('¡Gracias por tu mensaje! Te contactaremos pronto.');
            contactForm.reset();
        });
        
        // Scroll suave para enlaces internos
        // Comentario: previene comportamiento por defecto y realiza scroll suave; cierra menú móvil en pantallas pequeñas
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 80,
                        behavior: 'smooth'
                    });
                    
                    // Cerrar menú móvil si está abierto
                    if (window.innerWidth <= 768) {
                        mainMenu.style.display = 'none';
                    }
                }
            });
        });
   // Añade al final de tu archivo script.js existente:

// Mostrar notificación según parámetro URL
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const contacto = urlParams.get('contacto');
    
    if (contacto) {
        let mensaje = '';
        let tipo = 'info';
        
        switch(contacto) {
            case 'exito':
                mensaje = '✅ ¡Mensaje enviado con éxito! Te contactaremos pronto.';
                tipo = 'success';
                break;
            case 'error_envio':
                mensaje = '❌ Hubo un error al enviar el mensaje. Inténtalo nuevamente.';
                tipo = 'error';
                break;
            case 'email_invalido':
                mensaje = '📧 Por favor, ingresa un correo electrónico válido.';
                tipo = 'warning';
                break;
            case 'campos_vacios':
                mensaje = '📝 Por favor, completa todos los campos obligatorios.';
                tipo = 'warning';
                break;
        }
        
        if (mensaje) {
            // Crear notificación
            const notificacion = document.createElement('div');
            notificacion.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 15px 25px;
                border-radius: 8px;
                color: white;
                font-weight: bold;
                z-index: 9999;
                animation: slideIn 0.3s ease;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                max-width: 400px;
            `;
            
            if (tipo === 'success') {
                notificacion.style.backgroundColor = '#2ecc71';
            } else if (tipo === 'error') {
                notificacion.style.backgroundColor = '#e74c3c';
            } else {
                notificacion.style.backgroundColor = '#f39c12';
            }
            
            notificacion.textContent = mensaje;
            document.body.appendChild(notificacion);
            
            // Remover después de 5 segundos
            setTimeout(() => {
                notificacion.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    document.body.removeChild(notificacion);
                }, 300);
            }, 5000);
        }
        
        // Limpiar parámetro URL sin recargar
        history.replaceState({}, document.title, window.location.pathname);
    }
});

// Añadir estilos CSS para la animación
const estilo = document.createElement('style');
estilo.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(estilo);