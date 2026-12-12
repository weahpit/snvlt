<?php
namespace App\Twig;
use App\Entity\User;
use App\Service\MenuService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
final class NavigationExtension extends AbstractExtension
{
    public function __construct(private MenuService $menus) {}
    public function getFunctions(): array { return [new TwigFunction('snvlt_navigation',fn (User $u)=>$this->menus->tree($u))]; }
}
