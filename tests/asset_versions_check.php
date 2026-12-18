<?php

// Vérifier que l'optimisation ne détruit pas la transparence des illustrations.
$public = dirname(__DIR__).'/public';
$webps = ['hero-solaris', 'vol-pegase-experience', 'odyssee-nil', 'bouees-neptune', 'olympe-adulte', 'poseidon-adulte', 'hades-adulte', 'apollon-adulte', 'enfant/pegase-accueil', 'enfant/panorama-parc'];
$opaqueCount = 0;
$alphaCount = 0;

foreach ($webps as $name) {
    $webp = $public.'/images/'.$name.'.webp';
    $avif = $public.'/images/'.$name.'.avif';
    $w = getimagesize($webp);
    $header = file_get_contents($webp, false, null, 0, 25);
    if (!$w || $header === false || strlen($header) < 25 || substr($header, 0, 4) !== 'RIFF' || substr($header, 8, 4) !== 'WEBP') {
        throw new RuntimeException('WebP invalide : '.$name);
    }

    // VP8X signale le canal alpha dans ses indicateurs ; VP8L le signale
    // dans son en-tête de dimensions. Un WebP VP8 simple est opaque.
    $chunk = substr($header, 12, 4);
    $hasAlpha = ($chunk === 'VP8X' && (ord($header[20]) & 0x10) !== 0)
        || ($chunk === 'VP8L' && (ord($header[24]) & 0x10) !== 0);

    if ($hasAlpha) {
        // Les exports AVIF actuels ne garantissent pas la conservation de l'alpha.
        if (is_file($avif)) {
            throw new RuntimeException('Conserver le WebP transparent : '.$name);
        }
        ++$alphaCount;
        continue;
    }

    $a = is_file($avif) ? getimagesize($avif) : false;
    if (!$a || $w[0] !== $a[0] || $w[1] !== $a[1] || filesize($avif) >= filesize($webp)) {
        throw new RuntimeException('AVIF invalide ou non optimisé : '.$name);
    }
    ++$opaqueCount;
}

echo "OK : $opaqueCount AVIF opaques plus légers, $alphaCount WebP avec transparence préservée.\n";
