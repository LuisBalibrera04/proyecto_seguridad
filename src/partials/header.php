<?php
// src/partials/header.php
// Encabezado común: solo presentación. Usa is_logged_in() y datos de sesión ya existentes
// ($_SESSION['nombre'], $_SESSION['rol'], $_SESSION['carrito']). No consulta la base.
require_once __DIR__ . '/ui.php';
?>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="site-header" data-header>
    <div class="site-header__inner">
        <a class="brand" href="/" aria-label="TechStore SV - Inicio">
            <svg class="brand__logo" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                <defs>
                    <linearGradient id="tl-logo-grad" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" class="stop-accent"/>
                        <stop offset="1" class="stop-accent-2"/>
                    </linearGradient>
                </defs>
                <g class="brand__pins" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                    <path d="M17 10V4M24 10V4M31 10V4M17 38v6M24 38v6M31 38v6M10 17H4M10 24H4M10 31H4M38 17h6M38 24h6M38 31h6"/>
                </g>
                <rect x="10" y="10" width="28" height="28" rx="6" fill="url(#tl-logo-grad)"/>
                <rect x="17" y="17" width="14" height="14" rx="2.5" fill="none" class="brand__ink" stroke-width="2.2"/>
                <circle class="brand__core" cx="24" cy="24" r="3"/>
            </svg>
            <span class="brand__text">
                <span class="brand__name">TechStore SV</span>
                <span class="brand__tagline">Electrónica y componentes</span>
            </span>
        </a>

        <div class="header-tools">
            <button class="icon-btn theme-toggle" type="button" data-theme-toggle hidden aria-label="Cambiar a tema claro">
                <?= tl_icon('sun', 'icon theme-toggle__sun') ?>
                <?= tl_icon('moon', 'icon theme-toggle__moon') ?>
            </button>
            <?php if (is_logged_in() && ($_SESSION['rol'] ?? '') === 'comprador'): ?>
                <?php $tl_en_carrito = is_array($_SESSION['carrito'] ?? null) ? array_sum(array_map('intval', $_SESSION['carrito'])) : 0; ?>
                <a class="icon-btn cart-btn" href="/comprador/carrito.php" aria-label="Mi carrito: <?= htmlspecialchars((string) $tl_en_carrito) ?> artículos">
                    <?= tl_icon('cart') ?>
                    <?php if ($tl_en_carrito > 0): ?>
                        <span class="cart-btn__badge" aria-hidden="true"><?= htmlspecialchars((string) $tl_en_carrito) ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
            <button class="icon-btn menu-toggle" type="button" data-menu-toggle hidden aria-controls="site-nav" aria-expanded="false" aria-label="Abrir menú">
                <?= tl_icon('menu', 'icon menu-toggle__open') ?>
                <?= tl_icon('close', 'icon menu-toggle__close') ?>
            </button>
        </div>

        <nav class="site-nav" id="site-nav" aria-label="Principal">
            <a class="site-nav__link" href="/"><?= tl_icon('store') ?><span>Catálogo</span></a>
            <?php if (is_logged_in()): ?>
                <?php
                $tl_paneles = ['comprador' => '/comprador/', 'vendedor' => '/vendedor/', 'administrador' => '/admin/'];
                $tl_rol = (string) ($_SESSION['rol'] ?? '');
                ?>
                <?php if ($tl_rol !== 'comprador' && isset($tl_paneles[$tl_rol])): ?>
                    <a class="site-nav__link" href="<?= htmlspecialchars($tl_paneles[$tl_rol]) ?>"><?= tl_icon('dashboard') ?><span>Mi panel</span></a>
                <?php endif; ?>
                <span class="user-chip">
                    <span class="user-chip__avatar" aria-hidden="true"><?= tl_icon('user') ?></span>
                    <span class="user-chip__text">
                        <span class="user-chip__name"><?= htmlspecialchars((string) ($_SESSION['nombre'] ?? '')) ?></span>
                        <span class="user-chip__role"><?= htmlspecialchars($tl_rol) ?></span>
                    </span>
                </span>
                <form class="logout-form" method="POST" action="/logout.php">
                    <?= csrf_field() ?>
                    <button class="site-nav__link site-nav__link--logout" type="submit"><?= tl_icon('logout') ?><span>Cerrar sesión</span></button>
                </form>
            <?php else: ?>
                <a class="site-nav__link" href="/login.php"><?= tl_icon('login') ?><span>Iniciar sesión</span></a>
                <a class="btn btn-primary btn-sm" href="/register.php"><?= tl_icon('user-plus', 'icon icon--sm') ?><span>Registrarse</span></a>
            <?php endif; ?>
        </nav>
    </div>
</header>
