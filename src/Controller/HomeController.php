<?php

namespace App\Controller;

use App\Repository\AttractionRepository;
use App\Repository\ProductRepository;
use App\Repository\ZoneRepository;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    private const MOMENTS = [
        'pegase' => [
            'titre' => 'Le vol de Pégase',
            'description' => 'Survolez les temples grecs à bord d’un char ailé.',
            'zone' => 'L’Olympe',
            'type' => 'Attraction à sensations',
            'theme' => 'pegase',
            'image' => 'images/vol-pegase-experience.webp',
            'presentation' => 'Au-dessus des colonnes de l’Olympe, embarquez à bord d’un char ailé. Le ciel et les temples dessinent le parcours de cette aventure à sensations.',
            'lore' => 'Dans les récits grecs, Pégase est le cheval ailé de la mythologie. À Solaris, son vol devient la porte d’entrée vers le domaine de Zeus.',
            'kid_presentation' => 'Prends ton envol sur un char ailé au-dessus des temples de Zeus !',
            'kid_lore' => 'Pégase, cheval ailé des légendes grecques, guide les jeunes héros dans le ciel de l’Olympe.',
            'image_alt' => 'Un train de montagnes russes orné de chevaux ailés franchit une courbe entre les colonnes de l’Olympe',
            'ride_id' => 'vol-pegase',
        ],
        'nil' => [
            'titre' => 'L’Odyssée du Nil',
            'description' => 'Embarquez sur le fleuve sacré et traversez les portes des temples de Râ.',
            'zone' => 'Le Royaume de Poséidon',
            'type' => 'Attraction familiale',
            'theme' => 'nil',
            'image' => 'images/odyssee-nil.webp',
            'presentation' => 'Embarquez sur le fleuve sacré : au fil de l’eau, les palmiers laissent place aux statues monumentales et aux portes des temples. Une aventure à partager en famille.',
            'lore' => 'Dans le royaume de Poséidon, les eaux de la Méditerranée relient les mythes entre eux. Ce passage vers le Nil rend hommage à Râ et aux récits de l’Égypte antique.',
            'kid_presentation' => 'Embarque avec ta famille et découvre les temples et statues du Nil !',
            'kid_lore' => 'Les eaux de Poséidon ouvrent le passage vers l’Égypte et Râ, dieu du soleil.',
            'image_alt' => 'Une famille traverse le Nil à bord d’une embarcation dorée devant les temples égyptiens',
            'ride_id' => 'odyssee-nil',
        ],
        'neptune' => [
            'titre' => 'Les Bouées de Neptune',
            'description' => 'Suivez le courant en bouées, entre cascades et vestiges romains.',
            'zone' => 'Le Royaume de Poséidon',
            'type' => 'Attraction aquatique',
            'theme' => 'neptune',
            'image' => 'images/bouees-neptune.webp',
            'presentation' => 'Laissez-vous porter par le courant en bouée, entre rapides, cascades et vestiges antiques. Une parenthèse aquatique au cœur du royaume marin.',
            'lore' => 'Neptune, figure romaine des eaux, répond au Poséidon grec. Dans Solaris, leurs légendes se rencontrent au fil du même royaume marin.',
            'kid_presentation' => 'Monte dans une bouée et suis le courant entre les cascades et les ruines !',
            'kid_lore' => 'Neptune, figure romaine des eaux, rejoint les légendes de Poséidon dans le même royaume marin.',
            'image_alt' => 'Des visiteurs sur une grande bouée descendent les rapides au milieu des vestiges et cascades',
            'ride_id' => 'bouees-neptune',
        ],
    ];

    #[Route('/images/hero-solaris.png', name: 'app_legacy_hero', methods: ['GET', 'HEAD'])]
    public function legacyHero(): Response
    {
        return $this->redirect('/images/hero-solaris.webp', 301);
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request, ZoneRepository $zoneRepository, \App\Service\ParkCatalog $catalog): Response
    {
        $page = $this->page($request, 'home', 'Accueil');

        if ($page['mode'] === 'explorateur') {
            $worlds = $catalog->worlds();
            $featured = [];
            $ids = ['foudre','colere','jugement'];
            foreach ($worlds as &$world) {
                $world['attractions'] = array_column($world['items'], 'title');
                foreach ($world['items'] as $item) {
                    if (in_array($item['id'], $ids, true)) $featured[] = array_replace($item, ['id'=>$world['id'], 'image'=>$world['image'], 'type'=>\App\Service\ParkCatalog::TYPES[$item['type']]]);
                }
            }
            unset($world);
            $imageDirectory = $this->getParameter('kernel.project_dir').'/public/images/enfant/';
            $homeArtworks = [];
            foreach (['pegase', 'olympe', 'poseidon'] as $name) {
                if (is_file($imageDirectory.$name.'-accueil.webp')) {
                    $homeArtworks[$name] = $name.'-accueil.webp';
                }
            }

            return $this->render('home/enfant.html.twig', $page + [
                'worlds' => $worlds,
                'featured' => $featured,
                'home_artworks' => $homeArtworks,
            ]);
        }

        return $this->render('home/index.html.twig', $page + [
            'zones' => $zoneRepository->findAll(),
            'adult_world_artworks' => array_values(array_filter(['olympe-adulte.webp', 'poseidon-adulte.webp', 'hades-adulte.webp', 'apollon-adulte.webp'], fn (string $file): bool => is_file($this->getParameter('kernel.project_dir').'/public/images/'.$file))),
            'moments' => $this->publicMoments($catalog->items()),
        ]);
    }

    #[Route('/le-parc', name: 'app_park', methods: ['GET'])]
    public function park(Request $request, ZoneRepository $zoneRepository, AttractionRepository $attractionRepository, \App\Service\ParkCatalog $catalog, \App\Service\FamilyNotebook $notebook): Response
    {
        $page = $this->page($request, 'park', 'Le parc');

        if ($page['mode'] === 'explorateur') {
            $artworkDirectory = $this->getParameter('kernel.project_dir').'/public/images/enfant/attractions';
            $artworks = [];
            foreach (glob($artworkDirectory.'/*.webp') ?: [] as $file) {
                if (is_file($file)) {
                    $artworks[] = pathinfo($file, PATHINFO_FILENAME);
                }
            }

            return $this->render('public/park_enfant.html.twig', $page + [
                'worlds' => $catalog->worlds(),
                'family' => $notebook->get($request->getSession()),
                'attraction_artworks' => $artworks,
                'park_panorama' => is_file(dirname($artworkDirectory).'/panorama-parc.webp'),
                'world_artworks' => array_values(array_filter(['olympe', 'poseidon', 'hades', 'apollon'], fn (string $id): bool => is_file(dirname($artworkDirectory).'/'.$id.'-parc.webp'))),
            ]);
        }

        $publicDirectory = $this->getParameter('kernel.project_dir').'/public/';
        $parkWorlds = $catalog->worlds();
        $availableImage = static function (?string $image) use ($publicDirectory): ?string {
            if (!$image) return null;
            $image = ltrim($image, '/');
            if (str_contains($image, '..') || !preg_match('~^(images|uploads)/[a-zA-Z0-9_./-]+\\.(webp|png|jpe?g)$~i', $image)) return null;
            return is_file($publicDirectory.$image) ? $image : null;
        };
        $existing = [
            'vol-pegase' => 'images/vol-pegase-experience.webp',
            'odyssee-nil' => 'images/odyssee-nil.webp',
            'bouees-neptune' => 'images/bouees-neptune.webp',
        ];
        $importedWorlds = [
            'olympe' => '19_olympe_vue.webp',
            'poseidon' => '14_royaume_poseidon_vue.webp',
            'apollon' => '06_jardins_apollon_vue.webp',
        ];
        $importedRides = [
            'hermes' => '15_ailes_hermes.webp',
            'legendes' => '01_legendes_olympe_show.webp',
            'colere' => '13_colere_poseidon.webp',
            'cascades' => '12_odyssee_du_nil.webp',
            'amphitrite' => '11_bassin_amphitrite.webp',
            'nymphes' => '10_bouees_neptune.webp',
            'odyssee-nil' => '12_odyssee_du_nil.webp',
            'bouees-neptune' => '10_bouees_neptune.webp',
            'jugement' => '09_jugement_hades.webp',
            'minotaure' => '08_labyrinthe_minotaure.webp',
            'odyssee' => '07_odyssee_des_dieux.webp',
            'express' => '05_express_olympe.webp',
            'helios' => '04_grande_roue.webp',
            'centaures' => '03_petits_chevaux.webp',
            'carrousel' => '02_carrousel_pegase.webp',
        ];
        foreach ($parkWorlds as &$world) {
            $world['artwork'] = $availableImage('images/adulte/parc/'.$world['id'].'-monde.webp')
                ?? (isset($importedWorlds[$world['id']]) ? $availableImage('images/adulte/parc/'.$importedWorlds[$world['id']]) : null)
                ?? $availableImage('images/'.$world['id'].'-adulte.webp');
            foreach ($world['items'] as &$item) {
                $item['parkPhoto'] = $availableImage('images/adulte/parc/'.$item['id'].'.webp')
                    ?? (isset($importedRides[$item['id']]) ? $availableImage('images/adulte/parc/'.$importedRides[$item['id']]) : null)
                    ?? $availableImage($item['photo'] ?? null)
                    ?? $availableImage($existing[$item['id']] ?? null);
            }
            unset($item);
        }
        unset($world);

        return $this->render('public/park.html.twig', $page + [
            'zones' => $zoneRepository->findAll(),
            'adult_world_artworks' => array_values(array_filter(['olympe-adulte.webp', 'poseidon-adulte.webp', 'hades-adulte.webp', 'apollon-adulte.webp'], fn (string $file): bool => is_file($this->getParameter('kernel.project_dir').'/public/images/'.$file))),
            'attractions' => $attractionRepository->findAll(),
            'worlds' => $parkWorlds,
            'park_hero' => $availableImage('images/adulte/parc/panorama.webp') ?? 'images/hero-solaris.webp',
            'moments' => self::MOMENTS,
        ]);
    }

    // Les cartes d'accueil et les fiches détaillées utilisent les mêmes descriptions administrées.
    private function publicMoments(array $items): array
    {
        $moments = self::MOMENTS;
        foreach ($moments as &$moment) {
            $item = $items[$moment['ride_id']] ?? null;
            if ($item) {
                $moment['titre'] = $item['title'];
                $moment['description'] = mb_strimwidth((string) $item['adultText'], 0, 120, '…');
                $moment['zone'] = $item['world'];
            }
        }
        unset($moment);
        return $moments;
    }

    #[Route('/le-parc/experience/{slug}', name: 'app_park_experience', requirements: ['slug' => 'pegase|nil|neptune'], methods: ['GET'])]
    public function experience(string $slug, Request $request, \App\Service\ParkCatalog $catalog): Response
    {
        $experience = self::MOMENTS[$slug];
        $items = $catalog->items();
        $item = $items[$experience['ride_id']] ?? null;
        // Les données gérées par le gestionnaire sont prioritaires.
        // Les hypothèses de la maquette ne complètent que les informations non renseignées.
        $facts = \App\Service\ExperienceFacts::forRide($experience['ride_id']);
        $experience['height'] = $item['height'] ?? $facts['height'];
        $experience['wait'] = $item['wait'] ?? $facts['wait'];
        $experience['duration'] = $facts['duration'];
        $experience['intensity'] = $facts['intensity'];
        $experience['accessibility'] = $facts['accessibility'];
        $experience['conditions'] = $facts['conditions'];
        $experience['supplementCents'] = $item['supplementCents'] ?? 0;
        $experience['titre'] = $item['title'] ?? $experience['titre'];
        $experience['presentation'] = $item['adultText'] ?? $facts['adult'];
        $experience['description'] = $experience['presentation'];
        $experience['kid_presentation'] = $item['text'] ?? $facts['child'];
        $experience['listed'] = $item !== null;
        $experience['zone'] = $item['world'] ?? $experience['zone'];
        $experience['category'] = $item !== null ? (\App\Service\ParkCatalog::TYPES[$item['type']] ?? $experience['type']) : $experience['type'];

        return $this->render('public/experience.html.twig', $this->page($request, 'park', $experience['titre']) + [
            'experience' => $experience,
            'related_experiences' => array_filter($this->publicMoments($items), static fn(array $other): bool => $other['theme'] !== $slug),
        ]);
    }

    #[Route('/billets', name: 'app_tickets', methods: ['GET', 'POST'])]
    public function tickets(Request $request, ProductRepository $productRepository, \App\Service\FamilyNotebook $notebook): Response
    {
        $page = $this->page($request, 'tickets', 'Billets');
        $session = $request->getSession();

        if ($page['mode'] === 'explorateur') {
            if ($request->isMethod('POST')) {
                return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
            }
            return $this->render('public/tickets_enfant.html.twig', array_replace($page, ['page_title' => 'Ma visite', 'family' => $notebook->get($session)]));
        }

        $billets = $productRepository->findBy(['categorie' => ['billet', 'pass']]);
        $date = (string) $session->get('solaris_visit_wish', '');
        if (!\App\Service\VisitDate::parse($date)) {
            $wish = (string) $session->get('solaris_child_visit_wish', '');
            $date = \App\Service\VisitDate::parse($wish) ? $wish : '';
        }
        $quantities = $session->get('panier', []);
        $error = null;

        if ($request->isMethod('POST')) {
            $submitted = $request->request->all();
            $rawDate = $submitted['visit_date'] ?? '';
            $date = is_string($rawDate) && \App\Service\VisitDate::parse($rawDate) ? $rawDate : '';
            $rawQuantities = $submitted['quantities'] ?? [];
            $quantities = [];
            $selection = [];
            $available = [];
            foreach ($billets as $billet) {
                $available[$billet->getId()] = $billet;
            }

            if (!$this->isCsrfTokenValid('solaris_ticket_selection', $request->request->getString('_token'))) {
                $error = 'Votre session a expiré. Réessayez avec le formulaire actualisé.';
            } elseif ($date === '') {
                $error = 'Choisissez une date de visite valide entre aujourd’hui et les deux prochaines années.';
            }

            if (!is_array($rawQuantities)) {
                $error ??= 'Vérifiez les quantités de billets.';
            } else {
                foreach ($rawQuantities as $id => $value) {
                    if (!isset($available[$id]) || (!is_string($value) && !is_int($value))) {
                        $error ??= 'Un billet sélectionné n’est pas valide.';
                        continue;
                    }
                    $quantity = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 20]]);
                    if ($quantity === false) {
                        $error ??= 'La quantité doit être comprise entre 0 et 20 pour chaque billet.';
                        continue;
                    }
                    $quantities[$id] = $quantity;
                    $product = $available[$id];
                    if ($quantity > 0) {
                        if ($product->getStock() !== null && $quantity > $product->getStock()) {
                            $error ??= 'Le stock d’un billet a changé. Vérifiez votre sélection.';
                            continue;
                        }
                        $selection[$id] = $quantity;
                    }
                }
            }

            if (!$selection) {
                $error ??= 'Sélectionnez au moins un billet ou un pass.';
            }

            if ($error === null) {
                $session->set('panier', $selection);
                $session->set('solaris_visit_wish', $date);
                $this->addFlash('success', 'Votre date et vos billets ont été enregistrés dans le panier.');
                return $this->redirectToRoute('app_cart', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('public/tickets.html.twig', $page + [
            'billets' => $billets,
            'selection_date' => $date,
            'selection_quantities' => $quantities,
            'selection_error' => $error,
        ], new Response('', $error === null ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    #[Route('/billets/simulation', name: 'app_child_ticket_simulation', methods: ['POST'])]
    public function childTicketSimulation(Request $request): Response
    {
        return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function contact(Request $request, LoggerInterface $logger): Response
    {
        $recipient = (string) ($_ENV['SOLARIS_CONTACT_EMAIL'] ?? $_SERVER['SOLARIS_CONTACT_EMAIL'] ?? '');
        $sender = (string) ($_ENV['SOLARIS_CONTACT_FROM'] ?? $_SERVER['SOLARIS_CONTACT_FROM'] ?? '');
        $dsn = (string) ($_ENV['MAILER_DSN'] ?? $_SERVER['MAILER_DSN'] ?? '');
        $enabled = filter_var($recipient, FILTER_VALIDATE_EMAIL)
            && filter_var($sender, FILTER_VALIDATE_EMAIL)
            && $dsn !== '' && !str_starts_with($dsn, 'null://');
        $error = null;
        $values = ['nom' => '', 'email' => '', 'sujet' => '', 'message' => ''];

        if ($request->isMethod('POST')) {
            foreach (array_keys($values) as $key) {
                $values[$key] = trim($request->request->getString($key));
            }

            if (!$this->isCsrfTokenValid('solaris_contact', $request->request->getString('_token'))) {
                $error = 'Votre session a expiré. Veuillez réessayer.';
            } elseif ($values['nom'] === '' || mb_strlen($values['nom']) > 120
                || !filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254
                || $values['sujet'] === '' || mb_strlen($values['sujet']) > 150
                || preg_match('/[\r\n]/', $values['sujet'])
                || $values['message'] === '' || mb_strlen($values['message']) > 3000) {
                $error = 'Vérifiez les champs du formulaire.';
            } elseif (time() - (int) $request->getSession()->get('last_contact_at', 0) < 60) {
                $error = 'Veuillez patienter avant d’envoyer un autre message.';
            } elseif (!$enabled) {
                $request->getSession()->set('last_contact_at', time());
                $request->getSession()->set('solaris_contact_result', 'simulation');
                return $this->redirectToRoute('app_contact_success', [], Response::HTTP_SEE_OTHER);
            } else {
                try {
                    $mail = (new Email())
                        ->from($sender)
                        ->to($recipient)
                        ->replyTo($values['email'])
                        ->subject('Solaris : '.$values['sujet'])
                        ->text($values['nom']."\n".$values['email']."\n\n".$values['message']);

                    (new Mailer(Transport::fromDsn($dsn)))->send($mail);
                    $request->getSession()->set('last_contact_at', time());
                    $request->getSession()->set('solaris_contact_result', 'sent');
                    return $this->redirectToRoute('app_contact_success', [], Response::HTTP_SEE_OTHER);
                } catch (\Exception $exception) {
                    $logger->error('Solaris contact transport failed', ['exception_class' => $exception::class]);
                    $error = 'Le message n’a pas pu être envoyé. Veuillez réessayer plus tard.';
                }
            }
        }

        return $this->render('public/contact.html.twig', $this->page($request, 'contact', 'Contact') + [
            'contact_enabled' => $enabled,
            'error' => $error,
            'values' => $values,
        ]);
    }

    #[Route('/contact/confirmation', name: 'app_contact_success', methods: ['GET'])]
    public function contactSuccess(Request $request): Response
    {
        $result = $request->getSession()->get('solaris_contact_result');
        if (!in_array($result, ['simulation', 'sent'], true)) {
            return $this->redirectToRoute('app_contact');
        }

        return $this->render('public/confirmation.html.twig', $this->page($request, 'confirmation', 'Confirmation de contact') + [
            'kind' => 'contact',
            'simulated' => $result === 'simulation',
        ]);
    }

    #[Route('/mentions-legales', name: 'app_legal', methods: ['GET'])]
    #[Route('/a-propos', name: 'app_about', methods: ['GET'])]

    public function about(Request $request): Response
    {
        if ($request->attributes->get('_route') === 'app_about') {
            return $this->render('public/project.html.twig', $this->page($request, 'about', 'À propos de Solaris'));
        }

        return $this->render('public/about.html.twig', $this->page($request, 'about', 'Mentions légales'));
    }

    #[Route('/spectacles', name: 'app_spectacles', methods: ['GET'])]
    public function spectacles(): Response
    {
        return $this->redirectToRoute('app_creneaux_list');
    }

    #[Route('/mode/{mode}', name: 'app_switch_mode', requirements: ['mode' => 'explorateur|monument'])]
    public function switchMode(string $mode, Request $request): Response
    {
        $request->getSession()->set('parcours_mode', $mode);
        $route = $request->query->getString('retour', 'app_home');

        if ($route === 'app_park_experience') {
            $slug = $request->query->getString('experience');

            if (isset(self::MOMENTS[$slug])) {
                return $this->redirectToRoute($route, ['slug' => $slug]);
            }
        }

        if (!in_array($route, ['app_home', 'app_park', 'app_tickets', 'app_contact', 'app_about', 'app_login', 'app_register', 'app_cart', 'app_cart_payment', 'app_visit_payment', 'app_my_orders', 'app_profile', 'app_login_success', 'app_register_success', 'app_contact_success', 'app_legal', 'app_payment_success', 'app_reservation_confirmation', 'app_visit_payment_success', 'app_visit_confirmation', 'app_family'], true)) {
            $route = 'app_home';
        }

        return $this->redirectToRoute($route);
    }

    private function page(Request $request, string $section, string $title): array
    {
        return [
            'mode' => $request->getSession()->get('parcours_mode', 'monument'),
            'page_section' => $section,
            'page_title' => $title,
            'google_maps_browser_key' => (string) ($_ENV['GOOGLE_MAPS_BROWSER_KEY'] ?? $_SERVER['GOOGLE_MAPS_BROWSER_KEY'] ?? ''),
        ];
    }
}
