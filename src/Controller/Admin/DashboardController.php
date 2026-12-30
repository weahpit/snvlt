<?php

namespace App\Controller\Admin;

use App\Controller\Admin\Blog\ArticleBlogCrudController;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\UserMenu;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\User\UserInterface;

#[AdminDashboard(
    routePath: '/admin-snvlt',
    routeName: 'admin'
)]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly AdminUrlGenerator $adminUrlGenerator
    ) {
    }

    /**
     * Page d'accueil de l'administration.
     */
    public function index(): Response
    {
        $url = $this->adminUrlGenerator
            ->setController(ArticleBlogCrudController::class)
            ->generateUrl();

        return $this->redirect($url);
    }

    /**
     * Configuration générale.
     */
    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('SNVLT ADMIN');
    }

    /**
     * Menu utilisateur.
     */
    public function configureUserMenu(UserInterface $user): UserMenu
    {
        $userMenu = parent::configureUserMenu($user)
            ->setName($user->getUserIdentifier());

        if (method_exists($user, 'getPhoto')) {
            $photo = $user->getPhoto();

            if (!empty($photo)) {
                $userMenu->setAvatarUrl(
                    'https://boislegal.ci/images/uploads/users/'
                    . rawurlencode(basename((string) $photo))
                );
            }
        }

        return $userMenu
            ->displayUserAvatar(true);
    }

    /**
     * Ressources CSS.
     */
    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addCssFile('css/admin.css');
    }

    /**
     * Menu principal.
     *
     * EasyAdmin 5.12 :
     * MenuItem::linkTo(
     *     ControllerCrud::class,
     *     'Libellé',
     *     'icone'
     * )
     */
    public function configureMenuItems(): iterable
    {
        /*
         * ACTUALITÉS / BLOG
         */
        yield MenuItem::subMenu(
            'Actualités / Blog',
            'fas fa-newspaper'
        )->setSubItems([

            MenuItem::linkTo(
                \App\Controller\Admin\Blog\ArticleBlogCrudController::class,
                'Tous les articles',
                'fas fa-newspaper'
            ),

            MenuItem::linkTo(
                \App\Controller\Admin\Blog\CategorieCrudController::class,
                'Catégories',
                'fas fa-list'
            ),

            MenuItem::linkTo(
                \App\Controller\Admin\Blog\CommentCrudController::class,
                'Commentaires',
                'fas fa-comment'
            ),

            MenuItem::linkTo(
                \App\Controller\Admin\Blog\MediaCrudController::class,
                'Media',
                'fas fa-photo-video'
            ),
        ]);

        /*
         * INFORMATIONS PUBLIQUES
         */
        yield MenuItem::subMenu(
            'Informations publiques',
            'fas fa-newspaper'
        )->setSubItems([

            MenuItem::linkTo(
                \App\Controller\Admin\GroupePublicationCrudController::class,
                'Groupes',
                'fas fa-newspaper'
            ),

            MenuItem::linkTo(
                \App\Controller\Admin\CategoryPublicationCrudController::class,
                'Catégories',
                'fas fa-list'
            ),
        ]);

        /*
         * AUTRES RUBRIQUES
         */
        yield MenuItem::subMenu(
            'Autres rubriques',
            'fas fa-tools'
        )->setSubItems([

            MenuItem::linkTo(
                \App\Controller\Admin\Securite\AutresRubriquesCrudController::class,
                'Infos sur le ministre',
                'fas fa-tools'
            ),
        ]);

        /*
         * CONFIGURATION
         */
        yield MenuItem::subMenu(
            'Configuration',
            'fas fa-tools'
        )->setSubItems([

            MenuItem::linkTo(
                \App\Controller\Admin\Securite\OptionCrudController::class,
                'Options',
                'fas fa-cog'
            ),
        ]);
    }
}
