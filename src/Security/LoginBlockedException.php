<?php

namespace App\Security;

use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

/**
 * Signale que l'acces a la connexion est temporairement bloque apres plusieurs echecs.
 */
class LoginBlockedException extends CustomUserMessageAuthenticationException
{
    public function __construct(string $message = 'Trop de tentatives de connexion échouées. Votre accès est temporairement bloqué.')
    {
        parent::__construct($message);
    }
}
