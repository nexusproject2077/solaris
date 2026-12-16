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
            'creneaux' => array_values(array_filter($creneauRepository->findBy([], ['dateHeure' => 'ASC']), static fn($c) => $c->getDateHeure() > new \DateTimeImmutable())),
            'page_section' => 'park', 'page_title' => 'Spectacles',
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
            $nbAdultes = filter_var($request->request->getString('nb_adultes'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>100]]);
            $nbEnfants = filter_var($request->request->getString('nb_enfants'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>100]]);
            if (!$this->isCsrfTokenValid('reserve_show'.$creneau->getId(), $request->request->getString('_token'))) {
                $erreur = 'Votre session a expiré. Réessayez.';
            } elseif ($nbAdultes === false || $nbEnfants === false) {
                $erreur = 'Indiquez un nombre valide de participants avec au moins un adulte.';
            } else {
                $erreur = $em->wrapInTransaction(function () use ($em, $creneau, $nbAdultes, $nbEnfants): ?string {
                    $em->refresh($creneau, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
                    $totalPersonnes = $nbAdultes + $nbEnfants;
                    if ($creneau->getDateHeure() <= new \DateTimeImmutable()) return 'Ce créneau est passé.';
                    if ($nbEnfants > $nbAdultes * $creneau->getMaxEnfantsParAdulte()) return 'Le nombre d’enfants par adulte dépasse la limite de ce créneau.';
                    if ($totalPersonnes > $creneau->getPlacesRestantes()) return 'Il ne reste pas suffisamment de places.';
                    $prixBrut = $nbAdultes * $creneau->getPrixAdulte() + $nbEnfants * $creneau->getPrixEnfant();
                    $reduction = $totalPersonnes >= 4 ? round($prixBrut * .15, 2) : 0.0;
                    $reservation = (new ReservationCreneau())->setUser($this->getUser())->setCreneau($creneau)
                        ->setNbAdultes($nbAdultes)->setNbEnfants($nbEnfants)->setReductionAppliquee($reduction)
                        ->setPrixTotal(round($prixBrut-$reduction, 2))->setCreatedAt(new \DateTimeImmutable());
                    $creneau->setPlacesRestantes($creneau->getPlacesRestantes()-$totalPersonnes);
                    $em->persist($reservation);
                    return null;
                });
                if ($erreur === null) {
                    $this->addFlash('success', 'Réservation enregistrée pour '.$creneau->getTitre().' ! Aucun montant débité.');
                    return $this->redirectToRoute('app_creneaux_list', [], 303);
                }
            }
        }

        return $this->render('reservation/book.html.twig', [
            'mode' => 'monument', 'page_section' => 'park', 'page_title' => 'Réserver un spectacle',
            'creneau' => $creneau,
            'erreur' => $erreur,
        ]);
    }
}
