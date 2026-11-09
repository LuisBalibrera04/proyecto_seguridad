<?php
// src/partials/header.php
// Encabezado común: solo presentación. Usa is_logged_in() y los datos de sesión que ya existen.
?>
<header class="site-header">
    <div class="site-header__inner">
        <a class="brand" href="/" aria-label="Tienda Lab - Inicio">
            <svg class="brand__logo" viewBox="0 0 40 40" aria-hidden="true" focusable="false">
                <rect x="9" y="9" width="22" height="22" rx="3" fill="#0050c8"/>
                <rect x="14" y="14" width="12" height="12" rx="1.5" fill="none" stroke="#e8edf5" stroke-width="2"/>
                <circle cx="20" cy="20" r="2" fill="#e8edf5"/>
                <g stroke="#aab6c8" stroke-width="2" stroke-linecap="round">
                    <path d="M14 9V3M20 9V3M26 9V3M14 31v6M20 31v6M26 31v6M9 14H3M9 20H3M9 26H3M31 14h6M31 20h6M31 26h6"/>
                </g>
            </svg>
            <span class="brand__text">
                <span class="brand__name">Tienda Lab</span>
                <span class="brand__tagline">Electrónica y componentes</span>
            </span>
        </a>
        <nav class="site-nav" aria-label="Principal">
            <a href="/">Catálogo</a>
            <?php if (is_logged_in()): ?>
                <span class="site-nav__user">Hola, <strong><?= htmlspecialchars($_SESSION['nombre'] ?? '') ?></strong> (<?= htmlspecialchars($_SESSION['rol'] ?? '') ?>)</span>
                <a href="/logout.php">Cerrar sesión</a>
            <?php else: ?>
                <a href="/login.php">Iniciar sesión</a>
                <a class="site-nav__cta" href="/register.php">Registrarse</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
