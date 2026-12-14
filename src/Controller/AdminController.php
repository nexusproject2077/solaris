<?php

namespace App\Controller;

use App\Repository\AttractionRepository;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    #[Route('/', name: 'app_admin_dashboard')]
    public function index(
        AttractionRepository $attractionRepo,
        ProductRepository $productRepo,
        OrderRepository $orderRepo
    ): Response {
        $orders = $orderRepo->findBy([], ['createdAt' => 'DESC']);
        $chiffreAffaires = 0;
        foreach ($orders as $order) {
            $chiffreAffaires += $order->getTotal();
        }

        return $this->render('admin/index.html.twig', [
            'attractionsCount' => count($attractionRepo->findAll()),
            'productsCount' => count($productRepo->findAll()),
            'orders' => $orders,
            'chiffreAffaires' => $chiffreAffaires,
        ]);
    }
}
