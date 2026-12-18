<?php

// Vérifier les fichiers AVIF livrés sans dépendre de la base ni du noyau Symfony.
$public = dirname(__DIR__).'/public';
$webps = ['hero-solaris', 'vol-pegase-experience', 'odyssee-nil', 'bouees-neptune', 'olympe-adulte', 'poseidon-adulte', 'hades-adulte', 'apollon-adulte', 'enfant/pegase-accueil', 'enfant/panorama-parc'];
foreach ($webps as $name) {
    $webp = $public.'/images/'.$name.'.webp';
    $avif = $public.'/images/'.$name.'.avif';
    $w = getimagesize($webp);
    $a = getimagesize($avif);
    if (!$w || !$a || $w[0] !== $a[0] || $w[1] !== $a[1] || filesize($avif) >= filesize($webp)) {
        throw new RuntimeException('AVIF invalide ou non optimisé : '.$name);
    }
}
echo "OK : 10 AVIF plus légers, mêmes dimensions, repli WebP conservé.\n";
