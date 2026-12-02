<?php

namespace App\Controller;

use App\Entity\Comment;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin', name: 'admin_')]
final class AdminCommentController extends AbstractController
{
    #[Route('/comments', name: 'comments', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $entityManager): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $size = 20;
        $search = mb_substr(trim($request->query->getString('q')), 0, 100);
        $queryBuilder = $entityManager->getRepository(Comment::class)->createQueryBuilder('comment')
            ->leftJoin('comment.user', 'user')->addSelect('user')
            ->leftJoin('comment.course', 'course')->addSelect('course')
            ->orderBy('comment.createdAt', 'DESC');

        if ($search !== '') {
            $queryBuilder->andWhere('comment.content LIKE :search OR user.email LIKE :search OR user.firstName LIKE :search OR course.title LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        $total = (int) (clone $queryBuilder)->select('COUNT(comment.id)')->getQuery()->getSingleScalarResult();

        return $this->render('admin/comments.html.twig', [
            'comments' => $queryBuilder->setFirstResult(($page - 1) * $size)->setMaxResults($size)->getQuery()->getResult(),
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $size)),
            'search' => $search,
        ]);
    }

    #[Route('/comments/{id}/toggle', name: 'comment_toggle', methods: ['POST'])]
    public function toggle(Comment $comment, Request $request, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        if (!$this->isCsrfTokenValid('comment-'.$comment->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        $comment->setPublished(!$comment->isPublished());
        $entityManager->flush();
        if (!$comment->isPublished()) {
            $mailer->send((new Email())
                ->from($this->getParameter('app.mailer_from'))
                ->to($comment->getUser()->getEmail())
                ->replyTo($this->getUser()->getUserIdentifier())
                ->subject('Votre avis nécessite une reformulation')
                ->text(sprintf(
                    "Bonjour %s,\n\nVotre avis sur la formation « %s » a été masqué par notre équipe. Merci de le reformuler en respectant les règles de la communauté.\n\nL'équipe GENA",
                    $comment->getUser()->getFirstName(),
                    $comment->getCourse()->getTitle(),
                )));
        }
        $this->addFlash('success', $comment->isPublished() ? "L'avis est publié." : "L'avis est masqué.");
        return $this->redirectToRoute('admin_comments');
    }
}
