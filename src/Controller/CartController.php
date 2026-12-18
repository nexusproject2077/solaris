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
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        $data = $this->cartData($request, $productRepository);

        return $this->render('cart/index.html.twig', $this->page($request, 'Mon panier') + $data + [
            'visit' => [],
            'visit_date' => \App\Service\VisitDate::parse((string) $request->getSession()->get('solaris_visit_wish', '')),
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
    public function payment(Request $request, ProductRepository $products, \App\Service\FamilyNotebook $notebook, \App\Service\ParkCatalog $catalog): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        $data = $this->cartData($request, $products);
        if (!$data['items']) {
            return $this->redirectToRoute('app_cart');
        }

        $visitDate = (string) $request->getSession()->get('solaris_visit_wish', '');
        if (!\App\Service\VisitDate::parse($visitDate)) {
            $this->addFlash('ticket_selection_error', 'Choisissez la date et les billets avant de continuer.');
            return $this->redirectToRoute('app_tickets');
        }

        return $this->render('cart/payment.html.twig', $this->page($request, 'Récapitulatif de votre réservation') + $data + [
            'family_plan' => $notebook->snapshot($request->getSession(), $catalog->items()),
            'source' => 'cart',
            'visit' => [],
            'completed' => false,
            'visit_date' => $visitDate,
        ]);
    }

    #[Route('/visite/paiement', name: 'app_visit_payment', methods: ['GET', 'POST'])]
    public function visitPayment(Request $request): Response
    {
        return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(Product $product, Request $request): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        $session = $request->getSession();
        if (!\App\Service\VisitDate::parse((string) $session->get('solaris_visit_wish', ''))) {
            $this->addFlash('ticket_selection_error', 'Choisissez la date et les billets ensemble.');
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }
        $panier = $session->get('panier', []);
        $id = $product->getId();

        if (!$this->isCsrfTokenValid('cart_add'.$id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton invalide.');
        }
        if (!in_array($product->getCategorie(), ['billet', 'pass'], true)) {
            return $this->redirectToRoute('app_tickets');
        }
        $quantity = filter_var($request->request->getString('quantity', '1'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>20]]);
        $newQuantity = ($panier[$id] ?? 0) + ($quantity ?: 0);
        if (!$quantity || $newQuantity > 20 || ($product->getStock() !== null && $newQuantity > $product->getStock())) {
            $this->addFlash('payment_error', 'Quantité indisponible. Vérifiez le stock ou choisissez moins de billets.');
            return $this->redirectToRoute('app_cart');
        }
        $panier[$id] = $newQuantity;
        $session->set('panier', $panier);

        $this->addFlash('success', $product->getNom() . ' a été ajouté à votre panier !');

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/supprimer/{id}', name: 'app_cart_remove', methods: ['POST'])]
    public function remove(Product $product, Request $request): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        $session = $request->getSession();
        $panier = $session->get('panier', []);
        $id = $product->getId();

        if (!$this->isCsrfTokenValid('cart_remove'.$id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton invalide.');
        }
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
        EntityManagerInterface $em,
        \App\Service\FamilyNotebook $notebook,
        \App\Service\ParkCatalog $catalog
    ): Response {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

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
        $date = \App\Service\VisitDate::parse($dateVisite);
        if (!$date || $dateVisite !== $session->get('solaris_visit_wish', '')) {
            $this->addFlash('ticket_selection_error', 'Vérifiez votre date et vos billets avant de finaliser.');
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        $plan = $notebook->snapshot($session, $catalog->items());
        $order = $em->wrapInTransaction(function () use ($em, $data, $date, $plan): ?Order {
            $entries = $data['items'];
            usort($entries, static fn($a,$b) => $a['product']->getId() <=> $b['product']->getId());
            foreach ($entries as $entry) {
                $product = $entry['product'];
                $em->refresh($product, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
                if (!in_array($product->getCategorie(), ['billet','pass'], true) || $entry['quantite'] < 1 || $entry['quantite'] > 20 || $product->getPrix() < 0 || ($product->getStock() !== null && $entry['quantite'] > $product->getStock())) return null;
            }
            $order = (new Order())->setUser($this->getUser())
                ->setReference('SOL-'.strtoupper(bin2hex(random_bytes(8))))
                ->setCreatedAt(new \DateTimeImmutable())->setStatut('Enregistrée')->setDateVisite($date)->setFamilyPlan($plan);
            $total = 0;
            foreach ($entries as $entry) {
                $product = $entry['product'];
                $quantity = $entry['quantite'];
                $item = (new OrderItem())->setProduct($product)->setQuantite($quantity)->setPrixUnitaire($product->getPrix());
                $order->addOrderItem($item);
                $total += $quantity * $product->getPrix();
                if ($product->getStock() !== null) $product->setStock($product->getStock() - $quantity);
                $em->persist($item);
            }
            $order->setTotal(round($total, 2));
            $em->persist($order);
            return $order;
        });
        if (!$order) {
            $this->addFlash('payment_error', 'Un billet n’est plus disponible dans cette quantité. Modifiez votre panier.');
            return $this->redirectToRoute('app_cart');
        }

        $session->remove('panier');

        $session->set('solaris_last_order', $order->getReference());

        return $this->redirectToRoute('app_payment_success', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/paiement/confirmation', name: 'app_payment_success', methods: ['GET'])]
    #[Route('/reservation/confirmation', name: 'app_reservation_confirmation', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function orderConfirmation(Request $request): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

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
        return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/apercu', name: 'app_cart_drawer', methods: ['GET'])]
    public function drawer(Request $request, ProductRepository $products): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        $response = $this->render('cart/_drawer_content.html.twig', $this->page($request, 'Panier') + $this->cartData($request, $products) + [
            'visit' => [],
        ]);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    #[Route('/mes-commandes', name: 'app_my_orders')]
    #[IsGranted('ROLE_USER')]
    public function myOrders(Request $request): Response
    {
        if ($request->getSession()->get('parcours_mode', 'monument') === 'explorateur') {
            return $this->redirectToRoute('app_tickets', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('cart/orders.html.twig', $this->page($request, 'Mes commandes') + [
            'orders' => $this->getUser()->getOrders(),
        ]);
    }
}
