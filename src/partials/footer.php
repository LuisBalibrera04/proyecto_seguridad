<?php
// src/partials/footer.php
// Pie de página común: solo presentación. Contacto y redes son ficticios.
require_once __DIR__ . '/ui.php';
?>
<footer class="site-footer">
    <div class="site-footer__grid">
        <section class="site-footer__brand" aria-label="Tienda Lab">
            <p class="site-footer__logo"><?= tl_icon('chip', 'icon') ?> Tienda Lab</p>
            <p class="site-footer__text">Electrónica y componentes para tus proyectos, del prototipo al banco de pruebas.</p>
            <ul class="socials" aria-label="Redes sociales (ficticias)">
                <li><span class="socials__item" role="img" aria-label="Chat"><?= tl_icon('chat') ?></span></li>
                <li><span class="socials__item" role="img" aria-label="Video"><?= tl_icon('play') ?></span></li>
                <li><span class="socials__item" role="img" aria-label="Fotos"><?= tl_icon('camera') ?></span></li>
                <li><span class="socials__item" role="img" aria-label="Noticias"><?= tl_icon('rss') ?></span></li>
            </ul>
        </section>
        <section>
            <h2 class="site-footer__title">Tienda</h2>
            <ul class="site-footer__list">
                <li><a href="/">Catálogo</a></li>
                <li><a href="/login.php">Iniciar sesión</a></li>
                <li><a href="/register.php">Crear cuenta</a></li>
            </ul>
        </section>
        <section>
            <h2 class="site-footer__title">Ayuda</h2>
            <ul class="site-footer__list">
                <li>Envíos a todo el país</li>
                <li>Garantía de 12 meses</li>
                <li>Soporte técnico</li>
                <li>Preguntas frecuentes</li>
            </ul>
        </section>
        <section>
            <h2 class="site-footer__title">Contacto</h2>
            <ul class="site-footer__list site-footer__contact">
                <li><?= tl_icon('mail', 'icon icon--sm') ?> soporte@tienda-lab.test</li>
                <li><?= tl_icon('phone', 'icon icon--sm') ?> 000 000 0000</li>
                <li><?= tl_icon('pin', 'icon icon--sm') ?> Av. del Circuito 101, Ciudad Lab</li>
            </ul>
        </section>
    </div>
    <div class="site-footer__bottom">
        <p>Tienda Lab · Electrónica y componentes</p>
        <p>Proyecto académico · Productos ficticios</p>
    </div>
</footer>
