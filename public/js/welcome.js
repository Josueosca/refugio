// Welcome overlay: mueve logo y muestra nombre + 'Bienvenido', luego oculta
(function(){
    function once(fn){ if (window._welcomeShown) return; window._welcomeShown = true; fn(); }

    function playSequence() {
        const overlay = document.getElementById('welcome-overlay');
        const logoWrap = document.getElementById('welcomeLogo');
        const text = document.getElementById('welcomeText');
        if (!overlay || !logoWrap || !text) return;

        // Paso 1: pequeño retardo inicial
        setTimeout(()=>{
            // Paso 2: mover logo a la izquierda (añade clase moved)
            logoWrap.classList.add('moved');
            // mostrar texto después de la transición
            setTimeout(()=>{
                text.classList.add('visible');
                // Mantener 1 segundo visible (es lo que pidió)
                setTimeout(()=>{
                    overlay.classList.add('hidden');
                }, 1000);
            }, 450);
        }, 220);
    }

    document.addEventListener('DOMContentLoaded', function(){
        try {
            // Mostrar solo la primera vez en la sesión
            const shown = sessionStorage.getItem('welcomeShown');
            if (!shown) {
                playSequence();
                sessionStorage.setItem('welcomeShown','1');
            } else {
                // Si ya se mostró, ocultar inmediatamente
                const o = document.getElementById('welcome-overlay');
                if (o) o.classList.add('hidden');
            }
        } catch(e){ console.error(e); }
    });
})();
