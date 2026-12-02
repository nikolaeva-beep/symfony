<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Course;
use App\Entity\Level;
use App\Entity\News;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\String\Slugger\SluggerInterface;

#[AsCommand(name: 'app:seed', description: 'Add sample courses and news to an empty catalog')]
final class SeedCatalogCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SluggerInterface $slugger,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->entityManager->getRepository(Course::class)->count([]) > 0) {
            $io->warning('The catalog already contains courses; no sample data was changed.');
            return Command::SUCCESS;
        }

        $categories = [];
        foreach ([
            ['Dessins au crayon', 'Apprendre le trait, les ombres et les textures au crayon.'],
            ['Peinture', 'Découvrir les couleurs, les gestes et les matières.'],
            ['Illustration', 'Créer des personnages, des scènes et des univers illustrés.'],
            ['Croquis urbain', 'Dessiner l’architecture, les lieux et la vie quotidienne.'],
        ] as [$name, $description]) {
            $category = (new Category())
                ->setName($name)
                ->setDescription($description)
                ->setSlug($this->slugger->slug($name)->lower()->toString());
            $this->entityManager->persist($category);
            $categories[] = $category;
        }

        $beginner = (new Level())->setName('Débutant')->setPrerequisite('Aucune connaissance préalable nécessaire.');
        $intermediate = (new Level())->setName('Intermédiaire')->setPrerequisite('Connaissances de base dans le domaine.');
        $this->entityManager->persist($beginner);
        $this->entityManager->persist($intermediate);

        $beginnerDrawingDescription = <<<'DESCRIPTION'
Ce cours s'adresse à ceux qui souhaitent apprendre à dessiner en partant de zéro, acquérir des compétences artistiques fondamentales et gagner en assurance dans le maniement du crayon.

Au fil des séances, les élèves découvriront les principaux types de traits, les figures géométriques et les formes simples ; ils apprendront à positionner correctement les objets sur la feuille et à en restituer les proportions.

Le programme suit une progression du plus simple au plus complexe : les participants commenceront par exercer leur main et apprendre à maîtriser le mouvement du crayon, avant de passer à la construction de figures géométriques et à la réalisation de dessins simples fondés sur des lignes et des formes.

Aucune formation artistique préalable ni compétence particulière n'est requise. Tous les exercices sont conçus spécifiquement pour les débutants, permettant d'assimiler progressivement les bases du dessin académique et du dessin libre.

Objectifs du cours
À l'issue de ce cours, les élèves seront capables de :
- Tracer avec assurance des lignes droites, courbes et ondulées.
- Maîtriser la pression exercée sur le crayon ainsi que l'épaisseur du trait.
- Dessiner les principales figures géométriques.
- Comprendre la distinction entre figures planes et formes en volume.
- Respecter les proportions et positionner correctement les objets sur la feuille.
- Créer des compositions simples à partir de plusieurs éléments.
- Utiliser des lignes et des formes pour représenter des objets du monde qui nous entoure.
- Développer leur sens de l'observation, leur coordination motrice et leur pensée créative.
DESCRIPTION;

        $samples = [
            ['Les bases du dessin au crayon', 'Maîtrisez le trait, les proportions et les valeurs.', $beginnerDrawingDescription, 79, '8 heures', 0],
            ['Peindre avec les couleurs', 'Comprendre les mélanges, les contrastes et les harmonies.', 'Explorez les matières, construisez une palette personnelle et réalisez vos premières toiles.', 99, '12 heures', 1],
            ['Illustration de personnages', 'Inventez des personnages expressifs et cohérents.', 'Construisez une silhouette, des expressions, des poses et un univers graphique original.', 69, '6 heures', 2],
            ['Croquer les paysages urbains', 'Dessinez rues, bâtiments et scènes de vie.', 'Apprenez la perspective, les détails architecturaux et les compositions vivantes.', 89, '10 heures', 3],
        ];

        foreach ($samples as [$title, $summary, $description, $price, $duration, $categoryIndex]) {
            $course = (new Course())
                ->setTitle($title)
                ->setSlug($this->slugger->slug($title)->lower()->toString())
                ->setSummary($summary)
                ->setDescription($description)
                ->setPrice($price)
                ->setDuration($duration)
                ->setCategory($categories[$categoryIndex])
                ->setLevel($categoryIndex === 1 ? $intermediate : $beginner)
                ->setPublished(true);
            $this->entityManager->persist($course);
        }

        foreach ([
            ['Bienvenue chez GENA, apprenez à dessiner', 'GENA vous aide à progresser à votre rythme, découvrir des techniques créatives et réaliser vos projets.'],
            ['De nouveaux cours de peinture arrivent', 'Crayon, aquarelle, illustration : notre catalogue s’étoffe avec des parcours accessibles à tous.'],
            ['Dessiner en pratiquant', 'Chaque formation associe des explications claires à des exercices concrets et des études de cas.'],
            ['Votre prochain dessin commence ici', 'Choisissez un thème qui vous passionne et progressez à votre propre cadence.'],
        ] as [$title, $content]) {
            $item = (new News())
                ->setName($title)
                ->setSlug($this->slugger->slug($title)->lower()->toString())
                ->setContent($content)
                ->setPublished(true);
            $this->entityManager->persist($item);
        }

        $this->entityManager->flush();
        $io->success('Sample categories, levels, four courses, and four news articles were created.');
        return Command::SUCCESS;
    }
}
