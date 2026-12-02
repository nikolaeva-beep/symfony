<?php

namespace App\Controller;

use App\Entity\News;
use App\Form\NewsType;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin', name: 'admin_')]
final class AdminNewsController extends AbstractController
{
    #[Route('/news', name: 'news', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $size = 15;
        $search = mb_substr(trim($request->query->getString('q')), 0, 100);
        $queryBuilder = $entityManager->getRepository(News::class)->createQueryBuilder('news')
            ->orderBy('news.createdAt', 'DESC');

        if ($search !== '') {
            $queryBuilder->andWhere('news.name LIKE :search OR news.content LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        $total = (int) (clone $queryBuilder)->select('COUNT(news.id)')->getQuery()->getSingleScalarResult();

        return $this->render('admin/news.html.twig', [
            'news' => $queryBuilder->setFirstResult(($page - 1) * $size)->setMaxResults($size)->getQuery()->getResult(),
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $size)),
            'search' => $search,
        ]);
    }

    #[Route('/news/new', name: 'news_new', methods: ['GET', 'POST'])]
    #[Route('/news/{id}/edit', name: 'news_edit', methods: ['GET', 'POST'])]
    public function form(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        FileUploader $fileUploader,
        ?News $item = null,
    ): Response {
        $item ??= new News();
        $form = $this->createForm(NewsType::class, $item)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $baseSlug = $slugger->slug($item->getName())->lower()->toString();
            $item->setSlug($this->uniqueSlug($baseSlug, $item->getId(), $entityManager));
            $imageFile = $form->get('imageFile')->getData();
            $previousImage = null;
            if ($imageFile) {
                $previousImage = $item->getImage();
                $item->setImage($fileUploader->upload($imageFile, 'news'));
            }
            $entityManager->persist($item);
            $entityManager->flush();
            $fileUploader->remove($previousImage);
            $this->addFlash('success', "L'actualité a été enregistrée.");
            return $this->redirectToRoute('admin_news');
        }

        return $this->render('admin/news_form.html.twig', ['form' => $form, 'item' => $item]);
    }

    #[Route('/news/{id}/toggle', name: 'news_toggle', methods: ['POST'])]
    public function toggle(News $item, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'news-'.$item->getId());
        $item->setPublished(!$item->isPublished());
        $entityManager->flush();
        $this->addFlash('success', $item->isPublished() ? "L'actualité est publiée." : "L'actualité est masquée.");
        return $this->redirectToRoute('admin_news');
    }

    #[Route('/news/{id}/delete', name: 'news_delete', methods: ['POST'])]
    public function delete(News $item, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'delete-news-'.$item->getId());
        $entityManager->remove($item);
        $entityManager->flush();
        $this->addFlash('success', "L'actualité a été supprimée.");
        return $this->redirectToRoute('admin_news');
    }

    private function validateCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }

    private function uniqueSlug(string $baseSlug, ?int $itemId, EntityManagerInterface $entityManager): string
    {
        $baseSlug = mb_substr($baseSlug !== '' ? $baseSlug : 'actualite', 0, 200);
        $slug = $baseSlug;
        $suffix = 2;
        while ($existing = $entityManager->getRepository(News::class)->findOneBy(['slug' => $slug])) {
            if ($existing->getId() === $itemId) {
                break;
            }
            $suffixText = '-'.$suffix++;
            $slug = mb_substr($baseSlug, 0, 200 - mb_strlen($suffixText)).$suffixText;
        }

        return $slug;
    }
}
