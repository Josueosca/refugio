// Loader reusable: genera animales aleatorios y oculta el overlay tras un tiempo
(function(){
    const animalIcons = ['🐶','🐱','🐭','🐹','🐰','🦊','🐻','🐼','🐨','🐯','🐸','🐵','🦁','🐢','🐍','🐙','🐥','🦜'];

    function rand(min, max){ return Math.floor(Math.random()*(max-min+1))+min }

    function createAnimal(index){
        const el = document.createElement('div');
        el.className = 'loader-animal';
        const icon = animalIcons[rand(0, animalIcons.length-1)];
        el.textContent = icon;
        // random vertical offset
        const y = rand(-20, 40);
        el.style.top = (50 + y) + 'px';
        // random left start percent
        el.style.left = '-10%';
        // random duration and delay
        const dur = (rand(1600, 3000))/1000;
        const delay = (index * 300 + rand(0,400))/1000;
        el.style.animationDuration = dur + 's';
        el.style.animationDelay = delay + 's';
        el.classList.add('animate');
        return el;
    }

    function populateAnimals(container, count){
        container.innerHTML = '';
        for(let i=0;i<count;i++){
            const a = createAnimal(i);
            container.appendChild(a);
        }
    }

    function showLoader(duration){
        const loader = document.getElementById('site-loader');
        const animals = document.getElementById('loaderAnimals');
        if(!loader) return;
        // populate with 4-7 animals
        populateAnimals(animals, rand(4,7));
        loader.classList.remove('hidden');
        // hide after duration
        setTimeout(()=>{
            loader.classList.add('hidden');
        }, duration || 2000);
    }

    document.addEventListener('DOMContentLoaded', function(){
        // Auto mostrar y ocultar por defecto 2s
        showLoader(2000);
    });

    // Exponer globalmente
    window.siteLoader = { show: showLoader };
})();
