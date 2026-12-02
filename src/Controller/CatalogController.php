<?php

namespace App\Controller;

use App\Entity\Category;
use App\Entity\Comment;
use App\Entity\Course;
use App\Entity\News;
use App\Form\CommentType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CatalogController extends AbstractController
{
    #[Route('/courses', name: 'course_index', methods: ['GET'])]
    public function courses(Request $request, EntityManagerInterface $entityManager): Response
    {
        $categorySlug = $request->query->get('category');
        $category = $categorySlug ? $entityManager->getRepository(Category::class)->findOneBy(['slug' => $categorySlug]) : null;

        $queryBuilder = $entityManager->getRepository(Course::class)->createQueryBuilder('course')
            ->andWhere('course.published = :published')
            ->setParameter('published', true)
            ->orderBy('course.createdAt', 'DESC');

        if ($categorySlug !== null) {
            $queryBuilder->andWhere('course.category = :category')->setParameter('category', $category);
        }

        $page = max(1, $request->query->getInt('page', 1));
        $pageSize = 9;
        $total = (int) (clone $queryBuilder)->select('COUNT(course.id)')->getQuery()->getSingleScalarResult();
        $courses = $queryBuilder->setFirstResult(($page - 1) * $pageSize)->setMaxResults($pageSize)->getQuery()->getResult();

        return $this->render('course/index.html.twig', [
            'courses' => $courses,
            'categories' => $entityManager->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
            'selectedCategory' => $category,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $pageSize)),
        ]);
    }

    #[Route('/courses/{slug}', name: 'course_show', methods: ['GET'])]
    public function show(string $slug, EntityManagerInterface $entityManager): Response
    {
        $course = $entityManager->getRepository(Course::class)->findOneBy(['slug' => $slug]);
        if (!$course || (!$course->isPublished() && !$this->isGranted('ROLE_ADMIN'))) {
            throw $this->createNotFoundException('Ce cours est introuvable.');
        }

        return $this->renderCourse($course, $entityManager, $this->createForm(CommentType::class, new Comment()));
    }

    #[Route('/courses/{slug}/comments', name: 'course_add_comment', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function addComment(string $slug, Request $request, EntityManagerInterface $entityManager): Response
    {
        $course = $entityManager->getRepository(Course::class)->findOneBy(['slug' => $slug, 'published' => true]);
        if (!$course) {
            throw $this->createNotFoundException('Ce cours est introuvable.');
        }

        $comment = new Comment();
        $form = $this->createForm(CommentType::class, $comment)->handleRequest($request);
        $existingComment = $entityManager->getRepository(Comment::class)->findOneBy([
            'course' => $course,
            'user' => $this->getUser(),
        ]);

        if ($existingComment) {
            $this->addFlash('error', 'Vous avez déjà laissé un avis pour ce cours.');
            return $this->redirectToRoute('course_show', ['slug' => $course->getSlug(), '_fragment' => 'comments']);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $comment->setCourse($course)->setUser($this->getUser());
            $entityManager->persist($comment);
            $entityManager->flush();
            $this->addFlash('success', 'Merci pour votre avis !');
            return $this->redirectToRoute('course_show', ['slug' => $course->getSlug(), '_fragment' => 'comments']);
        }

        return $this->renderCourse($course, $entityManager, $form);
    }

    private function renderCourse(Course $course, EntityManagerInterface $entityManager, \Symfony\Component\Form\FormInterface $form): Response
    {
        $comments = $entityManager->getRepository(Comment::class)->findBy(
            ['course' => $course, 'published' => true],
            ['createdAt' => 'DESC'],
        );
        $averageRating = $entityManager->getRepository(Comment::class)->createQueryBuilder('comment')
            ->select('AVG(comment.rating)')
            ->andWhere('comment.course = :course')->andWhere('comment.published = true')
            ->setParameter('course', $course)->getQuery()->getSingleScalarResult();

        return $this->render('course/course.html.twig', [
            'course' => $course,
            'comments' => $comments,
            'averageRating' => $averageRating !== null ? round((float) $averageRating * 2) / 2 : null,
            'commentForm' => $form,
            'hasCommented' => $this->getUser() ? (bool) $entityManager->getRepository(Comment::class)->findOneBy([
                'course' => $course,
                'user' => $this->getUser(),
            ]) : false,
        ]);
    }

    #[Route('/news', name: 'news_index', methods: ['GET'])]
    public function news(Request $request, EntityManagerInterface $entityManager): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $pageSize = 4;
        $repository = $entityManager->getRepository(News::class);
        $total = $repository->count(['published' => true]);
        $items = $repository->findBy(['published' => true], ['createdAt' => 'DESC'], $pageSize, ($page - 1) * $pageSize);

        return $this->render('news/index.html.twig', [
            'news' => $items,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $pageSize)),
        ]);
    }
}
