<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename the seeded welcome article from Atelier to GENA.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE news SET name = 'Bienvenue chez GENA, apprenez à dessiner', slug = 'bienvenue-chez-gena-apprenez-a-dessiner', content = 'GENA vous aide à progresser à votre rythme, découvrir des techniques créatives et réaliser vos projets.' WHERE slug = 'bienvenue-chez-atelier-apprenez-a-dessiner'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE news SET name = 'Bienvenue chez Atelier, apprenez à dessiner', slug = 'bienvenue-chez-atelier-apprenez-a-dessiner', content = 'Une nouvelle plateforme pour progresser à votre rythme, découvrir des techniques créatives et réaliser vos projets.' WHERE slug = 'bienvenue-chez-gena-apprenez-a-dessiner'");
    }
}
