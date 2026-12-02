<?php

namespace App\Controller;

use App\Entity\Level;
use App\Form\LevelType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/levels', name: 'admin_level_')]
final class AdminLevelController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        return $this->render('admin/levels.html.twig', [
            'levels' => $entityManager->getRepository(Level::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function form(Request $request, EntityManagerInterface $entityManager, ?Level $level = null): Response
    {
        $level ??= new Level();
        $form = $this->createForm(LevelType::class, $level)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $entityManager->getRepository(Level::class)->findOneBy(['name' => $level->getName()]);
            if ($duplicate && $duplicate->getId() !== $level->getId()) {
                $form->get('name')->addError(new FormError('Un niveau porte déjà ce nom.'));
            } else {
                $entityManager->persist($level);
                $entityManager->flush();
                $this->addFlash('success', 'Le niveau a été enregistré.');
                return $this->redirectToRoute('admin_level_index');
            }
        }

        return $this->render('admin/level_form.html.twig', ['form' => $form, 'level' => $level]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(Level $level, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete-level-'.$level->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
        if ($level->getCourses()->count() > 0) {
            $this->addFlash('error', 'Ce niveau est utilisé par des cours et ne peut pas être supprimé.');
        } else {
            $entityManager->remove($level);
            $entityManager->flush();
            $this->addFlash('success', 'Le niveau a été supprimé.');
        }

        return $this->redirectToRoute('admin_level_index');
    }
}
