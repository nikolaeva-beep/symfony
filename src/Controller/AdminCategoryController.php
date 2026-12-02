<?php

namespace App\Controller;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/categories', name: 'admin_category_')]
final class AdminCategoryController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        return $this->render('admin/categories.html.twig', [
            'categories' => $entityManager->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function form(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger,
        FileUploader $fileUploader,
        ?Category $category = null,
    ): Response {
        $category ??= new Category();
        $form = $this->createForm(CategoryType::class, $category)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $baseSlug = $slugger->slug($category->getName())->lower()->toString();
            $category->setSlug($this->uniqueSlug($baseSlug, $category->getId(), $entityManager));
            $imageFile = $form->get('imageFile')->getData();
            $previousImage = null;
            if ($imageFile) {
                $previousImage = $category->getImage();
                $category->setImage($fileUploader->upload($imageFile, 'categories'));
            }
            $entityManager->persist($category);
            $entityManager->flush();
            $fileUploader->remove($previousImage);
            $this->addFlash('success', 'La catégorie a été enregistrée.');
            return $this->redirectToRoute('admin_category_index');
        }

        return $this->render('admin/category_form.html.twig', ['form' => $form, 'category' => $category]);
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(Category $category, Request $request, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete-category-'.$category->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
        if ($category->getCourses()->count() > 0) {
            $this->addFlash('error', 'Cette catégorie est utilisée par des cours et ne peut pas être supprimée.');
        } else {
            $entityManager->remove($category);
            $entityManager->flush();
            $this->addFlash('success', 'La catégorie a été supprimée.');
        }

        return $this->redirectToRoute('admin_category_index');
    }

    private function uniqueSlug(string $baseSlug, ?int $categoryId, EntityManagerInterface $entityManager): string
    {
        $baseSlug = $baseSlug !== '' ? $baseSlug : 'categorie';
        $baseSlug = mb_substr($baseSlug, 0, 160);
        $slug = $baseSlug;
        $suffix = 2;
        while ($existing = $entityManager->getRepository(Category::class)->findOneBy(['slug' => $slug])) {
            if ($existing->getId() === $categoryId) {
                break;
            }
            $suffixText = '-'.$suffix++;
            $slug = mb_substr($baseSlug, 0, 160 - mb_strlen($suffixText)).$suffixText;
        }

        return $slug;
    }
}
