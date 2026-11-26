<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Author;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Author> */
final class AuthorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Author::class);
    }

    /**
     * Автори з кількістю книг — ОДНИМ запитом (без N+1).
     *
     * @return list<array{id: int, name: string, slug: string, birthYear: ?int, deathYear: ?int, books_count: int}>
     */
    public function withBooksCount(): array
    {
        $rows = $this->createQueryBuilder('a')          // FROM App\Entity\Author a
            ->select('a.id', 'a.name', 'a.slug', 'a.birthYear', 'a.deathYear', 'COUNT(b.id) AS books_count')
            ->leftJoin('a.books', 'b')                  // JOIN за зв'язком, без ON — Doctrine знає ключі
            ->groupBy('a.id')
            ->orderBy('a.name', 'ASC')
            ->getQuery()
            ->getArrayResult();                         // масиви, а не об'єкти: для списку досить

        return array_map(
            static fn (array $r): array => [...$r, 'books_count' => (int) $r['books_count']],
            $rows,
        );
    }
}
