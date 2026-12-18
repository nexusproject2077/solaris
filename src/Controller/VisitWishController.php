<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class VisitWishController extends AbstractController
{
    #[Route('/billets/date-souhaitee', name: 'app_visit_wish', methods: ['POST'])]
    public function save(Request $request): Response
    {
        $session = $request->getSession();
        $child = $session->get('parcours_mode', 'monument') === 'explorateur';
        $destination = '#calendrier-visite';
        if (!$this->isCsrfTokenValid('solaris_visit_wish', $request->request->getString('_token'))) {
            $this->addFlash('visit_date_error', 'Session expirée. Actualisez la page et réessayez.');
        } elseif ($request->request->getString('clear') === '1') {
            $session->remove('solaris_visit_wish');
            $this->addFlash('visit_date_success', 'Date souhaitée effacée.');
        } else {
            $value = $request->request->getString('visit_date');
            $zone = new \DateTimeZone('Europe/Paris');
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
            $today = new \DateTimeImmutable('today', $zone);
            if (!$date || $date->format('Y-m-d') !== $value || $date < $today || $date > $today->modify('+2 years')) {
                $this->addFlash('visit_date_error', 'Choisissez une date valide entre aujourd’hui et les deux prochaines années.');
            } else {
                $session->set('solaris_visit_wish', $value);
                $this->addFlash('visit_date_success', $child ? 'Bravo ! Ta date est gardée pour ta famille.' : 'Votre date souhaitée a été enregistrée.');
                if (!$child) {
                    $destination = '#billetterie';
                }
            }
        }
        return $this->redirect($this->generateUrl('app_tickets').$destination, 303);
    }
}
