<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Author;
use App\Entity\Book;
use App\Repository\AuthorRepository;
use App\Repository\BookRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

// JSON API для Python-клієнта (як в Атестації-1, але дані з Doctrine).
#[Route('/api', name: 'api_')]
final class ApiController extends AbstractController
{
    // Кирилиця без И і з відступами — щоб відповідь було зручно читати
    private const JSON_OPTIONS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT;

    public function __construct(
        private readonly BookRepository $books,
        private readonly AuthorRepository $authors,
    ) {}

    // GET /api — що вміє API
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        return $this->respond([
            'name' => 'E-Book Library API',
            'endpoints' => [
                'GET /api/books' => 'список книг; параметри ?q=назва&author=slug',
                'GET /api/books/{id}' => 'одна книга за ID',
                'GET /api/authors' => 'список авторів з кількістю книг',
                'GET /api/authors/{id}' => 'автор і його книги',
            ],
        ]);
    }

    // GET /api/books?q=берк&author=ivan-franko
    #[Route('/books', name: 'books', methods: ['GET'])]
    public function books(
        #[MapQueryParameter] ?string $q = null,
        #[MapQueryParameter] ?string $author = null,
    ): JsonResponse {
        $books = array_map($this->bookToArray(...), $this->books->search($q, $author));

        return $this->respond(['count' => count($books), 'data' => $books]);
    }

    // GET /api/books/3
    #[Route('/books/{id}', name: 'book', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function book(int $id): JsonResponse
    {
        $book = $this->books->find($id);
        if ($book === null) {
            return $this->respond(['error' => "Книгу з ID $id не знайдено"], 404);
        }

        return $this->respond($this->bookToArray($book));
    }

    // GET /api/authors
    #[Route('/authors', name: 'authors', methods: ['GET'])]
    public function authors(): JsonResponse
    {
        $authors = $this->authors->withBooksCount();

        return $this->respond(['count' => count($authors), 'data' => $authors]);
    }

    // GET /api/authors/2
    #[Route('/authors/{id}', name: 'author', requirements: ['id' => Requirement::DIGITS], methods: ['GET'])]
    public function author(int $id): JsonResponse
    {
        $author = $this->authors->find($id);
        if ($author === null) {
            return $this->respond(['error' => "Автора з ID $id не знайдено"], 404);
        }

        return $this->respond([
            'id'         => $author->getId(),
            'name'       => $author->getName(),
            'slug'       => $author->getSlug(),
            'birth_year' => $author->getBirthYear(),
            'death_year' => $author->getDeathYear(),
            'bio'        => $author->getBio(),
            'books'      => array_map(static fn (Book $b): array => [
                'id' => $b->getId(), 'title' => $b->getTitle(), 'year' => $b->getYear(),
            ], $author->getBooks()->toArray()),
            'url'        => $this->generateUrl('site_author', ['slug' => $author->getSlug()]),
        ]);
    }

    /** JSON-відповідь з потрібними опціями кодування */
    private function respond(array $data, int $status = 200): JsonResponse
    {
        return (new JsonResponse($data, $status))->setEncodingOptions(self::JSON_OPTIONS);
    }

    /** Сутність → масив для JSON: віддаємо лише потрібні поля */
    private function bookToArray(Book $book): array
    {
        return [
            'id'          => $book->getId(),
            'title'       => $book->getTitle(),
            'slug'        => $book->getSlug(),
            'author'      => $book->getAuthor()?->getName(),
            'author_id'   => $book->getAuthor()?->getId(),
            'year'        => $book->getYear(),
            'genre'       => $book->getGenre(),
            'pages'       => $book->getPages(),
            'description' => $book->getDescription(),
            'url'         => $this->generateUrl('site_book', ['slug' => $book->getSlug()]),
        ];
    }
}
