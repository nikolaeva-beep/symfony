USE `gena`;

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `learning_course_category` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `description` VARCHAR(255) NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `learning_course_level` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(30) NOT NULL,
    `prerequisite` VARCHAR(255) NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `learning_course` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `category_id` INT(11) NOT NULL,
    `level_id` INT(11) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `small_description` LONGTEXT NULL,
    `full_description` LONGTEXT NULL,
    `duration` VARCHAR(60) NULL,
    `price` DOUBLE NOT NULL,
    `created_at` DATETIME NOT NULL,
    `is_published` TINYINT(1) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `image` VARCHAR(255) NULL,
    `program` VARCHAR(255) NULL,
    `schedule` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `UNIQ_learning_course_slug` (`slug`),
    KEY `IDX_learning_course_category` (`category_id`),
    KEY `IDX_learning_course_level` (`level_id`),
    CONSTRAINT `FK_learning_course_category`
        FOREIGN KEY (`category_id`) REFERENCES `learning_course_category` (`id`),
    CONSTRAINT `FK_learning_course_level`
        FOREIGN KEY (`level_id`) REFERENCES `learning_course_level` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `learning_course_category` (`id`, `name`, `description`) VALUES
(1, 'Dessin au crayon', 'Techniques de dessin, de trait et de mise en valeur.'),
(2, 'Peinture', 'Découverte des couleurs, des matières et des techniques picturales.'),
(3, 'Illustration', 'Création de personnages, de scènes et d’univers illustrés.'),
(4, 'Croquis urbain', 'Dessin d’architecture et de scènes de la vie quotidienne.');

INSERT INTO `learning_course_level` (`id`, `name`, `prerequisite`) VALUES
(1, 'Débutant', 'Aucune connaissance préalable nécessaire.'),
(2, 'Intermédiaire', 'Connaissances de base du sujet recommandées.'),
(3, 'Avancé', 'Bonne maîtrise des notions fondamentales nécessaire.'),
(4, 'Tous niveaux', 'Aucun prérequis particulier.');

INSERT INTO `learning_course` (
    `id`, `category_id`, `level_id`, `name`, `small_description`,
    `full_description`, `duration`, `price`, `created_at`, `is_published`,
    `slug`, `image`, `program`, `schedule`
) VALUES
(
    1, 1, 1, 'Les bases du dessin au crayon',
    'Apprenez le trait, les proportions et les ombres.',
    'Ce cours s''adresse à ceux qui souhaitent apprendre à dessiner en partant de zéro, acquérir des compétences artistiques fondamentales et gagner en assurance dans le maniement du crayon.

Au fil des séances, les élèves découvriront les principaux types de traits, les figures géométriques et les formes simples ; ils apprendront à positionner correctement les objets sur la feuille et à en restituer les proportions.

Le programme suit une progression du plus simple au plus complexe : les participants commenceront par exercer leur main et apprendre à maîtriser le mouvement du crayon, avant de passer à la construction de figures géométriques et à la réalisation de dessins simples fondés sur des lignes et des formes.

Aucune formation artistique préalable ni compétence particulière n''est requise. Tous les exercices sont conçus spécifiquement pour les débutants, permettant d''assimiler progressivement les bases du dessin académique et du dessin libre.

Objectifs du cours
À l''issue de ce cours, les élèves seront capables de :
- Tracer avec assurance des lignes droites, courbes et ondulées.
- Maîtriser la pression exercée sur le crayon ainsi que l''épaisseur du trait.
- Dessiner les principales figures géométriques.
- Comprendre la distinction entre figures planes et formes en volume.
- Respecter les proportions et positionner correctement les objets sur la feuille.
- Créer des compositions simples à partir de plusieurs éléments.
- Utiliser des lignes et des formes pour représenter des objets du monde qui nous entoure.
- Développer leur sens de l''observation, leur coordination motrice et leur pensée créative.',
    '12 heures', 149.00, '2026-03-10 09:00:00', 1,
    'bases-dessin-crayon', 'dessin-crayon.jpg', 'programme-dessin-crayon.pdf', 'Samedis, 09:00-12:00'
),
(
    2, 2, 2, 'Peindre avec les couleurs',
    'Explorez les mélanges, les contrastes et les harmonies.',
    'Découvrez les couleurs, composez une palette et réalisez plusieurs exercices de peinture guidés.',
    '20 heures', 249.00, '2026-03-12 10:00:00', 1,
    'peindre-avec-les-couleurs', 'peinture-couleurs.jpg', 'programme-peinture.pdf', 'Jeudis, 10:00-14:00'
),
(
    3, 3, 2, 'Illustration de personnages',
    'Créez des personnages expressifs et cohérents.',
    'Travaillez les silhouettes, les expressions, les poses et la création d’un univers graphique.',
    '18 heures', 229.00, '2026-03-14 13:30:00', 1,
    'illustration-personnages', 'illustration.jpg', 'programme-illustration.pdf', 'Lundis, 13:30-16:30'
),
(
    4, 4, 1, 'Croquer les paysages urbains',
    'Dessinez rues, bâtiments et scènes de vie.',
    'Initiez-vous à la perspective et apprenez à composer des croquis urbains sur le terrain.',
    '10 heures', 129.00, '2026-03-16 09:30:00', 1,
    'croquer-paysages-urbains', NULL, 'programme-croquis-urbain.pdf', 'Dimanches, 09:30-14:30'
),
(
    5, 1, 3, 'Portrait au fusain',
    'Approfondissez le portrait et le travail des valeurs.',
    'Une formation avancée consacrée à l’anatomie du visage, aux proportions et aux contrastes au fusain.',
    '24 heures', 319.00, '2026-03-18 17:00:00', 0,
    'portrait-au-fusain', NULL, 'programme-portrait-fusain.pdf', NULL
);
