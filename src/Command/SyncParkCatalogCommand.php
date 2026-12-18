<?php
namespace App\Command;

use App\Entity\Attraction;
use App\Entity\Zone;
use App\Repository\AttractionRepository;
use App\Repository\ZoneRepository;
use App\Service\ParkCatalog;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'solaris:catalog:sync', description: 'Initialize the four public worlds without deleting existing records')]
final class SyncParkCatalogCommand extends Command
{
    public function __construct(private EntityManagerInterface $em, private ZoneRepository $zones, private AttractionRepository $attractions) { parent::__construct(); }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Apply additions to the database');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apply = $input->getOption('apply');
        $colors = ['olympe'=>'#D49C3A','poseidon'=>'#165E9E','hades'=>'#BE5A38','apollon'=>'#758F3F'];
        foreach (ParkCatalog::defaults() as $world) {
            $zone = $this->zones->findOneBy(['nom'=>$world['title']]);
            if (!$zone) {
                $output->writeln('Créer la zone : '.$world['title']);
                $zone = (new Zone())->setNom($world['title'])->setDescriptionEnfant($world['text'])->setDescriptionAdulte($world['text'])->setCouleurTheme($colors[$world['id']]);
                if ($apply) $this->em->persist($zone);
            }
            foreach ($world['items'] as $item) {
                $record = $this->attractions->findOneBy(['publicSlug'=>$item['id']]);
                if ($record) continue;
                $record = null;
                if ($zone->getId()) $record = $this->attractions->findOneBy(['nom'=>$item['title'], 'zone'=>$zone]);
                if ($record) {
                    $output->writeln('Associer : '.$item['title']);
                    if ($apply) $record->setPublicSlug($item['id']);
                    continue;
                }
                $output->writeln('Créer : '.$item['title']);
                if ($apply) {
                    $record = (new Attraction())->setNom($item['title'])->setPublicSlug($item['id'])->setZone($zone)
                        ->setDescriptionEnfant($item['text'])->setDescriptionAdulte($item['adultText'])
                        ->setTailleMin($item['height'] ?? 0)->setTempsAttente($item['wait'] ?? null)->setNiveauSensations(ParkCatalog::TYPES[$item['type']]);
                    $this->em->persist($record);
                }
            }
        }
        if ($apply) $this->em->flush();
        $output->writeln($apply ? 'Catalogue initialisé. Les anciens enregistrements sont conservés.' : 'Aperçu uniquement. Relancez avec --apply pour enregistrer.');
        return Command::SUCCESS;
    }
}
