<?php

namespace App\Controller;

use App\Entity\Attraction;
use App\Form\AttractionType;
use App\Repository\AttractionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/attraction')]
#[IsGranted('ROLE_ADMIN')]
final class AttractionController extends AbstractController
{
    #[Route(name: 'app_attraction_index', methods: ['GET'])]
    public function index(AttractionRepository $attractionRepository): Response
    {
        return $this->render('attraction/index.html.twig', [
            'attractions' => $attractionRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'app_attraction_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $attraction = new Attraction();
        $form = $this->createForm(AttractionType::class, $attraction);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->has('imageFile') ? $form->get('imageFile')->getData() : null;
            if ($imageFile) {
                $newFilename = 'attr_'.bin2hex(random_bytes(12)).'.'.$imageFile->guessExtension();
                $imageFile->move($this->getParameter('kernel.project_dir') . '/public/uploads', $newFilename);
                $attraction->setImage('uploads/'.$newFilename);
            }

            $entityManager->persist($attraction);
            $entityManager->flush();

            $this->addFlash('admin_attraction_success', 'Attraction enregistrée. Les données publiques sont actualisées.');
            return $this->redirectToRoute('app_attraction_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('attraction/new.html.twig', [
            'attraction' => $attraction,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_attraction_show', methods: ['GET'])]
    public function show(Attraction $attraction): Response
    {
        return $this->render('attraction/show.html.twig', [
            'attraction' => $attraction,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_attraction_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Attraction $attraction, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AttractionType::class, $attraction);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $imageFile */
            $imageFile = $form->has('imageFile') ? $form->get('imageFile')->getData() : null;
            if ($imageFile) {
                $newFilename = 'attr_'.bin2hex(random_bytes(12)).'.'.$imageFile->guessExtension();
                $imageFile->move($this->getParameter('kernel.project_dir') . '/public/uploads', $newFilename);
                $attraction->setImage('uploads/'.$newFilename);
            }

            $entityManager->flush();

            $this->addFlash('admin_attraction_success', 'Attraction enregistrée. Les données publiques sont actualisées.');
            return $this->redirectToRoute('app_attraction_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('attraction/edit.html.twig', [
            'attraction' => $attraction,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_attraction_delete', methods: ['POST'])]
    public function delete(Request $request, Attraction $attraction, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$attraction->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($attraction);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_attraction_index', [], Response::HTTP_SEE_OTHER);
    }
}
