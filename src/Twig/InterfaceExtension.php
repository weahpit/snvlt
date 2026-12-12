<?php
namespace App\Twig;
use App\Service\ApplicationOptions;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
final class InterfaceExtension extends AbstractExtension
{
    public function __construct(private ApplicationOptions $options) {}
    public function getFunctions(): array { return [new TwigFunction('snvlt_login_image',fn ()=>$this->options->image())]; }
}
