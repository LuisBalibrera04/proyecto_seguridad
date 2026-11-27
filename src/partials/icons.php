<?php
// src/partials/icons.php
// Helpers SOLO de presentación: íconos SVG inline y tipo de producto deducido del nombre.
// No consultan la base de datos ni modifican estado. Los SVG son constantes del código.

if (!function_exists('tl_icon')) {

    /** Trazos (24x24, stroke) de cada ícono. Dibujos propios, sin marcas. */
    function tl_icon_paths(): array {
        return [
            // Interfaz
            'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
            'user-plus' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3.1-7 7-7s7 3 7 7M19 8v6M16 11h6"/>',
            'users'     => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.5a3.5 3.5 0 0 1 0 7M18 14c2.2.6 3.5 2.8 3.5 6"/>',
            'cart'      => '<path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"/><circle cx="10" cy="20.5" r="1.2"/><circle cx="17" cy="20.5" r="1.2"/>',
            'logout'    => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3"/>',
            'login'     => '<path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3M14 7l5 5-5 5M19 12H8"/>',
            'search'    => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
            'sun'       => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
            'moon'      => '<path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>',
            'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'close'     => '<path d="M6 6l12 12M18 6L6 18"/>',
            'check'     => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.7 2.7L16 9.8"/>',
            'alert'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5h.01"/>',
            'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.5h.01"/>',
            'warning'   => '<path d="M12 3.5l9.5 17h-19L12 3.5z"/><path d="M12 10v4.5M12 17.5h.01"/>',
            'edit'      => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
            'trash'     => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
            'power'     => '<path d="M12 3v9"/><path d="M6.3 6.3a8 8 0 1 0 11.4 0"/>',
            'plus'      => '<path d="M12 5v14M5 12h14"/>',
            'minus'     => '<path d="M5 12h14"/>',
            'box'       => '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/>',
            'layers'    => '<path d="M12 3l9 5-9 5-9-5 9-5z"/><path d="M3 13l9 5 9-5"/><path d="M3 17.5l9 5 9-5"/>',
            'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
            'store'     => '<path d="M3 9l2-5h14l2 5M4 9v11h16V9M3 9h18M9 20v-6h6v6"/>',
            'truck'     => '<path d="M3 6h11v10H3zM14 9h4l3 3.5V16h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
            'shield'    => '<path d="M12 3l7 3v5c0 4.5-3 8.3-7 10-4-1.7-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
            'headset'   => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/><path d="M20 20c0 1-1.5 2-4 2h-2"/>',
            'printer'   => '<path d="M7 8V3h10v5"/><rect x="3" y="8" width="18" height="9" rx="2"/><path d="M7 14h10v7H7z"/>',
            'image'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
            'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
            'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
            'pin'       => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
            'eye'       => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
            'eye-off'   => '<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17 17 0 0 0 2 12s3.6 7 10 7a9.6 9.6 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
            'lock'      => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
            'tag'       => '<path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
            'coins'     => '<circle cx="12" cy="12" r="9"/><path d="M15 9.5c-.5-1-1.7-1.5-3-1.5-1.7 0-3 .9-3 2s1.3 1.8 3 2 3 .9 3 2-1.3 2-3 2c-1.3 0-2.5-.5-3-1.5M12 6.5v11"/>',
            'receipt'   => '<path d="M6 3h12v18l-2-1.5L14 21l-2-1.5L10 21l-2-1.5L6 21V3z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
            'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'arrow-left'=> '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'text'      => '<path d="M4 6h16M4 12h16M4 18h10"/>',
            'chat'      => '<path d="M4 5h16v11H9l-5 4V5z"/>',
            'play'      => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9l5 3-5 3V9z"/>',
            'camera'    => '<rect x="3" y="6" width="18" height="14" rx="3"/><circle cx="12" cy="13" r="3.5"/><path d="M8 6l1.5-2h5L16 6"/>',
            'rss'       => '<circle cx="6" cy="18" r="1.5"/><path d="M4 11a9 9 0 0 1 9 9M4 4a16 16 0 0 1 16 16"/>',
            // Tipos de producto
            'headphones'=> '<path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="5" height="7" rx="2"/><rect x="16" y="14" width="5" height="7" rx="2"/>',
            'speaker'   => '<rect x="5" y="2.5" width="14" height="19" rx="3"/><circle cx="12" cy="14.5" r="3.5"/><circle cx="12" cy="7" r="1.3"/>',
            'cable'     => '<path d="M9 3v4M15 3v4M7 7h10v4a5 5 0 0 1-10 0V7zM12 16v2a3 3 0 0 0 3 3h3"/>',
            'charger'   => '<rect x="6" y="6" width="12" height="15" rx="2.5"/><path d="M10 6V2M14 6V2M12.8 9.5l-2.6 3.5h3.6l-2.6 3.5"/>',
            'board'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><rect x="8" y="9" width="6" height="6" rx="1"/><path d="M16.5 9h2M16.5 12h2M16.5 15h2M5.5 8h.01M5.5 16h.01M10 5v2M12 5v2"/>',
            'resistor'  => '<path d="M2 12h4M18 12h4"/><rect x="6" y="8.5" width="12" height="7" rx="3.5"/><path d="M9.5 8.5v7M12 8.5v7M14.5 8.5v7"/>',
            'multimeter'=> '<rect x="5" y="2.5" width="14" height="19" rx="2.5"/><rect x="8" y="5.5" width="8" height="5" rx="1"/><circle cx="12" cy="15.5" r="2.6"/><path d="M12 15.5l1.6-1.6"/>',
            'iron'      => '<path d="M3 21l5-5"/><path d="M8 16l1.5-1.5 2.5 2.5L10.5 18.5z"/><path d="M11 14l7-7a2.5 2.5 0 0 1 3.5 3.5l-7 7"/>',
            'mouse'     => '<rect x="6" y="3" width="12" height="18" rx="6"/><path d="M12 7v3"/>',
            'keyboard'  => '<rect x="2" y="6" width="20" height="12" rx="2"/><path d="M6 10h.01M10 10h.01M14 10h.01M18 10h.01M7 14h10"/>',
            'usb'       => '<rect x="7" y="8" width="10" height="13" rx="2"/><path d="M9 8V3h6v5M11 5.5h.01M13 5.5h.01"/>',
            'battery'   => '<rect x="3" y="7" width="16" height="10" rx="2"/><path d="M21 10.5v3M11.6 9l-2.2 3h3.2l-2.2 3"/>',
            'chip'      => '<rect x="6" y="6" width="12" height="12" rx="1.5"/><rect x="9.5" y="9.5" width="5" height="5" rx=".5"/><path d="M9 3v3M12 3v3M15 3v3M9 18v3M12 18v3M15 18v3M3 9h3M3 12h3M3 15h3M18 9h3M18 12h3M18 15h3"/>',
        ];
    }

    /** Devuelve el SVG del ícono pedido (o el chip genérico). */
    function tl_icon(string $name, string $class = 'icon'): string {
        $paths = tl_icon_paths();
        $body = $paths[$name] ?? $paths['chip'];
        return '<svg class="' . htmlspecialchars($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
    }

    /** Categorías visibles en los chips del catálogo, en orden. */
    function tl_categorias(): array {
        return [
            'audio'          => 'Audio',
            'energia'        => 'Cables y energía',
            'desarrollo'     => 'Desarrollo',
            'herramientas'   => 'Herramientas',
            'perifericos'    => 'Periféricos',
            'almacenamiento' => 'Almacenamiento',
            'otros'          => 'Otros',
        ];
    }

    /**
     * Deduce ícono y categoría a partir de palabras del nombre.
     * El orden importa: "Cable USB-C" debe caer en cable antes que en memoria/usb.
     */
    function tl_producto_tipo(string $nombre): array {
        $n = mb_strtolower($nombre, 'UTF-8');
        $n = strtr($n, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        $reglas = [
            ['power bank', 'battery',    'energia'],
            ['powerbank',  'battery',    'energia'],
            ['bateria',    'battery',    'energia'],
            ['cable',      'cable',      'energia'],
            ['cargador',   'charger',    'energia'],
            ['audifono',   'headphones', 'audio'],
            ['auricular',  'headphones', 'audio'],
            ['bocina',     'speaker',    'audio'],
            ['parlante',   'speaker',    'audio'],
            ['arduino',    'board',      'desarrollo'],
            ['placa',      'board',      'desarrollo'],
            ['resistencia','resistor',   'desarrollo'],
            ['multimetro', 'multimeter', 'herramientas'],
            ['cautin',     'iron',       'herramientas'],
            ['soldador',   'iron',       'herramientas'],
            ['mouse',      'mouse',      'perifericos'],
            ['raton',      'mouse',      'perifericos'],
            ['teclado',    'keyboard',   'perifericos'],
            ['memoria',    'usb',        'almacenamiento'],
            ['usb',        'usb',        'almacenamiento'],
        ];

        foreach ($reglas as [$palabra, $icono, $cat]) {
            if (str_contains($n, $palabra)) {
                return ['icon' => $icono, 'cat' => $cat, 'label' => tl_categorias()[$cat]];
            }
        }
        return ['icon' => 'chip', 'cat' => 'otros', 'label' => tl_categorias()['otros']];
    }
}
