<?php
namespace App\Security;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
/** Argon2id when PHP supports it; otherwise salted PBKDF2-HMAC-SHA256. No Sodium dependency. */
final class PortablePasswordHasher implements PasswordHasherInterface
{
    private const ITERATIONS=600000;
    private const PREFIX='$snvlt$pbkdf2$';
    private function argon(): bool { return in_array('argon2id',password_algos(),true); }
    private function valid(string $p): bool { return strlen($p)<=4096; }
    public function hash(string $plainPassword): string
    {
        if (!$this->valid($plainPassword)) { throw new \InvalidArgumentException('Mot de passe trop long (4096 octets maximum).'); }
        if ($this->argon()) { return password_hash($plainPassword,PASSWORD_ARGON2ID,['memory_cost'=>65536,'time_cost'=>3,'threads'=>1]); }
        $salt=random_bytes(16);$derived=hash_pbkdf2('sha256',$plainPassword,$salt,self::ITERATIONS,32,true);
        return self::PREFIX.self::ITERATIONS.'$'.base64_encode($salt).'$'.base64_encode($derived);
    }
    public function verify(string $hashedPassword,string $plainPassword): bool
    {
        if (!$this->valid($plainPassword)) { return false; }
        if (str_starts_with($hashedPassword,self::PREFIX)) {
            $parts=explode('$',$hashedPassword);
            if (count($parts)!==6 || !ctype_digit($parts[3])) { return false; }
            $iterations=(int)$parts[3];$salt=base64_decode($parts[4],true);$expected=base64_decode($parts[5],true);
            if ($iterations<100000 || $iterations>1200000 || $salt===false || strlen($salt)!==16 || $expected===false || strlen($expected)!==32) { return false; }
            return hash_equals($expected,hash_pbkdf2('sha256',$plainPassword,$salt,$iterations,32,true));
        }
        if ((str_starts_with($hashedPassword,'$2y$') || str_starts_with($hashedPassword,'$2a$') || str_starts_with($hashedPassword,'$2b$')) && strlen($plainPassword)>72) { return false; }
        return password_verify($plainPassword,$hashedPassword);
    }
    public function needsRehash(string $hashedPassword): bool
    {
        if ($this->argon()) { return password_needs_rehash($hashedPassword,PASSWORD_ARGON2ID,['memory_cost'=>65536,'time_cost'=>3,'threads'=>1]); }
        if (!str_starts_with($hashedPassword,self::PREFIX)) { return true; }
        $parts=explode('$',$hashedPassword);return count($parts)!==6 || $parts[3]!=(string)self::ITERATIONS;
    }
}
