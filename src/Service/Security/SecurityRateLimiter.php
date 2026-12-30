<?php

namespace App\Service\Security;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Compteur de tentatives stocké dans cache.app (aucune dépendance supplémentaire).
 * Fenêtre glissante simple : chaque "hit" redéfinit l'expiration du compteur.
 */
class SecurityRateLimiter
{
    public function __construct(
        #[Autowire(service: 'cache.app')]
        private CacheItemPoolInterface $cache
    ) {
    }

    public function count(string $key): int
    {
        $item = $this->cache->getItem($this->normalizeKey($key));
        if (!$item->isHit()) {
            return 0;
        }
        $data = $item->get();
        if (!is_array($data) || ($data['exp'] ?? 0) < time()) {
            return 0;
        }

        return (int) ($data['count'] ?? 0);
    }

    public function isOver(string $key, int $max): bool
    {
        return $this->count($key) >= $max;
    }

    public function hit(string $key, int $ttlSeconds): int
    {
        $normalizedKey = $this->normalizeKey($key);
        $item = $this->cache->getItem($normalizedKey);
        $data = $item->isHit() ? $item->get() : null;
        $now = time();

        if (!is_array($data) || ($data['exp'] ?? 0) < $now) {
            $data = ['count' => 0, 'exp' => $now + $ttlSeconds];
        }

        $data['count'] = (int) ($data['count'] ?? 0) + 1;

        $item->set($data);
        $item->expiresAt(new \DateTimeImmutable('@' . (int) $data['exp']));
        $this->cache->save($item);

        return (int) $data['count'];
    }

    public function remainingSeconds(string $key): int
    {
        $item = $this->cache->getItem($this->normalizeKey($key));
        if (!$item->isHit()) {
            return 0;
        }
        $data = $item->get();
        if (!is_array($data) || ($data['exp'] ?? 0) < time()) {
            return 0;
        }

        return max(0, (int) ($data['exp'] ?? 0) - time());
    }

    public function reset(string $key): void
    {
        $this->cache->deleteItem($this->normalizeKey($key));
    }

    private function normalizeKey(string $key): string
    {
        // Les caractères réservés PSR-6 sont évités par le hash.
        return 'snvlt_rl_' . hash('sha256', $key);
    }
}
