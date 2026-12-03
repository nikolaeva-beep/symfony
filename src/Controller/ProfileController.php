<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\User;
use App\Form\PasswordChangeType;
use App\Form\ProfileType;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/profile', name: 'profile_')]
final class ProfileController extends AbstractController
{
    #[Route('', name: 'show', methods: ['GET'])]
    public function show(): Response
    {
        return $this->render('profile/show.html.twig');
    }

    #[Route('/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, EntityManagerInterface $entityManager, FileUploader $fileUploader): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(ProfileType::class, $user)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $duplicate = $entityManager->getRepository(User::class)->findOneBy(['email' => $user->getEmail()]);
            if ($duplicate && $duplicate->getId() !== $user->getId()) {
                $form->get('email')->addError(new FormError('Cette adresse e-mail est déjà utilisée.'));
            } else {
                $avatarFile = $form->get('avatarFile')->getData();
                $previousAvatar = null;
                if ($avatarFile) {
                    $previousAvatar = $user->getAvatar();
                    $user->setAvatar($fileUploader->upload($avatarFile, 'avatars'));
                }
                $entityManager->flush();
                $fileUploader->remove($previousAvatar);
                $this->addFlash('success', 'Votre profil a été mis à jour.');
                return $this->redirectToRoute('profile_show');
            }
        }

        return $this->render('profile/edit.html.twig', ['form' => $form]);
    }

    #[Route('/password', name: 'password', methods: ['GET', 'POST'])]
    public function password(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(PasswordChangeType::class)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $oldPassword = $form->get('oldPassword')->getData();
            if (!is_string($oldPassword) || !$passwordHasher->isPasswordValid($user, $oldPassword)) {
                $form->get('oldPassword')->addError(new FormError('Le mot de passe actuel est incorrect.'));
            } else {
                $user->setPassword($passwordHasher->hashPassword($user, $form->get('plainPassword')->getData()));
                $entityManager->flush();
                $this->addFlash('success', 'Votre mot de passe a été modifié.');
                return $this->redirectToRoute('profile_show');
            }
        }

        return $this->render('profile/password.html.twig', ['form' => $form]);
    }

    #[Route('/comments/{id}/delete', name: 'comment_delete', methods: ['POST'])]
    public function deleteComment(Comment $comment, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($comment->getUser() !== $this->getUser() || !$this->isCsrfTokenValid('delete-comment-'.$comment->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $entityManager->remove($comment);
        $entityManager->flush();
        $this->addFlash('success', 'Votre commentaire a été supprimé.');
        return $this->redirectToRoute('profile_show');
    }
}
