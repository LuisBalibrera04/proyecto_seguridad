/* TechStore SV · aplica el tema guardado antes de pintar la página.
   Se carga en <head>, sin defer y antes del CSS, para evitar el destello del tema.
   Solo lee localStorage y fija data-theme en <html>; no toca el DOM de otra forma. */
(function () {
    'use strict';
    try {
        var tema = window.localStorage.getItem('tl-theme');
        if (tema === 'light' || tema === 'dark') {
            document.documentElement.dataset.theme = tema;
        }
    } catch (e) {
        /* Almacenamiento bloqueado: se usa prefers-color-scheme. */
    }
}());
