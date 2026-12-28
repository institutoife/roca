<?php

// Optimización reproducible de las fotografías descargadas; no accede a la BD.
$root = dirname(__DIR__);
$directory = $root.'/public/images/home';
$archive = $root.'/storage/app/home-redesign-sources';
$manifest = json_decode(file_get_contents($directory.'/credits.json'), true, flags: JSON_THROW_ON_ERROR);
if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
    throw new RuntimeException('Se requiere PHP GD con soporte WebP.');
}
if (! is_dir($archive)) {
    mkdir($archive, 0775, true);
}

function savePhoto(GdImage $source, string $path, int $width, int $height): void
{
    $originalWidth = imagesx($source);
    $originalHeight = imagesy($source);
    $ratio = $width / $height;
    $cropWidth = min($originalWidth, (int) round($originalHeight * $ratio));
    $cropHeight = min($originalHeight, (int) round($originalWidth / $ratio));
    $output = imagecreatetruecolor($width, $height);
    imagecopyresampled($output, $source, 0, 0,
        (int) (($originalWidth - $cropWidth) / 2), (int) (($originalHeight - $cropHeight) / 2),
        $width, $height, $cropWidth, $cropHeight);
    if (! imagewebp($output, $path, 79)) {
        throw new RuntimeException('No se pudo guardar '.$path);
    }
    imagedestroy($output);
}

foreach ($manifest['photos'] as $photo) {
    $name = $photo['name'];
    $sourcePath = $directory.'/'.$name.'-source.jpg';
    if (! is_file($sourcePath)) {
        $sourcePath = $archive.'/'.$name.'-source.jpg';
    }
    $source = imagecreatefromjpeg($sourcePath);
    if (! $source) {
        throw new RuntimeException('Fotografía no válida: '.$name);
    }
    savePhoto($source, $directory.'/'.$name.'.webp', $photo['width'], $photo['height']);
    savePhoto($source, $directory.'/'.$name.'-small.webp', 600, 400);
    if ($name === 'bienvenida-biblia') {
        savePhoto($source, $directory.'/presentacion-social.webp', 1200, 630);
    }
    imagedestroy($source);
    if (dirname($sourcePath) === $directory && ! is_file($archive.'/'.$name.'-source.jpg')) {
        rename($sourcePath, $archive.'/'.$name.'-source.jpg');
    }
    echo $name.': '.filesize($directory.'/'.$name.'.webp')." bytes\n";
}
