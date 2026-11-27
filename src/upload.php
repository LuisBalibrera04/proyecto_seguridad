<?php
// src/upload.php
// Subida segura de imágenes de productos

const IMAGEN_MAX_BYTES = 2 * 1024 * 1024; // 2 MB

/**
 * Valida y guarda la imagen subida de un producto.
 * Devuelve el nombre del archivo guardado, o null si no se subió ninguno.
 * Lanza RuntimeException con un mensaje apto para mostrar al usuario.
 */
function guardar_imagen_producto(array $file): string|null {
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (!is_int($error)) {
        throw new RuntimeException("Solo se permite subir una imagen.");
    }

    if ($error !== UPLOAD_ERR_OK) {
        switch ($error) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException("La imagen supera el tamaño máximo permitido de 2 MB.");
            case UPLOAD_ERR_PARTIAL:
                throw new RuntimeException("La imagen se subió de forma incompleta. Inténtalo de nuevo.");
            default:
                error_log("Error de subida de imagen, código: " . $error);
                throw new RuntimeException("No se pudo subir la imagen por un error del servidor.");
        }
    }

    $tmp = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        throw new RuntimeException("El archivo recibido no es válido.");
    }

    if (filesize($tmp) > IMAGEN_MAX_BYTES) {
        throw new RuntimeException("La imagen supera el tamaño máximo permitido de 2 MB.");
    }

    // Tipo real según el contenido del archivo, no según el nombre ni el Content-Type del cliente
    $permitidos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    if (!isset($permitidos[$mime])) {
        throw new RuntimeException("Formato no permitido. Solo se aceptan imágenes JPG, PNG o WEBP.");
    }

    // Verificar estructura y dimensiones reales de la imagen (evita archivos truncados y bombas de píxeles)
    $dimensiones = @getimagesize($tmp);
    if ($dimensiones === false || $dimensiones[0] < 1 || $dimensiones[1] < 1) {
        throw new RuntimeException("El archivo subido no es una imagen válida.");
    }
    if ($dimensiones[0] > 4096 || $dimensiones[1] > 4096) {
        throw new RuntimeException("Las dimensiones de la imagen no pueden superar 4096 × 4096 píxeles.");
    }

    // Nombre aleatorio: se descarta por completo el nombre original
    $nombre = bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
    $destino = __DIR__ . '/../public/uploads/' . $nombre;

    if (!move_uploaded_file($tmp, $destino)) {
        error_log("No se pudo mover la imagen subida a " . $destino);
        throw new RuntimeException("No se pudo guardar la imagen en el servidor.");
    }

    return $nombre;
}
