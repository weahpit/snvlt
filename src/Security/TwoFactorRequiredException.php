<?php

namespace App\Security;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

class TwoFactorRequiredException extends AuthenticationException
{
    public function getMessageKey(): string
    {
        return 'Un code de verification en deux etapes est requis.';
    }
}
