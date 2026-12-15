<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\ReservationCreneau;
use App\Repository\CreneauRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/creneaux')]
final class ReservationController extends AbstractController
{
    #[Route('/', name: 'app_creneaux_list')]
    public function index(CreneauRepository $creneauRepository, Request $request): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirect($this->generateUrl('app_park').'#spectacle-enfant', Response::HTTP_SEE_OTHER);
        }

        return $this->render('reservation/index.html.twig', [
            'mode' => $request->getSession()->get('parcours_mode', 'monument'),
            'creneaux' => $creneauRepository->findBy([], ['dateHeure' => 'ASC']),
        ]);
    }

    #[Route('/reserver/{id}', name: 'app_creneau_book', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function book(Creneau $creneau, Request $request, EntityManagerInterface $em): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirect($this->generateUrl('app_park').'#spectacle-enfant', Response::HTTP_SEE_OTHER);
        }

        $erreur = null;

        if ($request->isMethod('POST')) {
            $nbAdultes = max(0, (int) $request->request->get('nb_adultes', 1));
            $nbEnfants = max(0, (int) $request->request->get('nb_enfants', 0));
            $totalPersonnes = $nbAdultes + $nbEnfants;

            if ($totalPersonnes === 0) {
                $erreur = "Veuillez sélectionner au moins une personne.";
            } elseif ($nbAdultes === 0 && $nbEnfants > 0) {
                $erreur = "Un adulte accompagnateur est obligatoire pour réserver pour des enfants.";
            } elseif ($nbEnfants > ($nbAdultes * $creneau->getMaxEnfantsParAdulte())) {
                $erreur = "Règle de sécurité : maximum " . $creneau->getMaxEnfantsParAdulte() . " enfant(s) par adulte sur ce créneau.";
            } elseif ($totalPersonnes > $creneau->getPlacesRestantes()) {
                $erreur = "Il ne reste que " . $creneau->getPlacesRestantes() . " place(s) disponible(s) sur ce créneau.";
            } else {
                $prixBrut = ($nbAdultes * $creneau->getPrixAdulte()) + ($nbEnfants * $creneau->getPrixEnfant());
                $reduction = ($totalPersonnes >= 4) ? round($prixBrut * 0.15, 2) : 0.0;
                $prixFinal = $prixBrut - $reduction;

                $reservation = new ReservationCreneau();
                $reservation->setUser($this->getUser());
                $reservation->setCreneau($creneau);
                $reservation->setNbAdultes($nbAdultes);
                $reservation->setNbEnfants($nbEnfants);
                $reservation->setReductionAppliquee($reduction);
                $reservation->setPrixTotal($prixFinal);
                $reservation->setCreatedAt(new \DateTimeImmutable());

                $creneau->setPlacesRestantes($creneau->getPlacesRestantes() - $totalPersonnes);

                $em->persist($reservation);
                $em->flush();

                $this->addFlash('success', 'Réservation confirmée pour ' . $creneau->getTitre() . ' !');
                return $this->redirectToRoute('app_creneaux_list');
            }
        }

        return $this->render('reservation/book.html.twig', [
            'creneau' => $creneau,
            'erreur' => $erreur,
        ]);
    }
}
