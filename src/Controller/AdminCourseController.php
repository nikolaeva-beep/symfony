<?php

namespace App\Controller;

use App\Entity\Course;
use App\Form\CourseType;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin', name: 'admin_')]
final class AdminCourseController extends AbstractController
{
    #[Route('/courses', name: 'courses', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $size = 15;
        $search = mb_substr(trim($request->query->getString('q')), 0, 100);
        $queryBuilder = $entityManager->getRepository(Course::class)->createQueryBuilder('course')
            ->leftJoin('course.category', 'category')
            ->addSelect('category')
            ->orderBy('course.createdAt', 'DESC');

        if ($search !== '') {
            $queryBuilder->andWhere('course.title LIKE :search OR course.summary LIKE :search OR category.name LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        $total = (int) (clone $queryBuilder)->select('COUNT(course.id)')->getQuery()->getSingleScalarResult();

        return $this->render('admin/courses.html.twig', [
            'courses' => $queryBuilder->setFirstResult(($page - 1) * $size)->setMaxResults($size)->getQuery()->getResult(),
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $size)),
            'search' => $search,
        ]);
    }

    #[Route('/courses/new', name: 'course_new', methods: ['GET', 'POST'])]
    #[Route('/courses/{id}/edit', name: 'course_edit', methods: ['GET', 'POST'])]
    public function form(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        FileUploader $fileUploader,
        ?Course $course = null,
    ): Response {
        $course ??= new Course();
        $form = $this->createForm(CourseType::class, $course)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $baseSlug = $slugger->slug($course->getTitle())->lower()->toString();
            $course->setSlug($this->uniqueSlug($baseSlug, $course->getId(), $entityManager));
            $imageFile = $form->get('imageFile')->getData();
            $programFile = $form->get('programFile')->getData();
            $previousImage = null;
            $previousProgram = null;
            if ($imageFile) {
                $previousImage = $course->getImage();
                $course->setImage($fileUploader->upload($imageFile, 'courses'));
            }
            if ($programFile) {
                $previousProgram = $course->getProgram();
                $course->setProgram($fileUploader->upload($programFile, 'programs'));
            }
            $entityManager->persist($course);
            $entityManager->flush();
            $fileUploader->remove($previousImage);
            $fileUploader->remove($previousProgram);
            $this->addFlash('success', 'Le cours a été enregistré.');
            return $this->redirectToRoute('admin_courses');
        }

        return $this->render('admin/course_form.html.twig', ['form' => $form, 'course' => $course]);
    }

    #[Route('/courses/{id}/toggle', name: 'course_toggle', methods: ['POST'])]
    public function toggle(Course $course, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'course-'.$course->getId());
        $course->setPublished(!$course->isPublished());
        $entityManager->flush();
        $this->addFlash('success', $course->isPublished() ? 'Le cours est publié.' : 'Le cours est masqué.');
        return $this->redirectToRoute('admin_courses');
    }

    #[Route('/courses/{id}/delete', name: 'course_delete', methods: ['POST'])]
    public function delete(Course $course, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'delete-course-'.$course->getId());
        $entityManager->remove($course);
        $entityManager->flush();
        $this->addFlash('success', 'Le cours et ses avis ont été supprimés.');
        return $this->redirectToRoute('admin_courses');
    }

    private function validateCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }

    private function uniqueSlug(string $baseSlug, ?int $courseId, EntityManagerInterface $entityManager): string
    {
        $baseSlug = mb_substr($baseSlug !== '' ? $baseSlug : 'course', 0, 200);
        $slug = $baseSlug;
        $suffix = 2;
        while ($existing = $entityManager->getRepository(Course::class)->findOneBy(['slug' => $slug])) {
            if ($existing->getId() === $courseId) {
                break;
            }
            $suffixText = '-'.$suffix++;
            $slug = mb_substr($baseSlug, 0, 200 - mb_strlen($suffixText)).$suffixText;
        }

        return $slug;
    }
}
