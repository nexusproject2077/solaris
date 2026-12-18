<?php
namespace App\Service;

use App\Repository\AttractionRepository;

final class ParkCatalog
{
    private const WORLDS = [
        ['id' => 'olympe', 'numero' => '01', 'label' => 'Royaume des dieux', 'title' => 'L’Olympe', 'text' => 'Des nuages à défier et des temples de dieux à découvrir.', 'image' => 'olympe.webp', 'items' => [['id' => 'foudre', 'title' => 'La Foudre de Zeus', 'type' => 'fort', 'icon' => 'bolt', 'height' => 140, 'text' => 'Un grand coaster lancé à travers les temples, entre virages serrés et descentes vertigineuses.'], ['id' => 'hermes', 'title' => 'Les Ailes d’Hermès', 'type' => 'famille', 'icon' => 'wing', 'text' => 'Des chaises volantes autour du pilier du dieu messager.'], ['id' => 'legendes', 'title' => 'Les Légendes de l’Olympe', 'type' => 'spectacle', 'icon' => 'sun', 'text' => 'Les dieux grecs prennent vie dans un spectacle de costumes et de lumières.'], ['id'=>'vol-pegase','title'=>'Le vol de Pégase','type'=>'fort','icon'=>'pegasus','text'=>'Survole les temples grecs à bord d’un char ailé.']]],
        ['id' => 'poseidon', 'numero' => '02', 'label' => 'Océans et monde marin', 'title' => 'Le Royaume de Poséidon', 'text' => 'Un monde de vagues, de cascades et d’aventures aquatiques.', 'image' => 'poseidon.webp', 'items' => [['id' => 'colere', 'title' => 'La Colère de Poséidon', 'type' => 'eau', 'icon' => 'trident', 'height' => 120, 'text' => 'De grands toboggans aquatiques, leurs virages et leurs bassins.'], ['id' => 'cascades', 'title' => 'Les Cascades de l’Olympe', 'type' => 'eau', 'icon' => 'waves', 'text' => 'Une rivière sauvage à travers rapides et cascades.'], ['id' => 'amphitrite', 'title' => 'Le Bassin d’Amphitrite', 'type' => 'eau', 'icon' => 'pool', 'text' => 'Une pause rafraîchissante en famille dans le bassin de la déesse de la mer.'], ['id' => 'nymphes', 'title' => 'Le Voyage des Nymphes', 'type' => 'eau', 'icon' => 'ring', 'text' => 'Des grottes et des cascades à traverser à bord d’une bouée.'], ['id'=>'odyssee-nil','title'=>'L’Odyssée du Nil','type'=>'famille','icon'=>'waves','text'=>'Embarque sur le fleuve sacré et découvre les temples de Râ.'], ['id'=>'bouees-neptune','title'=>'Les Bouées de Neptune','type'=>'eau','icon'=>'ring','text'=>'Suis le courant en bouée, entre cascades et vestiges romains.']]],
        ['id' => 'hades', 'numero' => '03', 'label' => 'Monde souterrain', 'title' => 'Les Enfers d’Hadès', 'text' => 'Des grottes mystérieuses à explorer dans le royaume souterrain.', 'image' => 'hades.webp', 'items' => [['id' => 'jugement', 'title' => 'Le Jugement d’Hadès', 'type' => 'fort', 'icon' => 'tower', 'height' => 130, 'text' => 'Une ascension suivie d’une descente dans les profondeurs des Enfers.'], ['id' => 'minotaure', 'title' => 'Le Labyrinthe du Minotaure', 'type' => 'famille', 'icon' => 'maze', 'text' => 'Un labyrinthe rempli de pièges et de surprises.'], ['id' => 'odyssee', 'title' => 'L’Odyssée des Dieux', 'type' => 'famille', 'icon' => 'star', 'text' => 'Une aventure mythologique en 4D, entre projections, mouvements et effets de vent.']]],
        ['id' => 'apollon', 'numero' => '04', 'label' => 'Beauté et harmonie', 'title' => 'Les Jardins d’Apollon', 'text' => 'Des aventures en famille et sous le soleil.', 'image' => 'apollon.webp', 'items' => [['id' => 'express', 'title' => 'L’Express de l’Olympe', 'type' => 'famille', 'icon' => 'train', 'text' => 'Un petit train à travers les paysages du parc.'], ['id' => 'helios', 'title' => 'Le Char d’Hélios', 'type' => 'famille', 'icon' => 'sun', 'text' => 'Les quatre mondes à admirer depuis la grande roue solaire.'], ['id' => 'centaures', 'title' => 'Les Apprentis Centaures', 'type' => 'famille', 'icon' => 'wing', 'text' => 'De petites montagnes russes à travers une forêt mythologique.'], ['id' => 'carrousel', 'title' => 'Le Carrousel de Pégase', 'type' => 'famille', 'icon' => 'pegasus', 'text' => 'Des chevaux ailés pour prendre part aux légendes grecques.']]],
    ];
    public const TYPES = ['fort' => 'Sensations fortes', 'famille' => 'Familial', 'eau' => 'Aquatique', 'spectacle' => 'Spectacle'];

    public function __construct(private AttractionRepository $attractions, private \App\Repository\ZoneRepository $zones) {}

    public static function defaults(): array
    {
        $worlds = self::WORLDS;
        $descriptions = ['foudre' => 'Un grand coaster lancé à travers les temples, entre virages serrés et descentes vertigineuses.', 'hermes' => 'Des chaises volantes autour du pilier du dieu messager.', 'legendes' => 'Un spectacle vivant de costumes, de lumières et d’effets scéniques inspiré des dieux grecs.', 'vol-pegase' => 'Survolez les temples grecs à bord d’un char ailé.', 'colere' => 'De grands toboggans aquatiques, entre virages et bassins.', 'cascades' => 'Une rivière sauvage à travers les rapides et les cascades.', 'amphitrite' => 'Un bassin à découvrir en famille, inspiré de la déesse de la mer.', 'nymphes' => 'Un parcours en bouée à travers les grottes et les cascades.', 'odyssee-nil' => 'Embarquez sur le fleuve sacré et traversez les portes des temples de Râ.', 'bouees-neptune' => 'Suivez le courant en bouées, entre cascades et vestiges romains.', 'jugement' => 'Une tour de chute qui vous propulse en hauteur avant de vous précipiter vers les Enfers.', 'minotaure' => 'Un labyrinthe rempli d’énigmes et de surprises.', 'odyssee' => 'Une aventure mythologique en 4D mêlant projections, mouvements et effets de vent.', 'express' => 'Un petit train à travers les paysages du parc.', 'helios' => 'Une grande roue solaire offrant un panorama sur les quatre mondes.', 'centaures' => 'De petites montagnes russes à travers une forêt mythologique.', 'carrousel' => 'Un carrousel de chevaux ailés inspiré des légendes grecques.'];
        $worldAlternatives = ['olympe' => 'Temples antiques et colonnes monumentales du royaume de l’Olympe', 'poseidon' => 'Bassins, cascades et temples du royaume aquatique de Poséidon', 'hades' => 'Roches et grottes du royaume souterrain d’Hadès, éclairées de flammes', 'apollon' => 'Jardins, statues et colonnades des Jardins d’Apollon'];
        foreach ($worlds as &$world) {
            $world['image_alt'] = $worldAlternatives[$world['id']];
            foreach ($world['items'] as &$item) {
                $facts = ExperienceFacts::forRide($item['id']);
                $item['adultText'] = $facts['adult'] ?? $descriptions[$item['id']] ?? $item['text'];
                if ($facts) {
                    $item['text'] = $facts['child'];
                    $item['height'] = $facts['height'];
                    $item['wait'] = $facts['wait'];
                    $item['supplementCents'] = 0;
                }
            }
            unset($item);
        }
        unset($world);
        return $worlds;
    }

    public function worlds(): array
    {
        $worlds = self::defaults();
        $indices = [];
        $defaults = [];
        $zoneIds = [];
        foreach ($worlds as $i => $world) {
            $indices[$this->normalize($world['title'])] = $i;
            foreach ($world['items'] as $item) $defaults[$item['id']] = $item;
        }
        foreach ($this->zones->findAll() as $zone) {
            $name = $this->normalize($zone->getNom() ?? '');
            if (isset($indices[$name])) $zoneIds[$zone->getId()] = $indices[$name];
        }
        // Si les quatre zones ne sont pas initialisées, conserver les fiches de secours.
        // On réutilise néanmoins les données Doctrine des attractions déjà associées.
        $complete = count(array_unique($zoneIds)) === count($worlds);
        if ($complete) {
            foreach ($worlds as &$world) $world['items'] = [];
            unset($world);
        }

        foreach ($this->attractions->findBy([], ['id' => 'ASC']) as $record) {
            $zoneId = $record->getZone()?->getId();
            if (!isset($zoneIds[$zoneId])) continue;
            $slug = $record->getPublicSlug() ?: 'db-'.$record->getId();
            $default = $defaults[$slug] ?? [];
            $level = $this->normalize($record->getNiveauSensations() ?? '');
            $type = match ($level) {
                'sensations fortes', 'fort' => 'fort',
                'aquatique', 'eau' => 'eau',
                'spectacle' => 'spectacle',
                default => 'famille',
            };
            $item = [
                'id' => $slug, 'title' => $record->getNom(),
                'type' => $type, 'icon' => $default['icon'] ?? 'star',
                'text' => $record->getDescriptionEnfant(), 'adultText' => $record->getDescriptionAdulte(),
                'wait' => $record->getTempsAttente() ?? $default['wait'] ?? null, 'photo' => $record->getImage(),
                'supplementCents' => $record->getSupplementCents(),
            ];
            if ($record->getTailleMin() > 0) {
                $item['height'] = $record->getTailleMin();
            } elseif (isset($default['height'])) {
                $item['height'] = $default['height'];
            }
            if (!$complete) {
                foreach ($worlds as &$world) {
                    $world['items'] = array_values(array_filter($world['items'], static fn(array $existing): bool => $existing['id'] !== $slug));
                }
                unset($world);
            }
            $worlds[$zoneIds[$zoneId]]['items'][] = $item;
        }
        $order = array_flip(array_keys($defaults));
        foreach ($worlds as &$world) {
            usort($world['items'], static fn($a,$b) => ($order[$a['id']] ?? PHP_INT_MAX) <=> ($order[$b['id']] ?? PHP_INT_MAX));
        }
        unset($world);
        return $worlds;
    }

    public function items(): array
    {
        $items = [];
        foreach ($this->worlds() as $world) {
            foreach ($world['items'] as $item) {
                $items[$item['id']] = $item + ['world' => $world['title'], 'worldId' => $world['id']];
            }
        }
        return $items;
    }

    private function normalize(string $name): string
    {
        return mb_strtolower(str_replace('’', "'", trim($name)));
    }
}
