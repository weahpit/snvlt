<?php
namespace App\Security;
use App\Entity\User;
use Symfony\Component\Uid\Uuid;
use Doctrine\DBAL\Connection;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
final class EmailCode
{
    public function __construct(private Connection $db, private MailerInterface $mailer,
        #[Autowire('%kernel.secret%')] private string $secret,
        #[Autowire('%env(MAIL_FROM)%')] private string $from) {}
    public function issue(User $user, string $purpose): string
    {
        $id = Uuid::v7()->toRfc4122(); $code = sprintf('%06d', random_int(0,999999));
        $this->db->transactional(function () use ($user, $purpose, $id, $code): void {
            // Serialize per-user sends: minimum 60 seconds, maximum 3 sends / 15 minutes.
            $this->db->executeQuery("SELECT pg_advisory_xact_lock(hashtextextended(CAST(:id AS text), 0))", ['id'=>'snvlt:email:'.$user->getId()])->fetchOne();
            $recent = (int)$this->db->fetchOne('SELECT COUNT(*) FROM auth_email_code WHERE user_id=:u AND created_at>:n', ['u'=>$user->getId(),'n'=>time()-900]);
            $last = (int)$this->db->fetchOne('SELECT MAX(created_at) FROM auth_email_code WHERE user_id=:u', ['u'=>$user->getId()]);
            if ($recent >= 3 || $last > time()-60) { throw new \RuntimeException('Veuillez patienter avant de demander un nouveau code.'); }
            $this->db->executeStatement('UPDATE auth_email_code SET used=true WHERE user_id=:u AND purpose=:p', ['u'=>$user->getId(),'p'=>$purpose]);
            $this->db->insert('auth_email_code', ['id'=>$id,'user_id'=>$user->getId(),'purpose'=>$purpose,'code_hash'=>hash_hmac('sha256', $id.':'.$code, $this->secret),'created_at'=>time(),'expires_at'=>time()+300,'attempts'=>0,'used'=>'false']);
        });
        try {
            $this->mailer->send((new Email())->from($this->from)->to($user->getEmail())
                ->subject('SNVLT · Votre code de sécurité')
                ->text("Votre code de sécurité : $code\nValable 5 minutes, une seule fois. Ne le communiquez à personne.\nSi vous n'êtes pas à l'origine de cette demande, contactez votre administrateur."));
        } catch (\Throwable $e) {
            $this->db->executeStatement('UPDATE auth_email_code SET used=true WHERE id=:id', ['id'=>$id]);
            throw new \RuntimeException('Envoi du code indisponible. Réessayez plus tard.', 0, $e);
        }
        return $id;
    }
    public function verify(string $id, string $userId, string $purpose, string $code): bool
    {
        if (!Uuid::isValid($id) || !Uuid::isValid($userId)) { return false; }
        return $this->db->transactional(function () use ($id,$userId,$purpose,$code): bool {
            $r=$this->db->fetchAssociative('SELECT * FROM auth_email_code WHERE id=:id FOR UPDATE', ['id'=>$id]);
            if (!$r || !hash_equals((string)$r['user_id'], $userId) || $r['purpose']!==$purpose || filter_var($r['used'], FILTER_VALIDATE_BOOL)
                || (int)$r['expires_at']<time() || (int)$r['attempts']>=3) { return false; }
            $valid=preg_match('/^\d{6}$/D', $code) && hash_equals($r['code_hash'],hash_hmac('sha256',$id.':'.$code,$this->secret));
            $this->db->executeStatement('UPDATE auth_email_code SET attempts=attempts+1, used=:used WHERE id=:id', ['used'=>$valid ? 'true' : 'false','id'=>$id]);
            return (bool)$valid;
        });
    }
}
