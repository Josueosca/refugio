<?php
// Componente de bienvenida: logo que se mueve y muestra nombre + "Bienvenido"
?>
<div id="welcome-overlay" aria-hidden="true">
    <div class="welcome-inner">
        <div class="welcome-logo" id="welcomeLogo">
            <img src="/proyecto-refugio/public/images/logo.png" alt="logo">
        </div>
        <div class="welcome-text" id="welcomeText">
            <h1 class="welcome-name">Snow Soldier</h1>
            <p class="welcome-sub">Bienvenido</p>
        </div>
    </div>
</div>

<link rel="stylesheet" href="/proyecto-refugio/public/css/welcome.css">
<script src="/proyecto-refugio/public/js/welcome.js" defer></script>
