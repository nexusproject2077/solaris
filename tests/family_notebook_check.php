<?php
require_once __DIR__.'/../src/Service/FamilyNotebook.php';
require_once __DIR__.'/../src/Service/ParkCatalog.php';

use App\Service\FamilyNotebook;
use App\Service\ParkCatalog;

$items = [];
foreach (ParkCatalog::defaults() as $world) {
    foreach ($world['items'] as $item) {
        if (isset($items[$item['id']])) throw new RuntimeException('Duplicate attraction id');
        $items[$item['id']] = $item;
    }
}
$state = ['profiles'=>[
    'first'=>['name'=>'Petit Zeus','height'=>145,'favorites'=>['foudre','colere','helios']],
    'second'=>['name'=>'Petite Athéna','height'=>125,'favorites'=>['colere','jugement','helios']],
]];
$summary = FamilyNotebook::summarize($state,$items);
$checks = [
    count(ParkCatalog::defaults()) === 4,
    count($items) === 17,
    $summary['foudre']['status'] === 'blocked',
    $summary['colere']['status'] === 'ok' && $summary['colere']['common'],
    $summary['jugement']['status'] === 'blocked',
    $summary['helios']['status'] === 'unknown' && $summary['helios']['common'],
    FamilyNotebook::summarize(['profiles'=>[]],$items) === [],
    !isset($summary['minotaure']),
];
foreach ($checks as $i=>$ok) {
    if (!$ok) throw new RuntimeException('Family check '.($i+1).' failed');
}
echo count($checks)." family checks passed.\n";
