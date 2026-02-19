
        // Menú móvil
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.querySelector('.sidebar');
        
        mobileMenuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
        
        // Navegación en sidebar: solo para enlaces <a> con clase .nav-item
        const navItems = document.querySelectorAll('a.nav-item');
        navItems.forEach(item => {
            item.addEventListener('click', function(e) {
                const href = this.getAttribute('href');
                // Si el enlace es vacío o '#' evitamos la navegación por defecto
                if (!href || href === '#' || href.startsWith('javascript:')) {
                    e.preventDefault();
                }

                // Remover clase active de todos los enlaces
                navItems.forEach(i => i.classList.remove('active'));

                // Agregar active al enlace clicado
                this.classList.add('active');

                // Actualizar título de página (si existe .nav-text)
                const pageTitleSpan = this.querySelector('.nav-text');
                const pageTitleElem = document.querySelector('.page-title h1');
                if (pageTitleSpan && pageTitleElem) {
                    pageTitleElem.textContent = pageTitleSpan.textContent;
                }

                // Cerrar sidebar en móvil
                if (window.innerWidth <= 1024) {
                    sidebar.classList.remove('active');
                }
            });
        });
        
        // Botones de módulos
        const moduleBtns = document.querySelectorAll('.module-btn');
        moduleBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const moduleTitle = this.closest('.module-card').querySelector('.module-title').textContent;
                alert(`Accediendo a: ${moduleTitle}`);
            });
        });
        
        // Notificaciones
        const notificationBtn = document.querySelector('.notification-btn');
        notificationBtn.addEventListener('click', () => {
            alert('Tienes 7 notificaciones pendientes');
        });
        
        // Animaciones de entrada
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('slide-in');
                }
            });
        }, observerOptions);
        
        // Observar elementos para animación
        document.querySelectorAll('.stat-card, .module-card').forEach(el => {
            observer.observe(el);
        });
        
        // Cerrar sidebar al hacer clic fuera (en móvil)
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 1024 && 
                !sidebar.contains(e.target) && 
                e.target !== mobileMenuBtn) {
                sidebar.classList.remove('active');
            }
        });
   