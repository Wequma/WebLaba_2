<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Author;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class AuthorCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Author::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('автора')
            ->setEntityLabelInPlural('Автори')
            ->setSearchFields(['name'])
            ->setDefaultSort(['name' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('name', "Ім'я");
        yield SlugField::new('slug', 'Адреса (slug)')->setTargetFieldName('name')->hideOnIndex();
        yield IntegerField::new('birthYear', 'Рік народження')->setThousandsSeparator('');
        yield IntegerField::new('deathYear', 'Рік смерті')->setThousandsSeparator('');
        yield TextareaField::new('bio', 'Біографія')->hideOnIndex();
        // OneToMany: у списку — кількість книг автора; редагують зв'язок з боку книги
        yield AssociationField::new('books', 'Книг')->onlyOnIndex();
    }
}
