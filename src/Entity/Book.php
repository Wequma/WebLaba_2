<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\BookRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

// Сутність «Книга» = рядок таблиці book. Багато книг належать одному автору.
#[ORM\Entity(repositoryClass: BookRepository::class)]
#[UniqueEntity(fields: ['slug'], message: 'Адреса {{ value }} вже зайнята іншою книгою.')]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Вкажіть назву книги.')]
    #[Assert\Length(min: 2, max: 150, minMessage: 'Назва — щонайменше {{ limit }} символи.', maxMessage: 'Назва — не довше {{ limit }} символів.')]
    private ?string $title = null;                 // 'Захар Беркут'

    // Параметр у URL сторінки книги: /book/zakhar-berkut
    #[ORM\Column(length: 160, unique: true)]
    #[Assert\NotBlank(message: 'Вкажіть адресу (slug).')]
    #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Лише малі латинські літери, цифри й дефіс.')]
    private ?string $slug = null;

    // Замість числа author_id — об'єкт Author. JOIN Doctrine зробить сам.
    #[ORM\ManyToOne(targetEntity: Author::class, inversedBy: 'books')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Оберіть автора.')]
    private ?Author $author = null;

    #[ORM\Column]
    #[Assert\NotNull(message: 'Вкажіть рік видання.')]
    #[Assert\Range(min: 1000, max: 2030, notInRangeMessage: 'Рік видання має бути між {{ min }} і {{ max }}.')]
    private ?int $year = null;                    // рік першого видання

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Вкажіть жанр.')]
    #[Assert\Length(max: 50)]
    private ?string $genre = null;                 // 'Повість'

    #[ORM\Column(nullable: true)]
    #[Assert\Positive(message: 'Кількість сторінок має бути більшою за нуль.')]
    #[Assert\LessThan(10000, message: 'Забагато сторінок для однієї книги.')]
    private ?int $pages = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000, maxMessage: 'Опис — не довше {{ limit }} символів.')]
    private ?string $description = null;

    public function getId(): ?int { return $this->id; }

    public function getTitle(): ?string { return $this->title; }
    public function setTitle(string $title): static { $this->title = $title; return $this; }

    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(string $slug): static { $this->slug = $slug; return $this; }

    public function getAuthor(): ?Author { return $this->author; }
    public function setAuthor(?Author $author): static { $this->author = $author; return $this; }

    public function getYear(): ?int { return $this->year; }
    public function setYear(int $year): static { $this->year = $year; return $this; }

    public function getGenre(): ?string { return $this->genre; }
    public function setGenre(string $genre): static { $this->genre = $genre; return $this; }

    public function getPages(): ?int { return $this->pages; }
    public function setPages(?int $pages): static { $this->pages = $pages; return $this; }

    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $description): static { $this->description = $description; return $this; }

    public function __toString(): string { return (string) $this->title; }
}
