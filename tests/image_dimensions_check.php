<?php

require dirname(__DIR__).'/vendor/autoload.php';

use App\Twig\ImageExtension;

$extension = new ImageExtension(dirname(__DIR__));
$cases = [
    'images/hero-solaris.webp' => ['width' => 1920, 'height' => 1074],
    '/images/vol-pegase-experience.webp' => ['width' => 1440, 'height' => 900],
    'images/nonexistent.webp' => null,
    'images/../index.php' => null,
    'https://example.com/image.webp' => null,
    null => null,
];

foreach ($cases as $path => $expected) {
    $actual = $extension->dimensions($path === '' ? null : $path);
    if ($actual !== $expected) {
        throw new RuntimeException('Unexpected image dimensions for '.($path ?: 'null').': '.json_encode($actual));
    }
}

echo "OK: local image dimensions and invalid paths.\n";
