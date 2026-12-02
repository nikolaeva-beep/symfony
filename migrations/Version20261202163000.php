<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202163000 extends AbstractMigration
{
    private const SLUG = 'les-bases-du-dessin-au-crayon';

    private const DESCRIPTION = <<<'DESCRIPTION'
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

    public function getDescription(): string
    {
        return 'Add the full beginner drawing course description.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'UPDATE course SET description = ? WHERE slug = ?',
            [self::DESCRIPTION, self::SLUG],
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'UPDATE course SET description = ? WHERE slug = ?',
            [
                'Apprenez à observer, poser les premières lignes et créer des ombres convaincantes.',
                self::SLUG,
            ],
        );
    }
}
