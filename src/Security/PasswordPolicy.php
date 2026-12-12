<?php
namespace App\Security;
final class PasswordPolicy
{
    public function getMaximum(): int { return 4096; }
    public function isLengthValid(string $password): bool { $n=mb_strlen($password); return $n>=8 && strlen($password)<=4096; }
    public function validate(string $password): void
    {
        if (!$this->isLengthValid($password)) { throw new \InvalidArgumentException('Le mot de passe doit contenir au minimum 8 caractères (limite technique : 4096 octets).'); }
    }
}
