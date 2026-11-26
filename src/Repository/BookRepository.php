<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Book> */
final class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    /**
     * Пошук книг за назвою і фільтр за автором. Запит будується по шматочку — це і є QueryBuilder.
     * Кожен параметр необов'язковий: не передали — умову не додаємо.
     *
     * @param ?string $title  частина назви книги ('берк')
     * @param ?string $author slug автора ('ivan-franko')
     *
     * @return list<Book>
     */
    public function search(?string $title = null, ?string $author = null): array
    {
        $qb = $this->createQueryBuilder('b')               // FROM App\Entity\Book b
            ->innerJoin('b.author', 'a')
            ->addSelect('a')                               // автора забираємо одразу: один запит замість N+1
            ->orderBy('b.title', 'ASC');

        if ($title !== null && trim($title) !== '') {
            // LIKE у SQLite ігнорує регістр лише для латиниці, тому кирилицю
            // шукаємо у двох написаннях: «беркут» і «Беркут»
            $lower = mb_strtolower(trim($title));
            $capital = mb_strtoupper(mb_substr($lower, 0, 1)).mb_substr($lower, 1);
            $qb->andWhere('b.title LIKE :lower OR b.title LIKE :capital')
               ->setParameter('lower', '%'.$lower.'%')    // значення окремо від запиту — SQL-ін'єкції не буде
               ->setParameter('capital', '%'.$capital.'%');
        }

        if ($author !== null && $author !== '') {
            $qb->andWhere('a.slug = :author')
               ->setParameter('author', $author);
        }

        return $qb->getQuery()->getResult();               // список об'єктів Book
    }
}
