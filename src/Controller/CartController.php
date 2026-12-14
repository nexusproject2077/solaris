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
        $session = $request->getSession();
        $mode = $session->get('parcours_mode', 'explorateur');
        $panier = $session->get('panier', []);

        $panierComplet = [];
        $total = 0;

        foreach ($panier as $id => $quantite) {
            $product = $productRepository->find($id);
            if ($product) {
                $panierComplet[] = [
                    'product' => $product,
                    'quantite' => $quantite,
                ];
                $total += $product->getPrix() * $quantite;
            }
        }

        return $this->render('cart/index.html.twig', [
            'mode' => $mode,
            'items' => $panierComplet,
            'total' => $total,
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
        $panier = $session->get('panier', []);

        if (empty($panier)) {
            return $this->redirectToRoute('app_home');
        }

        $order = new Order();
        $order->setUser($this->getUser());
        $order->setReference('SOL-' . strtoupper(uniqid()));
        $order->setCreatedAt(new \DateTimeImmutable());
        $order->setStatut('Payée (Simulée)');

        $dateVisite = $request->request->get('date_visite');
        if ($dateVisite) {
            $order->setDateVisite(new \DateTimeImmutable($dateVisite));
        }

        $total = 0;

        foreach ($panier as $id => $quantite) {
            $product = $productRepository->find($id);
            if ($product) {
                $item = new OrderItem();
                $item->setCommande($order);
                $item->setProduct($product);
                $item->setQuantite($quantite);
                $item->setPrixUnitaire($product->getPrix());

                $total += $product->getPrix() * $quantite;
                $em->persist($item);
            }
        }

        $order->setTotal($total);
        $em->persist($order);
        $em->flush();

        $session->remove('panier');

        $this->addFlash('success', 'Commande ' . $order->getReference() . ' confirmée !');

        return $this->redirectToRoute('app_my_orders');
    }

    #[Route('/mes-commandes', name: 'app_my_orders')]
    #[IsGranted('ROLE_USER')]
    public function myOrders(Request $request): Response
    {
        return $this->render('cart/orders.html.twig', [
            'mode' => $request->getSession()->get('parcours_mode', 'explorateur'),
            'orders' => $this->getUser()->getOrders(),
        ]);
    }
}
