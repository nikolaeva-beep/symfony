<?php

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Course;
use App\Entity\Level;
use App\Entity\News;
use App\Entity\User;
use App\Entity\Comment;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SiteControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private KernelBrowser $client;
    private Category $category;
    private Level $level;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        if ($this->entityManager->getConnection()->createSchemaManager()->tablesExist(['category'])) {
            $schemaTool->dropSchema($metadata);
        }
        $schemaTool->createSchema($metadata);

        $this->category = (new Category())->setName('Design')->setSlug('design');
        $this->level = (new Level())->setName('Débutant')->setPrerequisite('Aucun prérequis');
        $course = (new Course())
            ->setTitle('Identité visuelle')
            ->setSlug('identite-visuelle')
            ->setSummary('Créer une image de marque')
            ->setDescription('Un cours complet de design.')
            ->setCategory($this->category)
            ->setLevel($this->level)
            ->setPrice(49)
            ->setDuration(6)
            ->setPublished(true);
        $news = (new News())
            ->setName('Bienvenue')
            ->setSlug('bienvenue')
            ->setContent('Bienvenue chez GENA.')
            ->setPublished(true);
        $this->entityManager->persist($this->category);
        $this->entityManager->persist($this->level);
        $this->entityManager->persist($course);
        $this->entityManager->persist($news);
        $this->entityManager->flush();
    }

    public function testPublicPagesAndCourseDetailsRender(): void
    {
        foreach (['/', '/courses', '/courses/identite-visuelle', '/news', '/news/bienvenue', '/contact', '/login', '/register'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseIsSuccessful(sprintf('Expected %s to be available.', $path));
        }

        $crawler = $this->client->request('GET', '/');
        self::assertSame('GENA', trim($crawler->filter('.site-header .brand span')->eq(1)->text()));
        self::assertStringContainsString('GENA', $crawler->filter('title')->text());
        self::assertSame('/images/main.avif', $crawler->filter('.hero-art img')->attr('src'));
        self::assertStringContainsString('COURS DE DESSIN EN LIGNE', $crawler->text());
        self::assertSame('/images/ligne.avif', $crawler->filter('.benefit-photo')->eq(0)->attr('src'));
        self::assertSame('/images/colour.avif', $crawler->filter('.benefit-photo')->eq(1)->attr('src'));
        self::assertSame('/images/style.avif', $crawler->filter('.benefit-photo')->eq(2)->attr('src'));
        self::assertCount(0, $crawler->filter('.benefit-icon'));
        self::assertSame('/images/course-2.jpg', $crawler->filter('.section-courses .course-image-photo')->attr('src'));

        $crawler = $this->client->request('GET', '/courses/identite-visuelle');
        self::assertSame('/images/course-2.jpg', $crawler->filter('.course-detail-hero .detail-cover img')->attr('src'));
        self::assertSelectorTextContains('#panel-detail .prose', 'Un cours complet de design.');
        self::assertSelectorTextContains('#panel-detail .prose', 'Niveau : Débutant');
        self::assertSelectorTextContains('#panel-detail .prose', 'Prérequis : Aucun prérequis');
    }

    public function testPaintingCourseUsesItsDedicatedImage(): void
    {
        $painting = (new Category())->setName('Peinture')->setSlug('peinture');
        $course = $this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'identite-visuelle']);
        self::assertNotNull($course);

        $this->entityManager->persist($painting);
        $course->setCategory($painting);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/');
        self::assertSame(
            '/images/photo-1597274303632-880ef8660375.avif',
            $crawler->filter('.section-courses .course-image-photo')->attr('src'),
        );

        $crawler = $this->client->request('GET', '/courses/identite-visuelle');
        self::assertSame(
            '/images/photo-1597274303632-880ef8660375.avif',
            $crawler->filter('.course-detail-hero .detail-cover img')->attr('src'),
        );
    }

    public function testIllustrationCourseUsesItsDedicatedImage(): void
    {
        $category = (new Category())->setName('Illustration')->setSlug('illustration');
        $course = $this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'identite-visuelle']);
        self::assertNotNull($course);

        $this->entityManager->persist($category);
        $course->setCategory($category);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/');
        self::assertSame(
            '/images/personage.avif',
            $crawler->filter('.section-courses .course-image-photo')->attr('src'),
        );

        $crawler = $this->client->request('GET', '/courses/identite-visuelle');
        self::assertSame(
            '/images/personage.avif',
            $crawler->filter('.course-detail-hero .detail-cover img')->attr('src'),
        );
    }

    public function testUrbanSketchingCourseUsesItsDedicatedImage(): void
    {
        $category = (new Category())->setName('Croquis urbain')->setSlug('croquis-urbain');
        $course = $this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'identite-visuelle']);
        self::assertNotNull($course);

        $this->entityManager->persist($category);
        $course->setCategory($category);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/');
        self::assertSame(
            '/images/city.avif',
            $crawler->filter('.section-courses .course-image-photo')->attr('src'),
        );

        $crawler = $this->client->request('GET', '/courses/identite-visuelle');
        self::assertSame(
            '/images/city.avif',
            $crawler->filter('.course-detail-hero .detail-cover img')->attr('src'),
        );
    }

    public function testAdminAreaIsRestrictedToAdministrators(): void
    {
        $member = (new User())
            ->setFirstName('Camille')
            ->setLastName('Martin')
            ->setEmail('camille@example.test')
            ->setPassword('not-a-real-password');
        $administrator = (new User())
            ->setFirstName('Alex')
            ->setLastName('Admin')
            ->setEmail('admin@example.test')
            ->setPassword('not-a-real-password')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);

        $this->entityManager->persist($member);
        $this->entityManager->persist($administrator);
        $this->entityManager->flush();

        $this->client->loginUser($member);
        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($administrator);
        foreach ([
            '/admin',
            '/admin/courses',
            '/admin/courses/new',
            '/admin/categories',
            '/admin/categories/new',
            '/admin/levels',
            '/admin/levels/new',
            '/admin/news',
            '/admin/news/new',
            '/admin/users',
            '/admin/users/new',
            '/admin/comments',
        ] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseIsSuccessful(sprintf('Expected %s to be available to an administrator.', $path));
        }

        $crawler = $this->client->request('GET', '/admin/courses');
        self::assertResponseIsSuccessful();
        self::assertSame('/images/course-2.jpg', $crawler->filter('.admin-course-thumbnail img')->first()->attr('src'));

        $crawler = $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('.admin-sidebar'));
        self::assertCount(1, $crawler->filter('.admin-nav'));
        self::assertCount(1, $crawler->filter('.admin-topbar'));
    }

    public function testAdministratorCanSearchEveryManagementList(): void
    {
        $member = (new User())
            ->setFirstName('Camille')
            ->setLastName('Martin')
            ->setEmail('camille@example.test')
            ->setPassword('not-a-real-password');
        $administrator = (new User())
            ->setFirstName('Alex')
            ->setLastName('Admin')
            ->setEmail('admin@example.test')
            ->setPassword('not-a-real-password')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $comment = (new Comment())
            ->setContent('Une excellente formation pratique.')
            ->setCourse($this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'identite-visuelle']))
            ->setUser($member);

        $this->entityManager->persist($member);
        $this->entityManager->persist($administrator);
        $this->entityManager->persist($comment);
        $this->entityManager->flush();
        $this->client->loginUser($administrator);

        foreach ([
            '/admin/courses?q=Identit%C3%A9' => 'Identité visuelle',
            '/admin/news?q=Bienvenue' => 'Bienvenue',
            '/admin/users?q=camille%40example.test' => 'camille@example.test',
            '/admin/comments?q=pratique' => 'Une excellente formation pratique.',
        ] as $path => $expected) {
            $crawler = $this->client->request('GET', $path);
            self::assertResponseIsSuccessful(sprintf('Expected search URL %s to be available.', $path));
            self::assertStringContainsString($expected, $crawler->text());
            self::assertSame(1, $crawler->filter('form.admin-search input[name="q"]')->count());
        }

        $crawler = $this->client->request('GET', '/admin/courses');
        self::assertSame(['Image', 'Nom', 'Catégorie', 'Niveau', 'Durée', 'Prix', 'Actions'], $crawler->filter('.admin-course-table th')->each(static fn ($header) => trim($header->text())));
        self::assertSame(1, $crawler->filter('.admin-course-thumbnail')->count());
        self::assertSame(1, $crawler->filter('.admin-icon-edit[aria-label="Modifier Identité visuelle"]')->count());
        self::assertSame(1, $crawler->filter('.admin-icon-view[aria-label="Voir Identité visuelle"]')->count());
    }

    public function testRegistrationCreatesAnAccount(): void
    {
        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->selectButton('Créer mon compte ↗')->form([
            'registration[firstName]' => 'Nina',
            'registration[lastName]' => 'Martin',
            'registration[email]' => 'nina@example.test',
            'registration[plainPassword][first]' => 'AtelierPassword123',
            'registration[plainPassword][second]' => 'AtelierPassword123',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        self::assertNotNull($this->entityManager->getRepository(User::class)->findOneBy(['email' => 'nina@example.test']));
    }

    public function testMemberCanOnlyReviewACourseOnce(): void
    {
        $member = (new User())
            ->setFirstName('Nina')
            ->setLastName('Martin')
            ->setEmail('nina@example.test')
            ->setPassword('not-a-real-password');
        $this->entityManager->persist($member);
        $this->entityManager->flush();
        $this->client->loginUser($member);

        $crawler = $this->client->request('GET', '/courses/identite-visuelle');
        $form = $crawler->filter('#panel-write-comment form')->form([
            'comment[content]' => 'Une formation claire et très utile.',
            'comment[rating]' => '5',
        ]);
        $submitted = $form->getPhpValues();
        $this->client->submit($form);
        self::assertResponseRedirects('/courses/identite-visuelle#comments');

        $this->client->request('POST', '/courses/identite-visuelle/comments', $submitted);

        self::assertResponseRedirects('/courses/identite-visuelle#comments');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->entityManager->getRepository(Comment::class)->count([
            'course' => $this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'identite-visuelle']),
            'user' => $member,
        ]));
    }

    public function testReviewSubmissionRequiresAuthentication(): void
    {
        $this->client->request('POST', '/courses/identite-visuelle/comments');

        self::assertResponseRedirects('/login');
        self::assertSame(0, $this->entityManager->getRepository(Comment::class)->count([]));
    }

    public function testCourseCommentsShowRoundedRatingAndAuthorDetails(): void
    {
        $firstUser = (new User())->setFirstName('Léa')->setLastName('Dubois')->setEmail('lea@example.test')->setPassword('hashed');
        $secondUser = (new User())->setFirstName('Noé')->setLastName('Bernard')->setEmail('noe@example.test')->setPassword('hashed');
        $course = $this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'identite-visuelle']);
        self::assertNotNull($course);

        $this->entityManager->persist($firstUser);
        $this->entityManager->persist($secondUser);
        $this->entityManager->persist((new Comment())->setContent('Une expérience utile et très agréable.')->setRating(2)->setCourse($course)->setUser($firstUser));
        $this->entityManager->persist((new Comment())->setContent('Des explications très claires et utiles.')->setRating(3)->setCourse($course)->setUser($secondUser));
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/courses/identite-visuelle');

        self::assertResponseIsSuccessful();
        self::assertSame('true', $crawler->filter('#tab-comments')->attr('aria-selected'));
        self::assertSelectorTextContains('#panel-comments', 'Commentaires des abonnés');
        self::assertSelectorTextContains('#panel-comments .rating-summary', 'Calculée sur 2 commentaires');
        self::assertSame('★★★☆☆', trim($crawler->filter('.rating-summary .rating-stars')->text()));
        self::assertCount(1, $crawler->filter('.rating-summary .star-half'));
        self::assertSame(2, $crawler->filter('#panel-comments .comment-card')->count());
        self::assertMatchesRegularExpression(
            '/^\d{2}\/\d{2}\/\d{4} - (Léa Dubois|Noé Bernard)$/u',
            trim($crawler->filter('.comment-heading strong')->first()->text()),
        );
        self::assertCount(2, $crawler->filter('#panel-comments .comment-avatar-placeholder'));
        self::assertSelectorTextContains('#panel-comments .comment-rating', 'Evaluation de');
    }

    public function testCourseCommentsShowEmptyStateWithoutRating(): void
    {
        $crawler = $this->client->request('GET', '/courses/identite-visuelle');

        self::assertResponseIsSuccessful();
        self::assertSame('true', $crawler->filter('#tab-comments')->attr('aria-selected'));
        self::assertSelectorTextContains('#panel-comments', 'Aucun commentaire pour le moment.');
        self::assertCount(0, $crawler->filter('#panel-comments .rating-summary'));
    }

    public function testCourseDetailsShowAddedDateAndAverageRating(): void
    {
        $firstUser = (new User())->setFirstName('Léa')->setLastName('Dubois')->setEmail('lea@example.test')->setPassword('hashed');
        $secondUser = (new User())->setFirstName('Noé')->setLastName('Bernard')->setEmail('noe@example.test')->setPassword('hashed');
        $course = $this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'identite-visuelle']);
        $this->entityManager->persist($firstUser);
        $this->entityManager->persist($secondUser);
        $this->entityManager->persist((new Comment())->setContent('Une expérience utile et très agréable.')->setRating(2)->setCourse($course)->setUser($firstUser));
        $this->entityManager->persist((new Comment())->setContent('Des explications très claires et utiles.')->setRating(3)->setCourse($course)->setUser($secondUser));
        $course->setProgram('/uploads/programs/programme.pdf');
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/courses/identite-visuelle');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Ajouté le '.$course->getCreatedAt()->format('d.m.Y'), $crawler->text());
        self::assertSame('/uploads/programs/programme.pdf', $crawler->filter('.button-outline')->attr('href'));
        self::assertSame('', $crawler->filter('.button-outline')->attr('download'));
    }

    public function testNewsModalAndPaginationShowPublishedArticles(): void
    {
        for ($index = 2; $index <= 7; ++$index) {
            $this->entityManager->persist((new News())
                ->setName('Actualité '.$index)
                ->setSlug('actualite-'.$index)
                ->setContent('Un article publié.')
                ->setImage('/uploads/actualite.jpg')
                ->setPublished(true));
        }
        $noImageNews = (new News())
            ->setName('Actualité sans image')
            ->setSlug('actualite-sans-image')
            ->setContent('Un contenu avec une icône de remplacement.')
            ->setPublished(true);
        $this->entityManager->persist($noImageNews);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/news');
        self::assertResponseIsSuccessful();
        self::assertSame(4, $crawler->filter('.news-card')->count());
        self::assertSame(4, $crawler->filter('dialog.news-dialog')->count());
        self::assertGreaterThan(0, $crawler->filter('.news-card-image')->count());
        self::assertSame(
            $crawler->filter('.news-card-image')->count(),
            $crawler->filter('.news-dialog-image')->count(),
        );
        self::assertSame(
            $crawler->filter('.news-card-image')->first()->attr('src'),
            $crawler->filter('.news-dialog-image')->first()->attr('src'),
        );
        self::assertContains(
            'Un article publié.',
            array_map('trim', $crawler->filter('.news-dialog-content')->each(static fn ($content) => $content->text())),
        );
        self::assertMatchesRegularExpression(
            '/ - \d{2}\/\d{2}\/\d{4}$/',
            trim($crawler->filter('.news-card-title')->first()->text()),
        );
        self::assertGreaterThan(0, $crawler->filter('.news-modal-caption')->count());
        self::assertSame(4, $crawler->filter('.news-dialog-close-text')->count());
        self::assertGreaterThan(0, $crawler->filter('.news-dialog-trigger[href^="/news/"]')->count());
        self::assertGreaterThan(0, $crawler->filter('.pagination a')->count());

        $firstPage = $crawler;
        $crawler = $this->client->request('GET', '/news?page=2');
        self::assertResponseIsSuccessful();
        self::assertSame(4, $crawler->filter('.news-card')->count());
        $noImageDialog = '#news-dialog-'.$noImageNews->getId();
        $noImagePage = $firstPage->filter($noImageDialog)->count() === 1 ? $firstPage : $crawler;
        self::assertSame(
            1,
            $firstPage->filter($noImageDialog)->count() + $crawler->filter($noImageDialog)->count(),
        );
        self::assertCount(1, $noImagePage->filter($noImageDialog.' .news-dialog-image-placeholder'));
        self::assertCount(1, $noImagePage->filter('#news-card-'.$noImageNews->getId().' .news-card-icon-placeholder'));
    }

    public function testContactFormRejectsInvalidInputServerSide(): void
    {
        $this->client->request('POST', '/contact', [
            'contact' => [
                'name' => '',
                'email' => 'not-an-email',
                'administrator' => '',
                'subject' => '',
                'message' => 'short',
            ],
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertGreaterThan(0, $this->client->getCrawler()->filter('form ul li')->count());
    }

    public function testAdministratorCanManageCourseCategoriesAndLevels(): void
    {
        $administrator = (new User())
            ->setFirstName('Alex')
            ->setLastName('Admin')
            ->setEmail('admin@example.test')
            ->setPassword('not-a-real-password')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $this->entityManager->persist($administrator);
        $this->entityManager->flush();
        $this->client->loginUser($administrator);

        $crawler = $this->client->request('GET', '/admin/categories/new');
        $form = $crawler->selectButton('Enregistrer la catégorie ↗')->form([
            'category[name]' => 'Arts visuels',
            'category[description]' => 'Arts et création.',
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/categories');
        $category = static::getContainer()->get(EntityManagerInterface::class)->getRepository(Category::class)->findOneBy(['slug' => 'arts-visuels']);
        self::assertNotNull($category);

        $crawler = $this->client->request('GET', '/admin/levels/new');
        $form = $crawler->selectButton('Enregistrer le niveau ↗')->form([
            'level[name]' => 'Avancé',
            'level[description]' => 'Une première expérience est recommandée.',
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/levels');
        self::assertNotNull(static::getContainer()->get(EntityManagerInterface::class)->getRepository(Level::class)->findOneBy(['name' => 'Avancé']));
    }

    public function testAdministratorCanCreateCourseWithIntegerDuration(): void
    {
        $administrator = (new User())
            ->setFirstName('Alex')
            ->setLastName('Admin')
            ->setEmail('admin@example.test')
            ->setPassword('not-a-real-password')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $this->entityManager->persist($administrator);
        $this->entityManager->flush();
        $this->client->loginUser($administrator);

        $crawler = $this->client->request('GET', '/admin/courses/new');
        $form = $crawler->selectButton('Enregistrer la formation ↗')->form([
            'course[title]' => 'Cours spécial',
            'course[summary]' => 'Un résumé suffisamment long.',
            'course[description]' => 'Une description détaillée de ce parcours.',
            'course[price]' => '19.95',
            'course[duration]' => '10',
            'course[category]' => (string) $this->category->getId(),
            'course[level]' => (string) $this->level->getId(),
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/admin/courses');
        $course = static::getContainer()->get(EntityManagerInterface::class)->getRepository(Course::class)->findOneBy(['slug' => 'cours-special']);
        self::assertNotNull($course);
        self::assertSame(19.95, $course->getPrice());
        self::assertSame(10, $course->getDuration());
    }

    public function testAdministratorCannotCreateCourseWithNegativeDuration(): void
    {
        $administrator = (new User())
            ->setFirstName('Alex')
            ->setLastName('Admin')
            ->setEmail('duration-admin@example.test')
            ->setPassword('not-a-real-password')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $this->entityManager->persist($administrator);
        $this->entityManager->flush();
        $this->client->loginUser($administrator);

        $crawler = $this->client->request('GET', '/admin/courses/new');
        $form = $crawler->selectButton('Enregistrer la formation ↗')->form([
            'course[title]' => 'Cours durée négative',
            'course[summary]' => 'Un résumé suffisamment long.',
            'course[description]' => 'Une description détaillée de ce parcours.',
            'course[price]' => '19.95',
            'course[duration]' => '-1',
            'course[category]' => (string) $this->category->getId(),
            'course[level]' => (string) $this->level->getId(),
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('li', 'La durée doit être un nombre positif ou nul.');
        self::assertNull($this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'cours-duree-negative']));
    }

    public function testAdministratorCanCreateAndDisableAnAccount(): void
    {
        $administrator = (new User())
            ->setFirstName('Alex')
            ->setLastName('Admin')
            ->setEmail('admin@example.test')
            ->setPassword('not-a-real-password')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $this->entityManager->persist($administrator);
        $this->entityManager->flush();
        $this->client->loginUser($administrator);

        $crawler = $this->client->request('GET', '/admin/users/new');
        $form = $crawler->selectButton('Créer le compte ↗')->form([
            'admin_user[firstName]' => 'Nina',
            'admin_user[lastName]' => 'Martin',
            'admin_user[email]' => 'nina@example.test',
            'admin_user[plainPassword]' => 'AtelierPassword123',
        ]);
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/users');

        $manager = static::getContainer()->get(EntityManagerInterface::class);
        $member = $manager->getRepository(User::class)->findOneBy(['email' => 'nina@example.test']);
        self::assertNotNull($member);
        self::assertFalse($member->isAdmin());
        self::assertTrue($member->isActive());

        $crawler = $this->client->request('GET', '/admin/users');
        $promoteAction = '/admin/users/'.$member->getId().'/promote';
        $promoteToken = $crawler->filter('form[action="'.$promoteAction.'"] input[name="_token"]')->attr('value');
        self::assertSame('Masquer', trim($crawler->filter('form[action="/admin/users/'.$member->getId().'/toggle"] button')->text()));
        $this->client->request('POST', $promoteAction, ['_token' => $promoteToken]);
        self::assertResponseRedirects('/admin/users');
        $member = $manager->getRepository(User::class)->findOneBy(['email' => 'nina@example.test']);
        self::assertTrue($member->isAdmin());

        $crawler = $this->client->request('GET', '/admin/users');
        $action = '/admin/users/'.$member->getId().'/toggle';
        $token = $crawler->filter('form[action="'.$action.'"] input[name="_token"]')->attr('value');
        $this->client->request('POST', $action, ['_token' => $token]);
        self::assertResponseRedirects('/admin/users');
        $this->client->followRedirect();
        self::assertStringContainsString("Le compte est masqué et l'accès est désactivé.", $this->client->getCrawler()->text());
        self::assertSame('Afficher', trim($this->client->getCrawler()->filter('form[action="'.$action.'"] button')->text()));
        $member = static::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => 'nina@example.test']);
        self::assertFalse($member->isActive());
    }

    public function testAdministratorCanPaginateUsersWithoutAnEditRoute(): void
    {
        $administrator = (new User())
            ->setFirstName('Alex')
            ->setLastName('Admin')
            ->setEmail('admin@example.test')
            ->setPassword('not-a-real-password')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $this->entityManager->persist($administrator);
        $members = [];

        for ($index = 1; $index <= 20; ++$index) {
            $member = (new User())
                ->setFirstName('Membre')
                ->setLastName((string) $index)
                ->setEmail(sprintf('member%02d@example.test', $index))
                ->setPassword('not-a-real-password');
            $members[] = $member;
            $this->entityManager->persist($member);
        }

        $this->entityManager->flush();
        $this->client->loginUser($administrator);

        $crawler = $this->client->request('GET', '/admin/users');
        self::assertResponseIsSuccessful();
        self::assertSame(20, $crawler->filter('tbody tr')->count());
        self::assertGreaterThan(0, $crawler->filter('.pagination')->count());

        $crawler = $this->client->request('GET', '/admin/users?page=2');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('tbody tr')->count());
        self::assertSame('2', trim($crawler->filter('.pagination .current-page')->text()));

        $crawler = $this->client->request('GET', '/admin/users?page=999');
        self::assertResponseIsSuccessful();
        self::assertSame(1, $crawler->filter('tbody tr')->count());
        self::assertSame('2', trim($crawler->filter('.pagination .current-page')->text()));

        $this->client->request('GET', '/admin/users/'.$members[0]->getId().'/edit');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAdministratorCanModerateCommentsAndSeeFlashMessage(): void
    {
        $member = (new User())->setFirstName('Nina')->setLastName('Martin')->setEmail('nina@example.test')->setPassword('hashed');
        $administrator = (new User())
            ->setFirstName('Alex')
            ->setLastName('Admin')
            ->setEmail('admin@example.test')
            ->setPassword('not-a-real-password')
            ->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $comment = (new Comment())
            ->setContent('Un avis à modérer avec une formulation inappropriée.')
            ->setCourse($this->entityManager->getRepository(Course::class)->findOneBy(['slug' => 'identite-visuelle']))
            ->setUser($member);
        $this->entityManager->persist($member);
        $this->entityManager->persist($administrator);
        $this->entityManager->persist($comment);
        $this->entityManager->flush();
        $this->client->loginUser($administrator);

        $crawler = $this->client->request('GET', '/admin/comments');
        $action = '/admin/comments/'.$comment->getId().'/toggle';
        $token = $crawler->filter('form[action="'.$action.'"] input[name="_token"]')->attr('value');
        $this->client->request('POST', $action, ['_token' => $token]);
        self::assertResponseRedirects('/admin/comments');
        $this->client->followRedirect();
        self::assertStringContainsString("L'avis est masqué.", $this->client->getCrawler()->text());
        $comment = static::getContainer()->get(EntityManagerInterface::class)->getRepository(Comment::class)->find($comment->getId());
        self::assertFalse($comment->isPublished());
    }

    public function testMemberCanUploadAnAvatarFromTheirProfile(): void
    {
        $member = (new User())
            ->setFirstName('Nina')
            ->setLastName('Martin')
            ->setEmail('nina@example.test')
            ->setPassword('not-a-real-password')
            ->setAvatar('https://example.test/old.jpg');
        $this->entityManager->persist($member);
        $this->entityManager->flush();
        $this->client->loginUser($member);

        $crawler = $this->client->request('GET', '/profile/edit');
        $form = $crawler->selectButton('Enregistrer les modifications ↗')->form();
        $form['profile[avatarFile]']->upload(new UploadedFile(
            dirname(__DIR__, 2).'/templates/images/images.jfif',
            'avatar.jfif',
            'image/jpeg',
            null,
            true,
        ));
        $this->client->submit($form);

        self::assertResponseRedirects('/profile');
        $member = static::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => 'nina@example.test']);
        $avatar = $member->getAvatar();
        self::assertNotNull($avatar);
        self::assertStringStartsWith('/uploads/avatars/', $avatar);
        self::assertFileExists(dirname(__DIR__, 2).'/public'.$avatar);
        static::getContainer()->get(FileUploader::class)->remove($avatar);
    }

    public function testPasswordChangeRequiresTheCurrentPassword(): void
    {
        $member = (new User())
            ->setFirstName('Nina')
            ->setLastName('Martin')
            ->setEmail('nina-password@example.test');
        $member->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($member, 'OldPassword123'));
        $this->entityManager->persist($member);
        $this->entityManager->flush();
        $this->client->loginUser($member);

        $crawler = $this->client->request('GET', '/profile/password');
        $form = $crawler->selectButton('Enregistrer le mot de passe ↗')->form([
            'password_change[oldPassword]' => 'WrongPassword123',
            'password_change[plainPassword][first]' => 'NewPassword123',
            'password_change[plainPassword][second]' => 'NewPassword123',
        ]);
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('li', 'Le mot de passe actuel est incorrect.');
    }

    public function testMemberCanChangePasswordWithTheCurrentPassword(): void
    {
        $member = (new User())
            ->setFirstName('Nina')
            ->setLastName('Martin')
            ->setEmail('nina-new-password@example.test');
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $member->setPassword($passwordHasher->hashPassword($member, 'OldPassword123'));
        $this->entityManager->persist($member);
        $this->entityManager->flush();
        $this->client->loginUser($member);

        $crawler = $this->client->request('GET', '/profile/password');
        $form = $crawler->selectButton('Enregistrer le mot de passe ↗')->form([
            'password_change[oldPassword]' => 'OldPassword123',
            'password_change[plainPassword][first]' => 'NewPassword123',
            'password_change[plainPassword][second]' => 'NewPassword123',
        ]);
        $this->client->submit($form);

        self::assertResponseRedirects('/profile');
        $updatedMember = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'nina-new-password@example.test']);
        self::assertNotNull($updatedMember);
        self::assertTrue($passwordHasher->isPasswordValid($updatedMember, 'NewPassword123'));
    }

    public function testSuccessfulLoginUpdatesLastLogTimestamp(): void
    {
        $member = (new User())
            ->setFirstName('Nina')
            ->setLastName('Martin')
            ->setEmail('nina@example.test');
        $member->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($member, 'AtelierPassword123'));
        $this->entityManager->persist($member);
        $this->entityManager->flush();

        $crawler = $this->client->request('GET', '/login');
        $this->client->request('POST', '/login', [
            '_username' => 'nina@example.test',
            '_password' => 'AtelierPassword123',
            '_csrf_token' => $crawler->filter('input[name="_csrf_token"]')->attr('value'),
        ]);

        self::assertResponseRedirects('/');
        $member = static::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => 'nina@example.test']);
        self::assertNotNull($member->getLastLogAt());
    }

}
