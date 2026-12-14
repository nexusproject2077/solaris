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
            'zone' => 'Le Mont Olympe',
            'type' => 'Attraction à sensations',
            'theme' => 'pegase',
            'image' => 'images/hero-solaris.png',
            'presentation' => 'Traversez un décor de temples antiques et laissez-vous emporter par la légende de Pégase.',
        ],
        'nil' => [
            'titre' => 'L’Odyssée du Nil',
            'description' => 'Embarquez sur le fleuve sacré et traversez les portes des temples de Râ.',
            'zone' => 'La Vallée du Nil',
            'type' => 'Attraction familiale',
            'theme' => 'nil',
            'image' => 'images/odyssee-nil.webp',
            'presentation' => 'Un voyage au fil de l’eau, entre palmiers, statues monumentales et architecture égyptienne.',
        ],
        'neptune' => [
            'titre' => 'Les Bouées de Neptune',
            'description' => 'Suivez le courant en bouées, entre cascades et vestiges romains.',
            'zone' => 'Les Eaux de Neptune',
            'type' => 'Attraction aquatique',
            'theme' => 'neptune',
            'image' => 'images/bouees-neptune.webp',
            'presentation' => 'Partagez une aventure aquatique au milieu des rapides et des cascades dans un décor antique.',
        ],
    ];

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(Request $request, ZoneRepository $zoneRepository): Response
    {
        $page = $this->page($request, 'home', 'Accueil');

        if ($page['mode'] === 'explorateur') {
            return $this->render('home/enfant.html.twig', $page);
        }

        return $this->render('home/index.html.twig', $page + [
            'zones' => $zoneRepository->findAll(),
            'moments' => self::MOMENTS,
        ]);
    }

    #[Route('/le-parc', name: 'app_park', methods: ['GET'])]
    public function park(Request $request, ZoneRepository $zoneRepository, AttractionRepository $attractionRepository): Response
    {
        $page = $this->page($request, 'park', 'Le parc');

        if ($page['mode'] === 'explorateur') {
            return $this->render('public/park_enfant.html.twig', $page);
        }

        return $this->render('public/park.html.twig', $page + [
            'zones' => $zoneRepository->findAll(),
            'attractions' => $attractionRepository->findAll(),
            'moments' => self::MOMENTS,
        ]);
    }

    #[Route('/le-parc/experience/{slug}', name: 'app_park_experience', requirements: ['slug' => 'pegase|nil|neptune'], methods: ['GET'])]
    public function experience(string $slug, Request $request): Response
    {
        $experience = self::MOMENTS[$slug];

        return $this->render('public/experience.html.twig', $this->page($request, 'park', $experience['titre']) + [
            'experience' => $experience,
        ]);
    }

    #[Route('/billets', name: 'app_tickets', methods: ['GET'])]
    public function tickets(Request $request, ProductRepository $productRepository): Response
    {
        return $this->render('public/tickets.html.twig', $this->page($request, 'tickets', 'Billets') + [
            'billets' => $productRepository->findBy(['categorie' => ['billet', 'pass']]),
            'boutique' => $productRepository->findBy(['categorie' => 'boutique']),
        ]);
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

            if (!$enabled) {
                $error = 'Le service de messagerie est indisponible.';
            } elseif (!$this->isCsrfTokenValid('solaris_contact', $request->request->getString('_token'))) {
                $error = 'Votre session a expiré. Veuillez réessayer.';
            } elseif ($values['nom'] === '' || mb_strlen($values['nom']) > 120
                || !filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254
                || $values['sujet'] === '' || mb_strlen($values['sujet']) > 150
                || preg_match('/[\r\n]/', $values['sujet'])
                || $values['message'] === '' || mb_strlen($values['message']) > 3000) {
                $error = 'Vérifiez les champs du formulaire.';
            } elseif (time() - (int) $request->getSession()->get('last_contact_at', 0) < 60) {
                $error = 'Veuillez patienter avant d’envoyer un autre message.';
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
                    $this->addFlash('contact_success', 'Votre message a été transmis.');
                    return $this->redirectToRoute('app_contact', [], Response::HTTP_SEE_OTHER);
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

    #[Route('/a-propos', name: 'app_about', methods: ['GET'])]
    public function about(Request $request): Response
    {
        return $this->render('public/about.html.twig', $this->page($request, 'about', 'À propos du site'));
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

        if (!in_array($route, ['app_home', 'app_park', 'app_tickets', 'app_contact', 'app_about'], true)) {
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
        ];
    }
}
