<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// php bin/console app:admin:create admin@example.com
// Пароль вводиться приховано в терміналі й ніде не зберігається відкритим текстом:
// у БД потрапляє лише хеш, тож у репозиторій пароль не потрапить.
#[AsCommand(name: 'app:admin:create', description: 'Створює адміністратора (ROLE_ADMIN) або змінює пароль наявного')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::OPTIONAL, 'Email адміністратора');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = $input->getArgument('email') ?? $io->ask('Email адміністратора');
        $errors = $this->validator->validate($email, [new Assert\NotBlank(), new Assert\Email()]);
        if (count($errors) > 0) {
            $io->error('Некоректний email: '.$errors[0]->getMessage());

            return Command::FAILURE;
        }

        // setHidden(true): символи пароля не видно під час введення
        $password = $io->askQuestion((new Question('Пароль (не менше 8 символів)'))->setHidden(true)->setHiddenFallback(false));
        $repeat = $io->askQuestion((new Question('Повторіть пароль'))->setHidden(true)->setHiddenFallback(false));

        if (!is_string($password) || mb_strlen($password) < 8) {
            $io->error('Пароль має бути не коротшим за 8 символів.');

            return Command::FAILURE;
        }
        if ($password !== $repeat) {
            $io->error('Паролі не збігаються.');

            return Command::FAILURE;
        }

        $user = $this->users->findOneBy(['email' => $email]);
        $isNew = $user === null;
        $user ??= (new User())->setEmail($email);

        $user->setRoles(['ROLE_ADMIN']);
        $user->setPassword($this->hasher->hashPassword($user, $password));   // зберігаємо лише хеш

        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('%s %s (ROLE_ADMIN).', $isNew ? 'Створено адміністратора' : 'Оновлено пароль для', $email));

        return Command::SUCCESS;
    }
}
