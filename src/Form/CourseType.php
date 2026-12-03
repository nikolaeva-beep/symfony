<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Course;
use App\Entity\Level;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

final class CourseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre'])
            ->add('summary', TextType::class, ['label' => 'Résumé'])
            ->add('description', TextareaType::class, ['label' => 'Description'])
            ->add('price', NumberType::class, ['label' => 'Prix (€)', 'scale' => 2])
            ->add('duration', IntegerType::class, [
                'label' => 'Durée (heures)',
                'attr' => ['min' => 0, 'step' => 1],
            ])
            ->add('category', EntityType::class, ['class' => Category::class, 'choice_label' => 'name', 'label' => 'Catégorie'])
            ->add('level', EntityType::class, ['class' => Level::class, 'choice_label' => 'name', 'label' => 'Niveau'])
            ->add('image', TextType::class, ['label' => "URL de l'image", 'required' => false, 'empty_data' => null])
            ->add('program', TextType::class, ['label' => 'URL du programme PDF', 'required' => false, 'empty_data' => null])
            ->add('imageFile', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Ou téléverser une image (5 Mo maximum)',
                'constraints' => [new File(maxSize: '5M', mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/avif'])],
            ])
            ->add('programFile', FileType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Ou téléverser le programme PDF (10 Mo maximum)',
                'constraints' => [new File(maxSize: '10M', mimeTypes: ['application/pdf'])],
            ])
            ->add('published', CheckboxType::class, ['label' => 'Publier le cours', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Course::class]);
    }
}
