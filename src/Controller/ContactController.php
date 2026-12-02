<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ContactType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'contact', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        $administrators = $entityManager->getRepository(User::class)->createQueryBuilder('user')
            ->andWhere('user.active = true')->andWhere('user.roles LIKE :admin')
            ->setParameter('admin', '%ROLE_ADMIN%')->orderBy('user.lastName', 'ASC')
            ->getQuery()->getResult();
        $form = $this->createForm(ContactType::class, null, ['administrators' => $administrators])->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $recipient = $data['administrator'];

            $message = (new Email())
                ->from($this->getParameter('app.mailer_from'))
                ->to($recipient->getEmail())
                ->replyTo($data['email'])
                ->subject('[Contact du site] '.$data['subject'])
                ->text("Message de {$data['name']} ({$data['email']})\n\n{$data['message']}");
            $mailer->send($message);

            $this->addFlash('success', 'Votre message a été envoyé à '.$recipient->getFullName().'.');
            return $this->redirectToRoute('contact');
        }

        return $this->render('contact/index.html.twig', ['form' => $form]);
    }
}
