<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Replace the original generic demo catalog with drawing and painting courses.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("UPDATE category SET name = 'Dessins au crayon', slug = 'dessins-au-crayon', description = 'Apprendre le trait, les ombres et les textures au crayon.' WHERE slug = 'design-creatif'");
        $this->addSql("UPDATE category SET name = 'Peinture', slug = 'peinture', description = 'Découvrir les couleurs, les gestes et les matières.' WHERE slug = 'developpement'");
        $this->addSql("UPDATE category SET name = 'Illustration', slug = 'illustration', description = 'Créer des personnages, des scènes et des univers illustrés.' WHERE slug = 'photographie'");
        $this->addSql("UPDATE category SET name = 'Croquis urbain', slug = 'croquis-urbain', description = 'Dessiner l’architecture, les lieux et la vie quotidienne.' WHERE slug = 'marketing'");

        $this->addSql("UPDATE course SET title = 'Les bases du dessin au crayon', slug = 'les-bases-du-dessin-au-crayon', summary = 'Maîtrisez le trait, les proportions et les valeurs.', description = 'Apprenez à observer, poser les premières lignes et créer des ombres convaincantes.' WHERE slug = 'creer-une-identite-de-marque'");
        $this->addSql("UPDATE course SET title = 'Peindre avec les couleurs', slug = 'peindre-avec-les-couleurs', summary = 'Comprendre les mélanges, les contrastes et les harmonies.', description = 'Explorez les matières, construisez une palette personnelle et réalisez vos premières toiles.' WHERE slug = 'les-bases-du-developpement-web'");
        $this->addSql("UPDATE course SET title = 'Illustration de personnages', slug = 'illustration-de-personnages', summary = 'Inventez des personnages expressifs et cohérents.', description = 'Construisez une silhouette, des expressions, des poses et un univers graphique original.' WHERE slug = 'photographie-maitriser-la-lumiere'");
        $this->addSql("UPDATE course SET title = 'Croquer les paysages urbains', slug = 'croquer-les-paysages-urbains', summary = 'Dessinez rues, bâtiments et scènes de vie.', description = 'Apprenez la perspective, les détails architecturaux et les compositions vivantes.' WHERE slug = 'lancer-sa-strategie-digitale'");

        $this->addSql("UPDATE news SET name = 'Bienvenue chez Atelier, apprenez à dessiner', slug = 'bienvenue-chez-atelier-apprenez-a-dessiner', content = 'Une nouvelle plateforme pour progresser à votre rythme, découvrir des techniques créatives et réaliser vos projets.' WHERE slug = 'bienvenue-chez-atelier-apprendre-autrement'");
        $this->addSql("UPDATE news SET name = 'De nouveaux cours de peinture arrivent', slug = 'de-nouveaux-cours-de-peinture-arrivent', content = 'Crayon, aquarelle, illustration : notre catalogue s’étoffe avec des parcours accessibles à tous.' WHERE slug = 'de-nouveaux-cours-arrivent'");
        $this->addSql("UPDATE news SET name = 'Dessiner en pratiquant', slug = 'dessiner-en-pratiquant', content = 'Chaque formation associe des explications claires à des exercices concrets et des études de cas.' WHERE slug = 'apprendre-en-pratiquant'");
        $this->addSql("UPDATE news SET name = 'Votre prochain dessin commence ici', slug = 'votre-prochain-dessin-commence-ici', content = 'Choisissez un thème qui vous passionne et progressez à votre propre cadence.' WHERE slug = 'votre-prochaine-idee-commence-ici'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE category SET name = 'Design créatif', slug = 'design-creatif', description = NULL WHERE slug = 'dessins-au-crayon'");
        $this->addSql("UPDATE category SET name = 'Développement', slug = 'developpement', description = NULL WHERE slug = 'peinture'");
        $this->addSql("UPDATE category SET name = 'Photographie', slug = 'photographie', description = NULL WHERE slug = 'illustration'");
        $this->addSql("UPDATE category SET name = 'Marketing', slug = 'marketing', description = NULL WHERE slug = 'croquis-urbain'");

        $this->addSql("UPDATE course SET title = 'Créer une identité de marque', slug = 'creer-une-identite-de-marque', summary = 'Apprenez à donner une identité forte et cohérente à chaque projet.', description = 'Design graphique, couleurs et typographie : construisez une marque qui vous ressemble.' WHERE slug = 'les-bases-du-dessin-au-crayon'");
        $this->addSql("UPDATE course SET title = 'Les bases du développement web', slug = 'les-bases-du-developpement-web', summary = 'Les essentiels du HTML, CSS et JavaScript pour créer vos premières pages.', description = 'Un parcours progressif pour comprendre les langages du web et mettre en ligne votre premier projet.' WHERE slug = 'peindre-avec-les-couleurs'");
        $this->addSql("UPDATE course SET title = 'Photographie : maîtriser la lumière', slug = 'photographie-maitriser-la-lumiere', summary = 'Apprenez à composer des images lumineuses avec votre appareil.', description = 'Ouverture, vitesse, ISO et composition : développez votre regard photographique.' WHERE slug = 'illustration-de-personnages'");
        $this->addSql("UPDATE course SET title = 'Lancer sa stratégie digitale', slug = 'lancer-sa-strategie-digitale', summary = 'Transformez vos idées en une stratégie de contenu claire et efficace.', description = 'Identifiez votre audience, définissez vos objectifs et planifiez vos campagnes numériques.' WHERE slug = 'croquer-les-paysages-urbains'");

        $this->addSql("UPDATE news SET name = 'Bienvenue chez Atelier, apprendre autrement', slug = 'bienvenue-chez-atelier-apprendre-autrement', content = 'Une nouvelle plateforme pour apprendre à son rythme, découvrir des experts et concrétiser ses projets.' WHERE slug = 'bienvenue-chez-atelier-apprenez-a-dessiner'");
        $this->addSql("UPDATE news SET name = 'De nouveaux cours arrivent', slug = 'de-nouveaux-cours-arrivent', content = 'Design, code, photographie : notre catalogue s’étoffe avec des parcours accessibles à tous.' WHERE slug = 'de-nouveaux-cours-de-peinture-arrivent'");
        $this->addSql("UPDATE news SET name = 'Apprendre en pratiquant', slug = 'apprendre-en-pratiquant', content = 'Chaque formation associe des explications claires à des exercices concrets.' WHERE slug = 'dessiner-en-pratiquant'");
        $this->addSql("UPDATE news SET name = 'Votre prochaine idée commence ici', slug = 'votre-prochaine-idee-commence-ici', content = 'Choisissez un sujet qui vous passionne et progressez à votre propre cadence.' WHERE slug = 'votre-prochain-dessin-commence-ici'");
    }
}
