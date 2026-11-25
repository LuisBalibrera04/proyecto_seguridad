<?php
// src/partials/sidebar.php
// Barra lateral de los paneles (vendedor y administrador). Solo presentación.
// Usa $_SESSION['rol'] y $_SESSION['nombre'] (ya existentes) y $tl_activo, definido por la vista.
require_once __DIR__ . '/ui.php';

$tl_activo = $tl_activo ?? '';
$tl_menu = [];
if (($_SESSION['rol'] ?? '') === 'vendedor') {
    $tl_menu = [
        'productos' => ['/vendedor/', 'box', 'Mis productos'],
        'crear'     => ['/vendedor/crear.php', 'plus', 'Nuevo producto'],
    ];
} elseif (($_SESSION['rol'] ?? '') === 'administrador') {
    $tl_menu = [
        'resumen'        => ['/admin/', 'dashboard', 'Resumen'],
        'productos'      => ['/admin/productos.php', 'box', 'Productos'],
        'productos_crear'=> ['/admin/productos_crear.php', 'plus', 'Nuevo producto'],
        'usuarios'       => ['/admin/usuarios.php', 'users', 'Usuarios'],
        'usuarios_crear' => ['/admin/usuarios_crear.php', 'user-plus', 'Nuevo usuario'],
    ];
}
?>
<aside class="sidebar" aria-label="Menú del panel">
    <p class="sidebar__title"><?= ($_SESSION['rol'] ?? '') === 'administrador' ? 'Administración' : 'Panel de vendedor' ?></p>
    <nav class="sidebar__nav">
        <?php foreach ($tl_menu as $tl_clave => [$tl_href, $tl_ico, $tl_txt]): ?>
            <a class="sidebar__link<?= $tl_clave === $tl_activo ? ' is-active' : '' ?>" href="<?= htmlspecialchars($tl_href) ?>"<?= $tl_clave === $tl_activo ? ' aria-current="page"' : '' ?>>
                <?= tl_icon($tl_ico) ?><span><?= htmlspecialchars($tl_txt) ?></span>
            </a>
        <?php endforeach; ?>
        <a class="sidebar__link" href="/"><?= tl_icon('store') ?><span>Ver catálogo</span></a>
    </nav>
    <div class="sidebar__user">
        <span class="user-chip__avatar" aria-hidden="true"><?= tl_icon('user') ?></span>
        <span class="user-chip__text">
            <span class="user-chip__name"><?= htmlspecialchars((string) ($_SESSION['nombre'] ?? '')) ?></span>
            <span class="user-chip__role"><?= htmlspecialchars((string) ($_SESSION['rol'] ?? '')) ?></span>
        </span>
        <form class="logout-form" method="POST" action="/logout.php">
            <?= csrf_field() ?>
            <button class="icon-btn icon-btn--sm" type="submit" aria-label="Cerrar sesión" title="Cerrar sesión"><?= tl_icon('logout') ?></button>
        </form>
    </div>
</aside>
