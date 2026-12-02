<?php

namespace App\Controller;

use App\Entity\News;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class NewsController extends AbstractController
{
    #[Route('/news/{slug}', name: 'news_show', methods: ['GET'])]
    public function show(string $slug, \Doctrine\ORM\EntityManagerInterface $entityManager): Response
    {
        $news = $entityManager->getRepository(News::class)->findOneBy(['slug' => $slug, 'published' => true]);
        if (!$news) {
            throw $this->createNotFoundException('Cette actualité est introuvable.');
        }

        return $this->render('news/show.html.twig', ['item' => $news]);
    }
}
