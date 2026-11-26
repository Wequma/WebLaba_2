<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Адмінка на /admin. Подвійний захист: access_control у security.yaml + #[IsGranted] тут.
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractDashboardController
{
    // /admin одразу відкриває список книг, а не стандартну welcome-сторінку EasyAdmin
    public function index(): Response
    {
        return $this->redirectToRoute('admin_book_index');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('📚 Електронна бібліотека · адмінка')
            ->setLocales(['uk']);
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToRoute('На сайт', 'fa fa-arrow-left', 'site_home');
        yield MenuItem::section('Бібліотека');
        yield MenuItem::linkTo(BookCrudController::class, 'Книги', 'fa fa-book');
        yield MenuItem::linkTo(AuthorCrudController::class, 'Автори', 'fa fa-user-pen');
    }
}
