<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Author;
use App\Entity\Book;
use App\Repository\AuthorRepository;
use App\Repository\BookRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Validator\Validator\ValidatorInterface;

// php bin/console app:books:import
// Початкове наповнення з data/books.json: автори й книги української класики.
// Таблиці створюють міграції, а дані сюди кладе Doctrine — без ручного SQL.
// Повторний запуск безпечний: наявні записи (за slug) оновлюються, а не дублюються.
#[AsCommand(name: 'app:books:import', description: 'Імпортує авторів і книги з data/books.json')]
final class ImportBooksCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AuthorRepository $authors,
        private readonly BookRepository $books,
        private readonly ValidatorInterface $validator,
        #[Autowire('%kernel.project_dir%/data/books.json')]
        private readonly string $dataFile,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $data = json_decode((string) file_get_contents($this->dataFile), true, flags: JSON_THROW_ON_ERROR);

        /** @var array<string, Author> $bySlug */
        $bySlug = [];
        foreach ($data['authors'] as $row) {
            $author = $this->authors->findOneBy(['slug' => $row['slug']]) ?? new Author();
            $author->setName($row['name'])
                ->setSlug($row['slug'])
                ->setBirthYear($row['birth_year'] ?? null)
                ->setDeathYear($row['death_year'] ?? null)
                ->setBio($row['bio'] ?? null);
            $this->em->persist($author);
            $bySlug[$row['slug']] = $author;
        }

        $count = 0;
        foreach ($data['books'] as $row) {
            $book = $this->books->findOneBy(['slug' => $row['slug']]) ?? new Book();
            $book->setTitle($row['title'])
                ->setSlug($row['slug'])
                ->setAuthor($bySlug[$row['author']] ?? null)
                ->setYear($row['year'])
                ->setGenre($row['genre'])
                ->setPages($row['pages'] ?? null)
                ->setDescription($row['description'] ?? null);

            // Ті самі правила валідації, що й у формах адмінки
            $errors = $this->validator->validate($book);
            if (count($errors) > 0) {
                $io->warning(sprintf('Пропускаю «%s»: %s', $row['title'], $errors[0]->getMessage()));
                continue;
            }

            $this->em->persist($book);
            ++$count;
        }

        $this->em->flush();          // одна транзакція з усіма змінами
        $io->success(sprintf('Авторів: %d, книг: %d.', count($bySlug), $count));

        return Command::SUCCESS;
    }
}
