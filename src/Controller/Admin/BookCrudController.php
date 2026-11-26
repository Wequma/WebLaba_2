<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Book;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\NumericFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\TextFilter;

// CRUD для книг: одна сутність = один клас. Списки, форми й пошук EasyAdmin збирає сам.
final class BookCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Book::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('книгу')
            ->setEntityLabelInPlural('Книги')
            ->setSearchFields(['title', 'genre', 'author.name'])
            ->setDefaultSort(['title' => 'ASC'])
            ->setPaginatorPageSize(10);          // 10 на сторінку: Python-клієнт іде за rel="next"
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('title', 'Назва');
        yield SlugField::new('slug', 'Адреса (slug)')->setTargetFieldName('title')->hideOnIndex();
        yield AssociationField::new('author', 'Автор');      // ManyToOne → випадний список
        yield IntegerField::new('year', 'Рік')->setThousandsSeparator('');
        yield TextField::new('genre', 'Жанр');
        yield IntegerField::new('pages', 'Сторінок')->hideOnIndex();
        yield TextareaField::new('description', 'Опис')->hideOnIndex();
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(EntityFilter::new('author', 'Автор'))
            ->add(TextFilter::new('genre', 'Жанр'))
            ->add(NumericFilter::new('year', 'Рік'));
    }
}
