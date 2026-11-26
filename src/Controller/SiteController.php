<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Author;
use App\Entity\Book;
use App\Repository\AuthorRepository;
use App\Repository\BookRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

// Сайт на Twig: контролер повертає повноцінну HTML-сторінку, а не JSON.
final class SiteController extends AbstractController
{
    public function __construct(
        private readonly BookRepository $books,
        private readonly AuthorRepository $authors,
    ) {}

    // GET /?q=берк&author=ivan-franko — список книг з пошуком за назвою (QueryBuilder)
    #[Route('/', name: 'site_home', methods: ['GET'])]
    public function index(
        #[MapQueryParameter] ?string $q = null,
        #[MapQueryParameter] ?string $author = null,
    ): Response {
        return $this->render('site/index.html.twig', [
            'books'   => $this->books->search($q, $author),
            'authors' => $this->authors->withBooksCount(),
            'q'       => $q,
            'author'  => $author,
        ]);
    }

    // GET /book/zakhar-berkut — сторінка однієї книги, параметр у URL.
    // Книгу за slug шукає Symfony сам (#[MapEntity]); немає такої — 404 без жодного if.
    #[Route('/book/{slug}', name: 'site_book', methods: ['GET'])]
    public function book(#[MapEntity(mapping: ['slug' => 'slug'])] Book $book): Response
    {
        return $this->render('site/book.html.twig', ['book' => $book]);
    }

    // GET /author/ivan-franko — інформація про автора і всі його книги
    #[Route('/author/{slug}', name: 'site_author', methods: ['GET'])]
    public function author(#[MapEntity(mapping: ['slug' => 'slug'])] Author $author): Response
    {
        return $this->render('site/author.html.twig', ['author' => $author]);
    }
}
