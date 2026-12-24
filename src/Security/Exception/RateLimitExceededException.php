<?php

namespace App\Security\Exception;

use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

/**
 * Levée quand le nombre de tentatives de connexion autorisées est dépassé.
 */
class RateLimitExceededException extends CustomUserMessageAuthenticationException
{
}
