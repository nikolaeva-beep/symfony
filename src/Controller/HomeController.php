<?php

namespace App\Controller;

use App\Entity\Course;
use App\Entity\News;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        return $this->render('home/index.html.twig', [
            'courses' => $entityManager->getRepository(Course::class)->findBy(['published' => true], ['createdAt' => 'DESC'], 4),
            'news' => $entityManager->getRepository(News::class)->findBy(['published' => true], ['createdAt' => 'DESC'], 4),
        ]);
    }
}
