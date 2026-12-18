<?php
namespace App\Controller;

use App\Service\FamilyNotebook;
use App\Service\ParkCatalog;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class FamilyController extends AbstractController
{
    #[Route('/carnet-familial', name: 'app_family', methods: ['GET'])]
    public function index(Request $request, FamilyNotebook $notebook, ParkCatalog $catalog): Response
    {
        $state = $notebook->get($request->getSession());
        $items = $catalog->items();
        $response = $this->render('public/family.html.twig', [
            'mode' => $request->getSession()->get('parcours_mode', 'monument'),
            'page_section' => 'family', 'page_title' => 'Carnet familial',
            'family' => $state, 'items' => $items, 'badges' => FamilyNotebook::BADGES,
            'summary' => FamilyNotebook::summarize($state, $items),
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');
        // Le carnet vierge est découvrable ; les profils et envies d’une session ne doivent pas être indexés.
        if ($state['profiles'] !== []) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        return $response;
    }

    #[Route('/carnet-familial/action', name: 'app_family_action', methods: ['POST'])]
    public function action(Request $request, FamilyNotebook $notebook, ParkCatalog $catalog): Response
    {
        $session = $request->getSession();
        $state = $notebook->get($session);
        $child = $session->get('parcours_mode', 'monument') === 'explorateur';
        $action = $request->request->getString('action');
        $item = $request->request->getString('item');
        $back = $request->request->getString('back');
        $json = str_contains((string) $request->headers->get('Accept'), 'application/json');
        $error = null;
        $active = $state['active'];
        $items = $catalog->items();
        if (!$this->isCsrfTokenValid('family_notebook', $request->request->getString('_token'))) {
            $error = 'Session expirée. Actualisez la page.';
        } elseif ($action === 'create' || $action === 'edit') {
            $name = trim($request->request->getString('name'));
            $heightText = $request->request->getString('height');
            $height = $heightText === '' ? null : filter_var($heightText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 50, 'max_range' => 220]]);
            $key = $request->request->getString('profile');
            if ($name === '' || mb_strlen($name) > 24 || $height === false) {
                $error = 'Choisissez un surnom de 1 à 24 caractères et une taille facultative entre 50 et 220 cm.';
            } elseif ($action === 'create' && count($state['profiles']) >= 8) {
                $error = 'Le carnet peut contenir huit profils maximum.';
            } elseif ($action === 'edit' && (!isset($state['profiles'][$key]) || ($child && $key !== $active))) {
                $error = 'Profil indisponible.';
            } else {
                if ($action === 'create') {
                    $key = bin2hex(random_bytes(8));
                    $state['profiles'][$key] = ['favorites' => [], 'badges' => []];
                }
                $state['profiles'][$key]['name'] = $name;
                $state['profiles'][$key]['height'] = $height;
                $state['active'] = $key;
                $state['plan'] = [];
                $state['planSaved'] = false;
            }
        } elseif ($action === 'select' && isset($state['profiles'][$request->request->getString('profile')])) {
            $state['active'] = $request->request->getString('profile');
        } elseif ($action === 'height' && $child && $request->request->getString('profile') === $active && isset($state['profiles'][$active])) {
            $height = filter_var($request->request->getString('height'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>50,'max_range'=>220]]);
            if ($height === false) {
                $error = 'Indique une taille entre 50 et 220 cm.';
            } else {
                $state['profiles'][$active]['height'] = $height;
                $state['plan'] = [];
                $state['planSaved'] = false;
            }
        } elseif ($action === 'toggle' && $child && $request->request->getString('profile') === $active && isset($state['profiles'][$active], $items[$item])) {
            $favorites = $state['profiles'][$active]['favorites'];
            $state['profiles'][$active]['favorites'] = in_array($item, $favorites, true)
                ? array_values(array_diff($favorites, [$item])) : [...$favorites, $item];
            $state['plan'] = [];
                $state['planSaved'] = false;
        } elseif ($action === 'badge' && $child && $request->request->getString('profile') === $active && isset($state['profiles'][$active], FamilyNotebook::BADGES[$item])) {
            $state['profiles'][$active]['badges'] = array_values(array_unique([...$state['profiles'][$active]['badges'], $item]));
        } elseif ($action === 'plan' && !$child) {
            $summary = FamilyNotebook::summarize($state, $items);
            $state['plan'] = array_values(array_unique(array_filter($request->request->all('choices'), static fn($id) => is_string($id) && isset($summary[$id]) && $summary[$id]['status'] !== 'blocked')));
            $state['planSaved'] = true;
        } elseif ($action === 'delete' && !$child && isset($state['profiles'][$request->request->getString('profile')])) {
            unset($state['profiles'][$request->request->getString('profile')]);
            if (!isset($state['profiles'][$state['active']])) $state['active'] = array_key_first($state['profiles']);
            $state['plan'] = [];
                $state['planSaved'] = false;
        } elseif ($action === 'clear' && !$child) {
            $session->remove(FamilyNotebook::KEY);
            $state = $notebook->get($session);
        } else {
            $error = 'Cette action est indisponible. Choisissez un profil et réessayez.';
        }

        if (!$error) $notebook->save($session, $state);
        $profile = $state['profiles'][$state['active']] ?? null;
        if ($json) {
            $response = $this->json([
                'ok' => !$error, 'error' => $error,
                'saved' => $profile && in_array($item, $profile['favorites'], true),
                'count' => count($profile['favorites'] ?? []),
                'badge' => FamilyNotebook::BADGES[$item] ?? null,
            ], $error ? 400 : 200);
            $response->headers->set('Cache-Control', 'private, no-store');
            return $response;
        }
        $this->addFlash($error ? 'family_error' : 'family_success', $error ?? 'Carnet mis à jour.');
        if ($back === 'height' && $child) return $this->redirect($this->generateUrl('app_park').'#taille-enfant', 303);
        if ($back === 'park' && $child && isset($items[$item])) return $this->redirect($this->generateUrl('app_park').'#attraction-'.$item, 303);
        return $this->redirectToRoute('app_family', [], 303);
    }
}
