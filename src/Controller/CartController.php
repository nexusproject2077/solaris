<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/panier')]
final class CartController extends AbstractController
{
    #[Route('/', name: 'app_cart')]
    public function index(Request $request, ProductRepository $productRepository): Response
    {
        $data = $this->cartData($request, $productRepository);

        return $this->render('cart/index.html.twig', $this->page($request, 'Mon panier') + $data + [
            'visit' => $request->getSession()->get('child_ticket_selection', []),
        ]);
    }

    private function page(Request $request, string $title): array
    {
        return [
            'mode' => $request->getSession()->get('parcours_mode', 'monument'),
            'page_section' => 'checkout',
            'page_title' => $title,
        ];
    }

    private function cartData(Request $request, ProductRepository $products): array
    {
        $items = [];
        $total = 0;
        foreach ($request->getSession()->get('panier', []) as $id => $quantity) {
            $product = $products->find($id);
            if ($product && $quantity > 0) {
                $items[] = ['product' => $product, 'quantite' => $quantity];
                $total += $product->getPrix() * $quantity;
            }
        }

        return ['items' => $items, 'total' => $total];
    }

    #[Route('/paiement', name: 'app_cart_payment', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function payment(Request $request, ProductRepository $products): Response
    {
        $data = $this->cartData($request, $products);
        if (!$data['items']) {
            return $this->redirectToRoute('app_cart');
        }

        return $this->render('cart/payment.html.twig', $this->page($request, 'Récapitulatif et paiement') + $data + [
            'source' => 'cart',
            'visit' => [],
            'completed' => false,
        ]);
    }

    #[Route('/visite/paiement', name: 'app_visit_payment', methods: ['GET', 'POST'])]
    public function visitPayment(Request $request): Response
    {
        $session = $request->getSession();
        $visit = $session->get('child_ticket_selection', []);
        if (!$visit || !isset($visit['total'], $visit['date'], $visit['plan'])) {
            return $this->redirectToRoute('app_cart');
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('visit_payment', $request->request->getString('_token'))) {
                $this->addFlash('payment_error', 'La session a expiré. Réessayez.');
            } elseif ($visit['date'] < (new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris')))->format('Y-m-d')) {
                $this->addFlash('payment_error', 'La date de visite est passée. Modifiez la sélection.');
            } elseif (empty($visit['completed'])) {
                $visit['completed'] = true;
                $visit['reference'] = 'SOL-' . strtoupper(bin2hex(random_bytes(6)));
                $session->set('child_ticket_selection', $visit);
            }

            return $this->redirectToRoute(!empty($visit['completed']) ? 'app_visit_payment_success' : 'app_visit_payment', [], Response::HTTP_SEE_OTHER);
        }

        if (!empty($visit['completed'])) {
            return $this->redirectToRoute('app_visit_confirmation');
        }

        return $this->render('cart/payment.html.twig', $this->page($request, 'Récapitulatif et paiement') + [
            'source' => 'visit',
            'visit' => $visit,
            'items' => [],
            'total' => $visit['total'],
            'completed' => !empty($visit['completed']),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add')]
    public function add(Product $product, Request $request): Response
    {
        $session = $request->getSession();
        $panier = $session->get('panier', []);
        $id = $product->getId();

        $panier[$id] = ($panier[$id] ?? 0) + 1;
        $session->set('panier', $panier);

        $this->addFlash('success', $product->getNom() . ' a été ajouté à votre panier !');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/supprimer/{id}', name: 'app_cart_remove')]
    public function remove(Product $product, Request $request): Response
    {
        $session = $request->getSession();
        $panier = $session->get('panier', []);
        $id = $product->getId();

        if (!empty($panier[$id])) {
            unset($panier[$id]);
        }

        $session->set('panier', $panier);

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/valider', name: 'app_cart_checkout', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function checkout(
        Request $request,
        ProductRepository $productRepository,
        EntityManagerInterface $em
    ): Response {
        $session = $request->getSession();
        if (!$this->isCsrfTokenValid('cart_payment', $request->request->getString('_token'))) {
            $this->addFlash('payment_error', 'La session a expiré. Réessayez.');
            return $this->redirectToRoute('app_cart_payment', [], Response::HTTP_SEE_OTHER);
        }

        $data = $this->cartData($request, $productRepository);
        if (!$data['items']) {
            return $this->redirectToRoute('app_cart');
        }

        $dateVisite = $request->request->getString('date_visite');
        $timezone = new \DateTimeZone('Europe/Paris');
        $date = null;
        if ($dateVisite !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $dateVisite, $timezone);
            if (!$date || $date->format('Y-m-d') !== $dateVisite || $date < new \DateTimeImmutable('today', $timezone)) {
                $this->addFlash('payment_error', 'Choisissez une date de visite valide et non passée.');
                return $this->redirectToRoute('app_cart_payment', [], Response::HTTP_SEE_OTHER);
            }
        }

        $order = new Order();
        $order->setUser($this->getUser());
        $order->setReference('SOL-' . strtoupper(bin2hex(random_bytes(8))));
        $order->setCreatedAt(new \DateTimeImmutable());
        $order->setStatut('Payée (Simulée)');
        $order->setDateVisite($date);

        $total = $data['total'];
        foreach ($data['items'] as $entry) {
            $item = new OrderItem();
            $item->setCommande($order);
            $item->setProduct($entry['product']);
            $item->setQuantite($entry['quantite']);
            $item->setPrixUnitaire($entry['product']->getPrix());
            $em->persist($item);
        }

        $order->setTotal($total);
        $em->persist($order);
        $em->flush();

        $session->remove('panier');

        $session->set('solaris_last_order', $order->getReference());

        return $this->redirectToRoute('app_payment_success', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/paiement/confirmation', name: 'app_payment_success', methods: ['GET'])]
    #[Route('/reservation/confirmation', name: 'app_reservation_confirmation', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function orderConfirmation(Request $request): Response
    {
        $reference = $request->getSession()->get('solaris_last_order');
        $order = null;
        foreach ($this->getUser()->getOrders() as $candidate) {
            if ($candidate->getReference() === $reference) {
                $order = $candidate;
                break;
            }
        }
        if (!$order) {
            return $this->redirectToRoute('app_my_orders');
        }

        $kind = $request->attributes->get('_route') === 'app_payment_success' ? 'payment' : 'reservation';

        return $this->render('public/confirmation.html.twig', array_replace($this->page($request, 'Confirmation'), ['page_section' => 'confirmation']) + [
            'kind' => $kind,
            'reference' => $order->getReference(),
            'visit_date' => $order->getDateVisite(),
            'reservation_route' => 'app_reservation_confirmation',
            'account_route' => 'app_profile',
        ]);
    }

    #[Route('/visite/paiement/confirmation', name: 'app_visit_payment_success', methods: ['GET'])]
    #[Route('/visite/confirmation', name: 'app_visit_confirmation', methods: ['GET'])]
    public function visitConfirmation(Request $request): Response
    {
        $session = $request->getSession();
        $visit = $session->get('child_ticket_selection', []);
        if (empty($visit['completed'])) {
            return $this->redirectToRoute('app_visit_payment');
        }
        if (empty($visit['reference'])) {
            $visit['reference'] = 'SOL-' . strtoupper(bin2hex(random_bytes(6)));
            $session->set('child_ticket_selection', $visit);
        }
        $kind = $request->attributes->get('_route') === 'app_visit_payment_success' ? 'payment' : 'reservation';

        return $this->render('public/confirmation.html.twig', array_replace($this->page($request, 'Confirmation de visite'), ['page_section' => 'confirmation']) + [
            'kind' => $kind,
            'reference' => $visit['reference'],
            'visit_date' => $visit['date'],
            'reservation_route' => 'app_visit_confirmation',
            'account_route' => 'app_profile',
            'session_visit' => true,
        ]);
    }

    #[Route('/apercu', name: 'app_cart_drawer', methods: ['GET'])]
    public function drawer(Request $request, ProductRepository $products): Response
    {
        $response = $this->render('cart/_drawer_content.html.twig', $this->page($request, 'Panier') + $this->cartData($request, $products) + [
            'visit' => $request->getSession()->get('child_ticket_selection', []),
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    #[Route('/mes-commandes', name: 'app_my_orders')]
    #[IsGranted('ROLE_USER')]
    public function myOrders(Request $request): Response
    {
        return $this->render('cart/orders.html.twig', $this->page($request, 'Mes commandes') + [
            'orders' => $this->getUser()->getOrders(),
        ]);
    }
}
