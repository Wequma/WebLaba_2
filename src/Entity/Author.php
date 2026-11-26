<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AuthorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

// Сутність «Автор» = рядок таблиці author. Один автор — багато книг.
#[ORM\Entity(repositoryClass: AuthorRepository::class)]
#[UniqueEntity(fields: ['slug'], message: 'Адреса {{ value }} вже зайнята іншим автором.')]
class Author
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Вкажіть ім\'я автора.')]
    #[Assert\Length(min: 2, max: 100, minMessage: 'Ім\'я — щонайменше {{ limit }} символи.', maxMessage: 'Ім\'я — не довше {{ limit }} символів.')]
    private ?string $name = null;                  // 'Іван Франко'

    // Параметр у URL сторінки автора: /author/ivan-franko
    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank(message: 'Вкажіть адресу (slug).')]
    #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Лише малі латинські літери, цифри й дефіс.')]
    private ?string $slug = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 1000, max: 2026, notInRangeMessage: 'Рік народження має бути між {{ min }} і {{ max }}.')]
    private ?int $birthYear = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Range(min: 1000, max: 2026, notInRangeMessage: 'Рік смерті має бути між {{ min }} і {{ max }}.')]
    private ?int $deathYear = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000, maxMessage: 'Біографія — не довше {{ limit }} символів.')]
    private ?string $bio = null;

    /** @var Collection<int, Book> книги автора — зворотний бік зв'язку, колонки в БД під нього немає */
    #[ORM\OneToMany(targetEntity: Book::class, mappedBy: 'author')]
    #[ORM\OrderBy(['year' => 'ASC'])]
    private Collection $books;

    public function __construct()
    {
        $this->books = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getName(): ?string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(string $slug): static { $this->slug = $slug; return $this; }

    public function getBirthYear(): ?int { return $this->birthYear; }
    public function setBirthYear(?int $birthYear): static { $this->birthYear = $birthYear; return $this; }

    public function getDeathYear(): ?int { return $this->deathYear; }
    public function setDeathYear(?int $deathYear): static { $this->deathYear = $deathYear; return $this; }

    public function getBio(): ?string { return $this->bio; }
    public function setBio(?string $bio): static { $this->bio = $bio; return $this; }

    /** @return Collection<int, Book> */
    public function getBooks(): Collection { return $this->books; }

    // Перевірка, яку не описати одним атрибутом: рік смерті має бути після року народження
    #[Assert\Callback]
    public function validateYears(ExecutionContextInterface $context): void
    {
        if ($this->birthYear !== null && $this->deathYear !== null && $this->deathYear <= $this->birthYear) {
            $context->buildViolation('Рік смерті має бути пізніше за рік народження.')
                ->atPath('deathYear')
                ->addViolation();
        }
    }

    // Роки життя для показу: «1856–1916»
    public function getLifeYears(): string
    {
        if ($this->birthYear === null) {
            return '';
        }

        return $this->birthYear.'–'.($this->deathYear ?? '');
    }

    // EasyAdmin показує автора у випадному списку саме так
    public function __toString(): string { return (string) $this->name; }
}
