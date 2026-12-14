<?php

namespace App\Controller;

use App\Repository\AttractionRepository;
use App\Repository\ProductRepository;
use App\Repository\ZoneRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        Request $request,
        ZoneRepository $zoneRepository,
        AttractionRepository $attractionRepository,
        ProductRepository $productRepository
    ): Response {
        // Récupère le mode choisi (explorateur = enfant, monument = adulte), par défaut 'explorateur'
        $mode = $request->getSession()->get('parcours_mode', 'explorateur');

        return $this->render('home/index.html.twig', [
            'mode' => $mode,
            'zones' => $zoneRepository->findAll(),
            'attractions' => $attractionRepository->findAll(),
            'billets' => $productRepository->findBy(['categorie' => ['billet', 'pass']]),
            'boutique' => $productRepository->findBy(['categorie' => 'boutique']),
        ]);
    }

    #[Route('/mode/{mode}', name: 'app_switch_mode', requirements: ['mode' => 'explorateur|monument'])]
    public function switchMode(string $mode, Request $request): Response
    {
        // Enregistre le choix du visiteur en session
        $request->getSession()->set('parcours_mode', $mode);

        return $this->redirectToRoute('app_home');
    }
}
