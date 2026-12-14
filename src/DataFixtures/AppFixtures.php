<?php

namespace App\DataFixtures;

use App\Entity\Attraction;
use App\Entity\Creneau;
use App\Entity\Product;
use App\Entity\User;
use App\Entity\Zone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $admin = new User();
        $admin->setEmail('admin@solaris.fr');
        $admin->setNom('Apollon');
        $admin->setPrenom('Admin');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $client = new User();
        $client->setEmail('maxence@solaris.fr');
        $client->setNom('Dupont');
        $client->setPrenom('Maxence');
        $client->setRoles(['ROLE_USER']);
        $client->setPassword($this->hasher->hashPassword($client, 'client123'));
        $manager->persist($client);

        $olympe = new Zone();
        $olympe->setNom("Le Sanctuaire d'Apollon");
        $olympe->setDescriptionEnfant("Suis Râyon au milieu des grands temples dorés et réussis tes premières épreuves de jeune héros.");
        $olympe->setDescriptionAdulte("La place centrale du parc avec ses grands temples de marbre, ses spectacles et ses attractions pour toute la famille.");
        $olympe->setCouleurTheme('#D49C3A');
        $manager->persist($olympe);

        $poseidon = new Zone();
        $poseidon->setNom("Les Côtes de Poséidon");
        $poseidon->setDescriptionEnfant("Monte à bord d'un navire grec et affronte les vagues géantes du dieu des océans.");
        $poseidon->setDescriptionAdulte("Le quartier aquatique du parc avec ses parcours sur l'eau, ses cascades et ses décors de port antique.");
        $poseidon->setCouleurTheme('#165E9E');
        $manager->persist($poseidon);

        $titans = new Zone();
        $titans->setNom("L'Arène des Titans");
        $titans->setDescriptionEnfant("Le coin des plus courageux ! Viens défier les géants de pierre et de feu.");
        $titans->setDescriptionAdulte("La zone à sensations fortes avec nos plus grands coasters, des loopings et de la vitesse dans un décor volcanique.");
        $titans->setCouleurTheme('#BE5A38');
        $manager->persist($titans);

        $attractionsData = [
            [
                'nom' => "Le Char d'Hélios",
                'enfant' => "Prends les rênes des chevaux de feu et survole l'Olympe à toute vitesse !",
                'adulte' => "Montagne russe familiale à 55 km/h (hauteur 18 m). Accessible dès 6 ans.",
                'taille' => 110,
                'sensations' => "Familial",
                'attente' => 15,
                'zone' => $olympe,
            ],
            [
                'nom' => "Le Labyrinthe du Minotaure",
                'enfant' => "Retrouve les 3 symboles du soleil cachés dans les couloirs sans te faire attraper par le gardien.",
                'adulte' => "Parcours à pied ombragé avec énigmes, idéal avec de jeunes enfants (environ 15 min).",
                'taille' => 90,
                'sensations' => "Découverte",
                'attente' => 5,
                'zone' => $olympe,
            ],
            [
                'nom' => "La Fureur de Poséidon",
                'enfant' => "Affronte les vagues du dieu des mers sur ton bateau antique. Attention, ça mouille !",
                'adulte' => "Parcours aquatique avec une descente finale de 22 mètres à 70 km/h.",
                'taille' => 120,
                'sensations' => "Modéré",
                'attente' => 25,
                'zone' => $poseidon,
            ],
            [
                'nom' => "Le Sillage de l'Hydre",
                'enfant' => "Glisse sur le dos du serpent géant au milieu des cascades et des fontaines.",
                'adulte' => "Descente en bouées tournoyantes sur rivière rapide, accessible à toute la famille.",
                'taille' => 100,
                'sensations' => "Familial",
                'attente' => 20,
                'zone' => $poseidon,
            ],
            [
                'nom' => "Le Défi de Kronos",
                'enfant' => "Seuls les plus grands guerriers osent affronter le roi des Titans !",
                'adulte' => "Grand huit à sensations fortes : 105 km/h, 4 inversions et 42 m de haut. Coupe-file disponible.",
                'taille' => 140,
                'sensations' => "Sensations fortes",
                'attente' => 45,
                'zone' => $titans,
            ],
            [
                'nom' => "La Forge d'Héphaïstos",
                'enfant' => "Entre dans le volcan du dieu forgeron et ressens la chaleur des flammes.",
                'adulte' => "Tour de chute libre en intérieur de 35 m avec effets de feu et fumée.",
                'taille' => 130,
                'sensations' => "Sensations fortes",
                'attente' => 30,
                'zone' => $titans,
            ],
        ];

        foreach ($attractionsData as $data) {
            $attraction = new Attraction();
            $attraction->setNom($data['nom']);
            $attraction->setDescriptionEnfant($data['enfant']);
            $attraction->setDescriptionAdulte($data['adulte']);
            $attraction->setTailleMin($data['taille']);
            $attraction->setNiveauSensations($data['sensations']);
            $attraction->setTempsAttente($data['attente']);
            $attraction->setZone($data['zone']);
            $manager->persist($attraction);
        }

        $productsData = [
            ['Billet Journée Enfant (4-11 ans)', 'Accès à tout le parc et au carnet de jeu de Râyon.', 29.00, 'billet', 'enfant', 500],
            ['Billet Journée Adulte (12 ans et +)', 'Accès illimité aux attractions et aux spectacles du parc.', 39.00, 'billet', 'adulte', 500],
            ['Pass Famille (2 Adultes + 2 Enfants)', 'Entrée journée pour 4 personnes avec 2 accès rapides inclus.', 119.00, 'pass', 'tous', 200],
            ['Option Coupe-File Hélios', 'Accès prioritaire sur les attractions à sensations fortes.', 25.00, 'pass', 'adulte', 100],
            ['Peluche Râyon (25 cm)', 'La mascotte du parc en peluche.', 18.50, 'boutique', 'enfant', 80],
            ['Bouclier d’Athéna en bois', 'Bouclier décoré pour les apprentis héros.', 24.00, 'boutique', 'enfant', 50],
            ['Gourde Isotherme Solaris', 'Gourde en inox noir et doré (500 ml).', 22.00, 'boutique', 'adulte', 60],
            ['Sweat à capuche Solaris', 'Sweat bleu nuit avec logo doré brodé.', 49.00, 'boutique', 'adulte', 40],
        ];

        foreach ($productsData as [$nom, $desc, $prix, $cat, $cible, $stock]) {
            $product = new Product();
            $product->setNom($nom);
            $product->setDescription($desc);
            $product->setPrix($prix);
            $product->setCategorie($cat);
            $product->setCible($cible);
            $product->setStock($stock);
            $manager->persist($product);
        }

        $creneauxData = [
            [
                'titre' => "Le Grand Spectacle de l'Olympe",
                'desc' => "Spectacle pyrotechnique et équestre dans l'arène centrale. Places limitées.",
                'date' => new \DateTimeImmutable('+7 days 15:00'),
                'cap' => 40,
                'maxEnfants' => 3,
                'prixAdulte' => 15.00,
                'prixEnfant' => 9.00,
            ],
            [
                'titre' => "Atelier Apprenti Héros avec Râyon",
                'desc' => "Initiation au tir à l'arc antique et fabrication d'un bouclier solaire pour les enfants.",
                'date' => new \DateTimeImmutable('+7 days 11:00'),
                'cap' => 15,
                'maxEnfants' => 4,
                'prixAdulte' => 5.00,
                'prixEnfant' => 12.00,
            ],
            [
                'titre' => "Visite Nocturne du Temple d'Apollon",
                'desc' => "Accès privilégié de nuit avec illumination des colonnes et accès coupe-file au Char d'Hélios.",
                'date' => new \DateTimeImmutable('+8 days 21:30'),
                'cap' => 20,
                'maxEnfants' => 2,
                'prixAdulte' => 22.00,
                'prixEnfant' => 14.00,
            ],
        ];

        foreach ($creneauxData as $c) {
            $creneau = new Creneau();
            $creneau->setTitre($c['titre']);
            $creneau->setDescription($c['desc']);
            $creneau->setDateHeure($c['date']);
            $creneau->setCapaciteMax($c['cap']);
            $creneau->setPlacesRestantes($c['cap']);
            $creneau->setMaxEnfantsParAdulte($c['maxEnfants']);
            $creneau->setPrixAdulte($c['prixAdulte']);
            $creneau->setPrixEnfant($c['prixEnfant']);
            $manager->persist($creneau);
        }

        $manager->flush();
    }
}
