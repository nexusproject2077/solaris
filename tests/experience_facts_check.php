<?php

require dirname(__DIR__).'/vendor/autoload.php';

use App\Entity\Attraction;
use App\Service\ExperienceFacts;
use App\Service\ParkCatalog;

// Les seuils de la maquette doivent être les mêmes dans les fiches et le filtre.
$expected = ['vol-pegase' => [120,35,3,5], 'odyssee-nil' => [100,15,8,2], 'bouees-neptune' => [110,25,5,3]];
$catalog = [];
foreach (ParkCatalog::defaults() as $world) {
    if (empty($world['image_alt'])) {
        throw new RuntimeException('Alternative de monde manquante.');
    }
    foreach ($world['items'] as $item) {
        $catalog[$item['id']] = $item;
    }
}
foreach ($expected as $id => $facts) {
    $guide = ExperienceFacts::forRide($id);
    if ([$guide['height'], $guide['wait'], $guide['duration'], $guide['intensity']] !== $facts) {
        throw new RuntimeException('Fiche inattendue : '.$id);
    }
    if ($catalog[$id]['height'] !== $guide['height'] || $catalog[$id]['wait'] !== $guide['wait']) {
        throw new RuntimeException('Filtre incohérent : '.$id);
    }
}
$attraction = new Attraction();
if ($attraction->getSupplementCents() !== 0 || $attraction->setSupplementCents(250)->getSupplementCents() !== 250) {
    throw new RuntimeException('Le supplément doit être conservé en centimes.');
}
echo "OK : fiches, catalogue, alternatives des mondes et tarif en centimes.\n";
