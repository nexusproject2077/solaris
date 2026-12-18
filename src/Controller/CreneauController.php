<?php

namespace App\Controller;

use App\Entity\Creneau;
use App\Form\CreneauType;
use App\Repository\CreneauRepository;
use App\Repository\ReservationCreneauRepository;
use App\Service\CreneauRules;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/creneau')]
#[IsGranted('ROLE_ADMIN')]
final class CreneauController extends AbstractController
{
    #[Route(name: 'app_creneau_index', methods: ['GET'])]
    public function index(CreneauRepository $creneaus, ReservationCreneauRepository $reservations): Response
    {
        $slots = $creneaus->findBy([], ['dateHeure' => 'ASC']);
        $available = [];
        foreach ($slots as $slot) {
            $available[$slot->getId()] = CreneauRules::available($slot->getCapaciteMax(), $slot->getPlacesRestantes(), $reservations->countParticipants($slot));
        }
        return $this->render('creneau/index.html.twig', ['creneaus' => $slots, 'available' => $available]);
    }

    #[Route('/new', name: 'app_creneau_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $creneau = new Creneau();
        $form = $this->createForm(CreneauType::class, $creneau);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($creneau->getDateHeure() <= new \DateTimeImmutable()) {
                $form->get('dateHeure')->addError(new FormError('Choisissez une date et une heure futures.'));
            } else {
                $creneau->setPlacesRestantes($creneau->getCapaciteMax());
                $em->persist($creneau);
                $em->flush();
                $this->addFlash('admin_creneau_success', 'Créneau ajouté au programme public.');
                return $this->redirectToRoute('app_creneau_index', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('creneau/new.html.twig', ['creneau' => $creneau, 'form' => $form]);
    }

    #[Route('/{id}', name: 'app_creneau_show', methods: ['GET'])]
    public function show(Creneau $creneau, ReservationCreneauRepository $reservations): Response
    {
        return $this->render('creneau/show.html.twig', [
            'creneau' => $creneau, 'booked' => $reservations->countParticipants($creneau),
            'reservations' => $reservations->findBy(['creneau' => $creneau], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_creneau_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Creneau $creneau, EntityManagerInterface $em, ReservationCreneauRepository $reservations): Response
    {
        // Le formulaire modifie une copie, pas l'entité Doctrine chargée avant le verrou.
        // On réapplique les champs autorisés après avoir relu les places sous verrou SQL.
        $draft = clone $creneau;
        $form = $this->createForm(CreneauType::class, $draft);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $error = $em->wrapInTransaction(function () use ($em, $creneau, $draft, $reservations): ?string {
                $em->refresh($creneau, LockMode::PESSIMISTIC_WRITE);
                $booked = $reservations->countParticipants($creneau);
                $available = CreneauRules::availabilityAfterEdit(
                    $creneau->getCapaciteMax(), $creneau->getPlacesRestantes(), $booked, $draft->getCapaciteMax()
                );
                if ($available === null) {
                    return 'La capacité ne peut pas être inférieure au nombre de places déjà occupées ou bloquées.';
                }
                $dateChanged = $draft->getDateHeure()->format('Y-m-d H:i') !== $creneau->getDateHeure()->format('Y-m-d H:i');
                if ($booked > 0 && $dateChanged) {
                    return 'La date ne peut pas être modifiée lorsqu’il existe des réservations.';
                }
                if ($dateChanged && $draft->getDateHeure() <= new \DateTimeImmutable()) {
                    return 'Choisissez une date et une heure futures.';
                }
                $creneau->setTitre($draft->getTitre())
                    ->setDescription($draft->getDescription())
                    ->setDateHeure($dateChanged ? $draft->getDateHeure() : $creneau->getDateHeure())
                    ->setCapaciteMax($draft->getCapaciteMax())
                    ->setPlacesRestantes($available)
                    ->setMaxEnfantsParAdulte($draft->getMaxEnfantsParAdulte())
                    ->setPrixAdulte($draft->getPrixAdulte())
                    ->setPrixEnfant($draft->getPrixEnfant());
                return null;
            });
            if ($error === null) {
                $this->addFlash('admin_creneau_success', 'Créneau mis à jour. Les places déjà occupées sont conservées.');
                return $this->redirectToRoute('app_creneau_index', [], Response::HTTP_SEE_OTHER);
            }
            $form->addError(new FormError($error));
        }

        return $this->render('creneau/edit.html.twig', [
            'creneau' => $creneau, 'form' => $form,
            'booked' => $reservations->countParticipants($creneau),
        ]);
    }

    #[Route('/{id}', name: 'app_creneau_delete', methods: ['POST'])]
    public function delete(Request $request, Creneau $creneau, EntityManagerInterface $em, ReservationCreneauRepository $reservations): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$creneau->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton invalide.');
        }

        $deleted = $em->wrapInTransaction(function () use ($em, $creneau, $reservations): bool {
            $em->refresh($creneau, LockMode::PESSIMISTIC_WRITE);
            // Ne pas effacer l'historique des visiteurs et ne pas supprimer un créneau réservé.
            if ($reservations->count(['creneau' => $creneau]) > 0) {
                return false;
            }
            $em->remove($creneau);
            return true;
        });

        $this->addFlash($deleted ? 'admin_creneau_success' : 'admin_creneau_error',
            $deleted ? 'Créneau supprimé.' : 'Ce créneau comporte des réservations et ne peut pas être supprimé.');
        return $this->redirectToRoute('app_creneau_index', [], Response::HTTP_SEE_OTHER);
    }
}
