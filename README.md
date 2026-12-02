# Atelier — formations en ligne

Site Symfony 8.1 pour un centre de formation en ligne : catalogue filtrable, actualités, comptes membres, avis et administration.

## Prérequis

- PHP 8.4 ou supérieur avec `pdo_sqlite`, `intl`, `mbstring` et `fileinfo`
- Composer

## Installation et démarrage

```powershell
composer install
Copy-Item .env.example .env.local
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:seed
php -S 127.0.0.1:8000 -t public
```

Ouvrir http://127.0.0.1:8000.

La base SQLite est créée dans `var/data.db`. La migration se trouve dans `migrations/`.
Le jeu d'exemple ajoute quatre formations, catégories, niveaux et actualités.
Les administrateurs peuvent téléverser des images JPG, PNG, WebP ou AVIF (5 Mo maximum) et des programmes PDF (10 Mo maximum) depuis l'administration.

## Administration

Créer le premier compte administrateur de manière interactive :

```powershell
php bin/console app:create-admin admin@example.com
```

La commande demande un mot de passe de 12 caractères minimum sans l'afficher dans le terminal. Connectez-vous, puis ouvrez `/admin`.

## E-mail de contact

Le formulaire envoie un e-mail à l'administrateur sélectionné. Configurez un serveur SMTP local ou distant dans `.env.local` :

```dotenv
MAILER_DSN=smtp://localhost:1025
MAILER_FROM=contact@votre-domaine.fr
```

Remplacez l'adresse par les identifiants de votre serveur SMTP si nécessaire. Le DSN de démonstration `null://null` ne délivre pas de courrier.

## Vérification

```powershell
php bin/phpunit
php bin/console lint:twig templates
php bin/console lint:container
```
