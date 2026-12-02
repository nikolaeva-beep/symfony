<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Course;
use App\Entity\News;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_')]
final class AdminDashboardController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        return $this->render('admin/index.html.twig', [
            'courseCount' => $entityManager->getRepository(Course::class)->count([]),
            'newsCount' => $entityManager->getRepository(News::class)->count([]),
            'userCount' => $entityManager->getRepository(User::class)->count([]),
            'commentCount' => $entityManager->getRepository(Comment::class)->count([]),
        ]);
    }
}
