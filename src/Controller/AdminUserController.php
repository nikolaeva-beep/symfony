<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\AdminUserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_')]
final class AdminUserController extends AbstractController
{
    #[Route('/users', name: 'users', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $size = 20;
        $search = mb_substr(trim($request->query->getString('q')), 0, 100);
        $queryBuilder = $entityManager->getRepository(User::class)->createQueryBuilder('user')
            ->orderBy('user.createdAt', 'DESC');

        if ($search !== '') {
            $queryBuilder->andWhere('user.email LIKE :search OR user.firstName LIKE :search OR user.lastName LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        $total = (int) (clone $queryBuilder)->select('COUNT(user.id)')->getQuery()->getSingleScalarResult();
        $pages = max(1, (int) ceil($total / $size));
        $page = min($page, $pages);

        return $this->render('admin/adminuser.html.twig', [
            'users' => $queryBuilder->setFirstResult(($page - 1) * $size)->setMaxResults($size)->getQuery()->getResult(),
            'page' => $page,
            'pages' => $pages,
            'search' => $search,
        ]);
    }

    #[Route('/users/new', name: 'user_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $user = new User();
        $form = $this->createForm(AdminUserType::class, $user)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($entityManager->getRepository(User::class)->findOneBy(['email' => $user->getEmail()])) {
                $form->get('email')->addError(new FormError('Cette adresse e-mail est déjà utilisée.'));
            } else {
                $user->setPassword($passwordHasher->hashPassword($user, $form->get('plainPassword')->getData()));
                $entityManager->persist($user);
                $entityManager->flush();
                $this->addFlash('success', 'Le compte a été créé.');
                return $this->redirectToRoute('admin_users');
            }
        }

        return $this->render('admin/user_form.html.twig', ['form' => $form]);
    }

    #[Route('/users/{id}/promote', name: 'user_promote', methods: ['POST'])]
    public function promote(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'promote-user-'.$user->getId());
        if (!$this->isCurrentUser($user)) {
            $roles = $user->getRoles();
            $roles = $user->isAdmin() ? array_values(array_diff($roles, ['ROLE_ADMIN'])) : [...$roles, 'ROLE_ADMIN'];
            $user->setRoles($roles);
            $entityManager->flush();
            $this->addFlash('success', $user->isAdmin() ? "L'utilisateur est administrateur." : "Le rôle administrateur a été retiré.");
        }
        return $this->redirectToRoute('admin_users');
    }

    #[Route('/users/{id}/toggle', name: 'user_toggle', methods: ['POST'])]
    public function toggle(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->validateCsrf($request, 'toggle-user-'.$user->getId());
        if (!$this->isCurrentUser($user)) {
            $user->setActive(!$user->isActive());
            $entityManager->flush();
            $this->addFlash('success', $user->isActive() ? "Le compte est affiché et l'accès est activé." : "Le compte est masqué et l'accès est désactivé.");
        }
        return $this->redirectToRoute('admin_users');
    }

    private function isCurrentUser(User $user): bool
    {
        $currentUser = $this->getUser();

        return $currentUser instanceof User && $currentUser->getId() === $user->getId();
    }

    private function validateCsrf(Request $request, string $tokenId): void
    {
        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }
}
