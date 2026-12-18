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
        if ($session->get('parcours_mode', 'monument') !== 'explorateur') {
            return $this->redirect($this->generateUrl('app_tickets').'#calendrier-visite', 303);
        }
        if (!$this->isCsrfTokenValid('solaris_visit_wish', $request->request->getString('_token'))) {
            $this->addFlash('visit_date_error', 'Session expirée. Actualisez la page et réessayez.');
        } elseif ($request->request->getString('clear') === '1') {
            $session->remove('solaris_child_visit_wish');
            $this->addFlash('visit_date_success', 'Date souhaitée effacée.');
        } else {
            $value = $request->request->getString('visit_date');
            if (!\App\Service\VisitDate::parse($value)) {
                $this->addFlash('visit_date_error', 'Choisissez une date valide entre aujourd’hui et les deux prochaines années.');
            } else {
                $session->set('solaris_child_visit_wish', $value);
                $this->addFlash('visit_date_success', 'Bravo ! Ta date souhaitée est gardée pour ta famille. Aucun billet n’est réservé.');
            }
        }
        return $this->redirect($this->generateUrl('app_tickets').'#calendrier-visite', 303);
    }
}
