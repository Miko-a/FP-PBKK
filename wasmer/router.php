<?php

/*
 * Router untuk server bawaan PHP di Wasmer Edge (meniru mod_rewrite Apache).
 * Tanpa router, server bawaan PHP 8.3 langsung membalas 404 untuk URL berakhiran
 * file (mis. /storage/demo/foto.jpg) yang tidak ada di public/, sehingga route
 * Laravel yang menyajikan foto dari volume tidak pernah terpanggil.
 * Disalin ke /app/wasmer-router.php oleh wasmer/deploy.sh.
 */

$public = realpath(__DIR__.'/public');
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');

// File statis yang benar-benar ada di dalam public/ dilayani langsung oleh server.
$file = realpath($public.$uri);
if ($uri !== '/' && $file !== false && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && is_file($file)) {
    return false;
}

// Selain itu (termasuk path di luar public/) diteruskan ke Laravel.
$_SERVER['SCRIPT_FILENAME'] = $public.DIRECTORY_SEPARATOR.'index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require $public.DIRECTORY_SEPARATOR.'index.php';
