// Script básico para páginas de usuario: manejar menú móvil y navegación de sidebar si es necesario
document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.querySelector('.sidebar');
    if (mobileMenuBtn && sidebar) {
        mobileMenuBtn.addEventListener('click', function(e){
            e.preventDefault();
            sidebar.classList.toggle('active');
        });
    }

    // Asegurar que los enlaces de navegación (<a.nav-item>) permitan navegación normal
    const navItems = document.querySelectorAll('a.nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function(e){
            const href = this.getAttribute('href');
            if (!href || href === '#' || href.startsWith('javascript:')) {
                e.preventDefault();
                return;
            }
            // cerrar sidebar en móvil después de seguir el enlace
            if (window.innerWidth <= 1024 && sidebar) sidebar.classList.remove('active');
        });
    });
});
