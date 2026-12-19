<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Entity\ReservationCreneau;
use App\Repository\CreneauRepository;
use App\Repository\ReservationCreneauRepository;
use App\Service\CreneauRules;
use Doctrine\DBAL\LockMode;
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
    public function index(CreneauRepository $creneaux, Request $request, ReservationCreneauRepository $reservations): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirect($this->generateUrl('app_park').'#spectacle-enfant', Response::HTTP_SEE_OTHER);
        }

        $upcoming = $creneaux->createQueryBuilder('c')
            ->where('c.dateHeure > :now')->setParameter('now', new \DateTimeImmutable())
            ->orderBy('c.dateHeure', 'ASC')->getQuery()->getResult();
        $available = [];
        foreach ($upcoming as $creneau) {
            $available[$creneau->getId()] = CreneauRules::available(
                $creneau->getCapaciteMax(), $creneau->getPlacesRestantes(), $reservations->countParticipants($creneau)
            );
        }

        return $this->render('reservation/index.html.twig', [
            'mode' => 'monument', 'creneaux' => $upcoming, 'available' => $available,
            'group_threshold' => CreneauRules::GROUP_THRESHOLD, 'group_percent' => CreneauRules::GROUP_PERCENT,
            'page_section' => 'park', 'page_title' => 'Spectacles',
        ]);
    }

    #[Route('/reserver/{id}', name: 'app_creneau_book', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function book(Creneau $creneau, Request $request, EntityManagerInterface $em, ReservationCreneauRepository $reservations): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirect($this->generateUrl('app_park').'#spectacle-enfant', Response::HTTP_SEE_OTHER);
        }

        $erreur = null;
        $nbAdultes = 1;
        $nbEnfants = 0;
        if ($request->isMethod('POST')) {
            $adults = filter_var($request->request->getString('nb_adultes'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => CreneauRules::MAX_PER_CATEGORY]]);
            $children = filter_var($request->request->getString('nb_enfants'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => CreneauRules::MAX_PER_CATEGORY]]);
            if ($adults !== false) $nbAdultes = $adults;
            if ($children !== false) $nbEnfants = $children;

            if (!$this->isCsrfTokenValid('reserve_show'.$creneau->getId(), $request->request->getString('_token'))) {
                $erreur = 'Votre session a expiré. Réessayez.';
            } elseif ($adults === false || $children === false) {
                $erreur = 'Indiquez un nombre valide de participants avec au moins un adulte.';
            } else {
                // Toutes les écritures sur le nombre de places partagent ce verrou.
                // La deuxième famille attend la première puis relit la disponibilité.
                $result = $em->wrapInTransaction(function () use ($em, $creneau, $reservations, $nbAdultes, $nbEnfants): array|string {
                    $em->refresh($creneau, LockMode::PESSIMISTIC_WRITE);
                    if ($creneau->getDateHeure() <= new \DateTimeImmutable()) {
                        return 'Ce créneau est passé.';
                    }

                    $available = CreneauRules::available(
                        $creneau->getCapaciteMax(), $creneau->getPlacesRestantes(), $reservations->countParticipants($creneau)
                    );
                    $error = CreneauRules::bookingError($nbAdultes, $nbEnfants, $creneau->getMaxEnfantsParAdulte(), $available);
                    if ($error !== null) return $error;

                    // Les tarifs proviennent de la base sous verrou, jamais du formulaire client.
                    $quote = CreneauRules::quote($nbAdultes, $nbEnfants, CreneauRules::cents($creneau->getPrixAdulte()), CreneauRules::cents($creneau->getPrixEnfant()));
                    $reservation = (new ReservationCreneau())->setUser($this->getUser())->setCreneau($creneau)
                        ->setNbAdultes($nbAdultes)->setNbEnfants($nbEnfants)
                        ->setReductionAppliquee($quote['discount'] / 100)
                        ->setPrixTotal($quote['total'] / 100)->setCreatedAt(new \DateTimeImmutable());
                    $creneau->setPlacesRestantes($available - $nbAdultes - $nbEnfants);
                    $em->persist($reservation);
                    return $quote;
                });

                if (is_array($result)) {
                    $total = number_format($result['total'] / 100, 2, ',', ' ');
                    $discount = number_format($result['discount'] / 100, 2, ',', ' ');
                    $this->addFlash('success', sprintf(
                        '%s : %d places enregistrées. Total : %s € (remise : %s €). Aucun montant débité.',
                        $creneau->getTitre(), $nbAdultes + $nbEnfants, $total, $discount
                    ));
                    return $this->redirectToRoute('app_creneaux_list', [], Response::HTTP_SEE_OTHER);
                }
                $erreur = $result;
            }
        }

        $available = CreneauRules::available($creneau->getCapaciteMax(), $creneau->getPlacesRestantes(), $reservations->countParticipants($creneau));
        $adultCents = CreneauRules::cents($creneau->getPrixAdulte());
        $childCents = CreneauRules::cents($creneau->getPrixEnfant());

        return $this->render('reservation/book.html.twig', [
            'mode' => 'monument', 'page_section' => 'park', 'page_title' => 'Réserver un spectacle',
            'creneau' => $creneau, 'erreur' => $erreur, 'available' => $available,
            'quote_valid' => CreneauRules::bookingError($nbAdultes, $nbEnfants, $creneau->getMaxEnfantsParAdulte(), $available) === null,
            'closed' => $available === 0 || $creneau->getDateHeure() <= new \DateTimeImmutable(),
            'adults' => $nbAdultes, 'children' => $nbEnfants,
            'adult_cents' => $adultCents, 'child_cents' => $childCents,
            'quote' => CreneauRules::quote($nbAdultes, $nbEnfants, $adultCents, $childCents),
            'group_threshold' => CreneauRules::GROUP_THRESHOLD, 'group_percent' => CreneauRules::GROUP_PERCENT,
            'max_per_category' => CreneauRules::MAX_PER_CATEGORY,
        ]);
    }
}
