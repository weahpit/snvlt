<?php

namespace App\Twig;

use App\Service\Security\AntiBotService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AntiBotExtension extends AbstractExtension
{
    public function __construct(private AntiBotService $antiBotService)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('antibot_challenge', [$this->antiBotService, 'createChallenge']),
        ];
    }
}
