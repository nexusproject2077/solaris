<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(Request $request, AuthenticationUtils $authenticationUtils): Response
    {
        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();

        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'mode' => $request->getSession()->get('parcours_mode', 'monument'),
            'page_section' => 'account',
            'page_title' => 'Connexion',
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/connexion/confirmation', name: 'app_login_success', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function loginSuccess(Request $request): Response
    {
        return $this->render('public/confirmation.html.twig', $this->accountPage($request, 'Connexion réussie') + ['kind' => 'login']);
    }

    #[Route('/inscription/confirmation', name: 'app_register_success', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function registerSuccess(Request $request): Response
    {
        if ($request->getSession()->get('solaris_registered_user') !== $this->getUser()->getId()) {
            return $this->redirectToRoute('app_profile');
        }

        return $this->render('public/confirmation.html.twig', $this->accountPage($request, 'Bienvenue') + ['kind' => 'register']);
    }

    #[Route('/profil', name: 'app_profile', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function profile(Request $request): Response
    {
        $orders = $this->getUser()->getOrders()->toArray();
        usort($orders, static fn ($a, $b): int => $b->getCreatedAt() <=> $a->getCreatedAt());
        $points = 0;
        $history = [];
        foreach ($orders as $order) {
            $earned = in_array($order->getStatut(), ['Payée (Simulée)', 'Enregistrée'], true) ? max(0, (int) floor($order->getTotal())) : 0;
            $points += $earned;
            $history[] = ['order' => $order, 'points' => $earned];
        }

        return $this->render('security/profile.html.twig', $this->accountPage($request, 'Mon espace') + [
            'points' => $points,
            'history' => $history,
        ]);
    }

    private function accountPage(Request $request, string $title): array
    {
        return [
            'mode' => $request->getSession()->get('parcours_mode', 'monument'),
            'page_section' => 'account',
            'page_title' => $title,
        ];
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
