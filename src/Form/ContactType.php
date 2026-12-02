<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Votre nom',
                'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 2, max: 100)],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Votre e-mail',
                'constraints' => [new Assert\NotBlank(), new Assert\Email(), new Assert\Length(max: 180)],
            ])
            ->add('administrator', EntityType::class, [
                'class' => User::class,
                'choices' => $options['administrators'],
                'choice_label' => static fn (User $user): string => $user->getFullName().' ('.$user->getEmail().')',
                'label' => "Destinataire de votre message",
                'placeholder' => 'Choisir un administrateur',
                'constraints' => [new Assert\NotNull()],
            ])
            ->add('subject', TextType::class, [
                'label' => 'Sujet',
                'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 3, max: 150)],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Votre message',
                'attr' => ['rows' => 6],
                'constraints' => [new Assert\NotBlank(), new Assert\Length(min: 10, max: 5000)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['administrators' => []]);
        $resolver->setAllowedTypes('administrators', 'iterable');
    }
}
