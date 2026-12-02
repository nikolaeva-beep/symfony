<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Create or promote an administrator account')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Administrator email address');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower(trim((string) $input->getArgument('email')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $io->error('Enter a valid email address.');
            return Command::INVALID;
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]) ?? new User();
        $user->setEmail($email);

        if ($user->getId() === null) {
            $user->setFirstName($io->ask('First name', 'Site'));
            $user->setLastName($io->ask('Last name', 'Administrator'));
        }

        $question = new Question('Password (minimum 12 characters): ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);
        $password = $io->askQuestion($question);

        if (!is_string($password) || strlen($password) < 12) {
            $io->error('The password must contain at least 12 characters.');
            return Command::INVALID;
        }

        $question = new Question('Confirm password: ');
        $question->setHidden(true);
        $question->setHiddenFallback(false);
        if ($io->askQuestion($question) !== $password) {
            $io->error('Passwords do not match.');
            return Command::INVALID;
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $user->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $user->setActive(true);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(sprintf('Administrator account %s is ready.', $email));
        return Command::SUCCESS;
    }
}
