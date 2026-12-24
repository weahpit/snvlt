<?php

namespace App\Service\Security;

/**
 * Limitation des tentatives de connexion par couple IP + email et par IP.
 */
class LoginThrottler
{
    private const MAX_PER_ACCOUNT = 5;
    private const MAX_PER_IP = 25;
    private const WINDOW_SECONDS = 900; // 15 minutes

    public function __construct(private SecurityRateLimiter $limiter)
    {
    }

    public function isLoginBlocked(string $ip, string $email): bool
    {
        return $this->limiter->isOver($this->accountKey($ip, $email), self::MAX_PER_ACCOUNT)
            || $this->limiter->isOver($this->ipKey($ip), self::MAX_PER_IP);
    }

    public function registerLoginFailure(string $ip, string $email): void
    {
        $this->limiter->hit($this->accountKey($ip, $email), self::WINDOW_SECONDS);
        $this->limiter->hit($this->ipKey($ip), self::WINDOW_SECONDS);
    }

    public function clearLogin(string $ip, string $email): void
    {
        $this->limiter->reset($this->accountKey($ip, $email));
        $this->limiter->reset($this->ipKey($ip));
    }

    private function accountKey(string $ip, string $email): string
    {
        return 'login.account|' . strtolower(trim($email)) . '|' . $ip;
    }

    private function ipKey(string $ip): string
    {
        return 'login.ip|' . $ip;
    }
}
