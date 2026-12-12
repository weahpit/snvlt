<?php
namespace App\Security;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
/** Persistent guards shared by all PHP workers. Lock account AND source IP. */
final class AttemptGuard
{
    public function __construct(private Connection $db, #[Autowire('%kernel.secret%')] private string $secret) {}
    public function keys(string $email, string $ip): array
    {
        return [hash_hmac('sha256', 'account:'.mb_strtolower(trim($email)), $this->secret), hash_hmac('sha256', 'ip:'.$ip, $this->secret)];
    }
    public function remaining(array $keys): int
    {
        $wait = 0;
        foreach ($keys as $key) {
            $value = $this->db->fetchOne('SELECT GREATEST(0, blocked_until - :now) FROM auth_guard WHERE guard_key = :key', ['now'=>time(),'key'=>$key]);
            $wait = max($wait, (int)$value);
        }
        return $wait;
    }
    public function fail(array $keys): int
    {
        sort($keys);
        return $this->db->transactional(function () use ($keys): int {
            $wait = 0; $now = time();
            foreach ($keys as $key) {
                $this->db->executeStatement('INSERT INTO auth_guard (id, guard_key) VALUES (:id, :key) ON CONFLICT (guard_key) DO NOTHING', ['id'=>Uuid::v7()->toRfc4122(),'key'=>$key]);
                $row = $this->db->fetchAssociative('SELECT * FROM auth_guard WHERE guard_key = :key FOR UPDATE', ['key'=>$key]);
                if ((int)$row['blocked_until'] > $now) { $wait = max($wait, (int)$row['blocked_until'] - $now); continue; }
                $level = ((int)$row['last_failure'] < $now - 86400) ? 0 : (int)$row['level'];
                $failures = ((int)$row['last_failure'] < $now - 86400) ? 1 : (int)$row['failures'] + 1;
                $until = 0;
                if ($failures >= 3) { $until = $now + ($level === 0 ? 300 : 900); $level++; $failures = 0; }
                $this->db->executeStatement('UPDATE auth_guard SET failures=:f, level=:l, blocked_until=:b, last_failure=:n WHERE guard_key=:k', ['f'=>$failures,'l'=>$level,'b'=>$until,'n'=>$now,'k'=>$key]);
                $wait = max($wait, $until - $now);
            }
            return max(0, $wait);
        });
    }
    public function success(string $accountKey): void
    {
        // Do not reset recurrence or source IP limits by logging in successfully.
        $this->db->executeStatement('UPDATE auth_guard SET failures=0 WHERE guard_key=:k', ['k'=>$accountKey]);
    }
}
