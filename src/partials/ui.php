<?php
// src/partials/ui.php
// Componentes SOLO de presentación (toasts, estados vacíos, código de barras, precio).
// Todo texto recibido se escapa con htmlspecialchars aquí dentro.

require_once __DIR__ . '/icons.php';

if (!function_exists('tl_toast')) {

    /** Mensaje tipo toast. $tipo: ok | error | info. Visible también sin JavaScript. */
    function tl_toast(string $tipo, string $msg): string {
        $mapa = [
            'ok'    => ['check', 'Listo', 'status'],
            'error' => ['alert', 'Atención', 'alert'],
            'info'  => ['info',  'Aviso',  'status'],
        ];
        [$icono, $titulo, $role] = $mapa[$tipo] ?? $mapa['info'];
        return '<div class="toast toast--' . htmlspecialchars($tipo) . '" role="' . $role . '" data-toast>'
            . tl_icon($icono, 'toast__icon')
            . '<div class="toast__body"><strong class="toast__title">' . htmlspecialchars($titulo) . '</strong>'
            . '<p class="toast__msg">' . htmlspecialchars($msg) . '</p></div>'
            . '</div>';
    }

    /** Estado vacío ilustrado, con enlace opcional. */
    function tl_empty(string $icono, string $titulo, string $texto, string $href = '', string $cta = ''): string {
        $html = '<div class="empty-state">'
            . '<div class="empty-state__art" aria-hidden="true">'
            . '<svg class="empty-state__ring" viewBox="0 0 120 120" fill="none">'
            . '<circle cx="60" cy="60" r="44" stroke="currentColor" stroke-opacity=".25" stroke-dasharray="4 7"/>'
            . '<path class="trace" d="M60 4v14M60 102v14M4 60h14M102 60h14M20 20l10 10M90 90l10 10M100 20L90 30M20 100l10-10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>'
            . '<circle cx="60" cy="4" r="3" fill="currentColor"/><circle cx="116" cy="60" r="3" fill="currentColor"/>'
            . '<circle cx="60" cy="116" r="3" fill="currentColor"/><circle cx="4" cy="60" r="3" fill="currentColor"/>'
            . '</svg>'
            . tl_icon($icono, 'empty-state__icon')
            . '</div>'
            . '<h2 class="empty-state__title">' . htmlspecialchars($titulo) . '</h2>'
            . '<p class="empty-state__text">' . htmlspecialchars($texto) . '</p>';
        if ($href !== '' && $cta !== '') {
            $html .= '<a class="btn btn-primary" href="' . htmlspecialchars($href) . '">' . htmlspecialchars($cta) . tl_icon('arrow', 'icon icon--sm') . '</a>';
        }
        return $html . '</div>';
    }

    /** Precio con entero y centavos separados para darle jerarquía visual. */
    function tl_price(float $valor, string $class = 'price'): string {
        [$entero, $dec] = explode('.', number_format($valor, 2));
        return '<span class="' . htmlspecialchars($class) . '"><span class="price__cur">$</span>'
            . '<span class="price__int">' . htmlspecialchars($entero) . '</span>'
            . '<span class="price__dec">.' . htmlspecialchars($dec) . '</span></span>';
    }

    /**
     * Código de barras DECORATIVO a partir de un número (no es un estándar real).
     * Solo usa enteros calculados aquí; no incluye texto del usuario.
     */
    function tl_barcode(int $numero): string {
        $patrones = [
            [3, 2, 1, 1], [2, 2, 2, 1], [2, 1, 2, 2], [1, 4, 1, 1], [1, 1, 3, 2],
            [1, 2, 3, 1], [1, 1, 1, 4], [1, 3, 1, 2], [1, 2, 1, 3], [3, 1, 1, 2],
        ];
        $digitos = str_pad((string) max(0, $numero), 10, '0', STR_PAD_LEFT);
        $x = 0;
        $rects = '';
        $barra = function (int $ancho) use (&$x, &$rects): void {
            $rects .= sprintf('<rect x="%d" y="0" width="%d" height="60"/>', $x, $ancho);
            $x += $ancho;
        };
        // Guardas de inicio
        $barra(1); $x += 1; $barra(1); $x += 1;
        foreach (str_split($digitos) as $i => $d) {
            [$b1, $e1, $b2, $e2] = $patrones[(int) $d];
            // Alterna el orden para que dígitos repetidos no se vean idénticos
            if ($i % 2 === 1) {
                [$b1, $b2] = [$b2, $b1];
            }
            $barra($b1); $x += $e1; $barra($b2); $x += $e2;
        }
        // Guardas de cierre
        $barra(1); $x += 1; $barra(1); $x += 1; $barra(1);
        return sprintf('<svg class="barcode" viewBox="0 0 %d 60" preserveAspectRatio="none" fill="currentColor" aria-hidden="true" focusable="false">%s</svg>', $x, $rects);
    }
}
