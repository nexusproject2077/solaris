<?php

namespace App\Controller;

use App\Service\FamilyNotebook;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class GameController extends AbstractController
{
    #[Route('/le-parc/jeux/{game}', name: 'app_game', requirements: ['game' => 'maze|gods|animals'], methods: ['GET'])]
    public function play(string $game, Request $request, FamilyNotebook $notebook): Response
    {
        $child = $request->getSession()->get('parcours_mode', 'monument') === 'explorateur';
        return $this->render('public/game.html.twig', [
            'game' => $game,
            'child' => $child,
            'family' => $notebook->get($request->getSession()),
        ]);
    }
}
