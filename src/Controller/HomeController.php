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
            $artworkDirectory = $this->getParameter('kernel.project_dir').'/public/images/enfant/attractions';
            $artworks = [];
            foreach (glob($artworkDirectory.'/*.webp') ?: [] as $file) {
                if (is_file($file)) {
                    $artworks[] = pathinfo($file, PATHINFO_FILENAME);
                }
            }

            return $this->render('public/park_enfant.html.twig', $page + [
                'attraction_artworks' => $artworks,
                'world_artworks' => array_values(array_filter(['olympe', 'poseidon', 'hades', 'apollon'], fn (string $id): bool => is_file(dirname($artworkDirectory).'/'.$id.'-parc.webp'))),
            ]);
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
        $page = $this->page($request, 'tickets', 'Billets');

        if ($page['mode'] === 'explorateur') {
            return $this->render('public/tickets_enfant.html.twig', $page + [
                'visit_dates' => $this->childVisitDates(),
                'selection' => $request->getSession()->get('child_ticket_selection', []),
                'confirmation' => $request->getSession()->getFlashBag()->get('child_ticket_confirmation'),
                'ticket_errors' => $request->getSession()->getFlashBag()->get('child_ticket_error'),
            ]);
        }

        return $this->render('public/tickets.html.twig', $page + [
            'billets' => $productRepository->findBy(['categorie' => ['billet', 'pass']]),
            'boutique' => $productRepository->findBy(['categorie' => 'boutique']),
        ]);
    }

    #[Route('/billets/simulation', name: 'app_child_ticket_simulation', methods: ['POST'])]
    public function childTicketSimulation(Request $request): Response
    {
        $session = $request->getSession();
        if ($session->get('parcours_mode', 'monument') !== 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        if (!$this->isCsrfTokenValid('child_ticket_simulation', $request->request->getString('_token'))) {
            $this->addFlash('child_ticket_error', 'La session a expiré. Réessaie avec un adulte.');
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        $plan = $request->request->getString('plan');
        $date = $request->request->getString('visit_date');
        $adults = $request->request->getString('adults');
        $children = $request->request->getString('children');
        $options = $request->request->all('options');
        $allowedOptions = ['parking' => 8, 'fast' => 19, 'meal' => 16, 'vip' => 59];
        $prices = ['day' => 39, 'season' => 99, 'family' => 119, 'group' => 31, 'fast' => 19, 'stay' => 65, 'night' => 25];
        $dates = array_column($this->childVisitDates(), 'value');
        $valid = isset($prices[$plan]) && in_array($date, $dates, true)
            && preg_match('/^\d{1,2}$/D', $adults) && preg_match('/^\d{1,2}$/D', $children)
            && count($options) <= count($allowedOptions);
        foreach ($options as $option) {
            if (!is_string($option) || !isset($allowedOptions[$option])) {
                $valid = false;
            }
        }
        if (!$valid) {
            $this->addFlash('child_ticket_error', 'Vérifie la date, la formule et les options sélectionnées.');
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        $adults = (int) $adults;
        $children = (int) $children;
        $count = $adults + $children;
        $options = array_values(array_unique($options));
        if ($adults < 1 || $adults > 30 || $children > 30
            || ($plan === 'family' && ($adults !== 2 || $children !== 2))
            || ($plan === 'group' && $count < 10)) {
            $this->addFlash('child_ticket_error', 'Un adulte est nécessaire. Le pass famille prévoit 2 adultes et 2 enfants ; le pass groupe exige au moins 10 visiteurs.');
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        if ($plan === 'fast') {
            $options = array_values(array_diff($options, ['fast']));
        }
        $total = match ($plan) {
            'day' => $adults * 39 + $children * 29,
            'family' => 119,
            'fast' => $adults * 39 + $children * 29 + $count * 19,
            default => $count * $prices[$plan],
        };
        foreach ($options as $option) {
            $total += $allowedOptions[$option] * ($option === 'parking' ? 1 : $count);
        }
        $session->set('child_ticket_selection', [
            'plan' => $plan, 'date' => $date, 'adults' => $adults, 'children' => $children,
            'options' => $options, 'total' => $total,
        ]);
        return $this->redirectToRoute('app_visit_payment', [], Response::HTTP_SEE_OTHER);
    }

    private function childVisitDates(): array
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris'));
        $year = (int) $today->format('Y');
        $lastDate = new \DateTimeImmutable($year.'-07-25', $today->getTimezone());
        if ($today > $lastDate) {
            ++$year;
        }
        $dates = [];
        foreach ([18, 19, 25] as $day) {
            $date = new \DateTimeImmutable(sprintf('%04d-07-%02d', $year, $day), $today->getTimezone());
            if ($date >= $today) {
                $dates[] = ['value' => $date->format('Y-m-d'), 'label' => $day.' juil. '.$year];
            }
        }

        return $dates;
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

        if (!in_array($route, ['app_home', 'app_park', 'app_tickets', 'app_contact', 'app_about', 'app_login', 'app_register', 'app_cart', 'app_cart_payment', 'app_visit_payment', 'app_my_orders', 'app_profile', 'app_login_success', 'app_register_success', 'app_contact_success', 'app_legal', 'app_payment_success', 'app_reservation_confirmation', 'app_visit_payment_success', 'app_visit_confirmation'], true)) {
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
