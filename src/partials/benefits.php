<?php
// src/partials/benefits.php
// Barra de beneficios (textos ficticios). Solo presentación.
require_once __DIR__ . '/ui.php';
?>
<ul class="benefits" aria-label="Beneficios">
    <li class="benefit">
        <span class="benefit__icon"><?= tl_icon('truck') ?></span>
        <span><strong>Envío a todo el país</strong><small>Rápido y con seguimiento</small></span>
    </li>
    <li class="benefit">
        <span class="benefit__icon"><?= tl_icon('shield') ?></span>
        <span><strong>Garantía 12 meses</strong><small>En todos los productos</small></span>
    </li>
    <li class="benefit">
        <span class="benefit__icon"><?= tl_icon('headset') ?></span>
        <span><strong>Soporte técnico</strong><small>Te ayudamos con tu proyecto</small></span>
    </li>
</ul>
