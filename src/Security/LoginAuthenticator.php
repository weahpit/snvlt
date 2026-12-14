<?php
namespace App\Security;
use App\Entity\User;
use App\Service\DatabaseReadiness;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\{Request, Response, RedirectResponse};
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\{AuthenticationException, CustomUserMessageAuthenticationException};
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\{Passport, SelfValidatingPassport};
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
final class LoginAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(private EntityManagerInterface $em, private AttemptGuard $guard,
        private PortablePasswordHasher $portable, private HumanChallenge $human, private EmailCode $codes, private PasswordPolicy $policy, private UserPasswordHasherInterface $hasher,
        private \App\Service\ExerciseService $exercises, private DatabaseReadiness $readiness, private CsrfTokenManagerInterface $csrf, private UrlGeneratorInterface $urls) {}
    public function supports(Request $r): ?bool
    { return $r->isMethod('POST') && in_array($r->attributes->get('_route'), ['app_login','app_otp'], true); }
    private function reject(string $message): never { throw new CustomUserMessageAuthenticationException($message); }
    public function authenticate(Request $r): Passport
    {
        if ($this->readiness->status() !== 'ready') { $this->reject('Installation de la base incomplète ou indisponible. Contactez votre administrateur.'); }
        $otp = $r->attributes->get('_route') === 'app_otp';
        if (!$this->csrf->isTokenValid(new CsrfToken($otp?'otp':'login', $r->request->getString('_csrf_token')))) {
            $this->reject('Formulaire expiré. Rechargez la page.');
        }
        $s = $r->getSession();
        if ($otp) {
            $pending = $s->get('pending_login');
            if (!is_array($pending) || $pending['expires'] < time()) { $s->remove('pending_login'); $this->reject('Code expiré. Recommencez la connexion.'); }
            $user = $this->em->find(User::class, $pending['user']);
            if (!$user || !hash_equals($pending['password_hash'], $user->getPassword())) { $s->remove('pending_login'); $this->reject('Recommencez la connexion.'); }
            $keys = $this->guard->keys($user->getEmail(), $r->getClientIp() ?? 'unknown');
            $this->checkBlocked($keys);
            if (!$this->codes->verify($pending['code_id'], $user->getId(), 'login', trim($r->request->getString('code')))) {
                $wait = $this->guard->fail($keys);
                if ($wait) { $s->remove('pending_login'); $this->reject('Accès temporairement verrouillé. Patientez '.(int)ceil($wait/60).' minute(s).'); }
                $this->reject('Code invalide ou expiré.');
            }
        } else {
            $s->remove('pending_login');
            $email = mb_strtolower(trim($r->request->getString('email')));
            if (mb_strlen($email)>180) { $this->reject('Identifiants incorrects.'); }
            $s->set('last_email', $email);
            $keys = $this->guard->keys($email, $r->getClientIp() ?? 'unknown');
            $this->checkBlocked($keys);
            if (!$this->human->check($r)) {
                $wait = $this->guard->fail($keys);
                $this->reject($wait ? 'Accès temporairement verrouillé. Patientez '.(int)ceil($wait/60).' minute(s).' : 'Vérification anti-robot incorrecte ou expirée.');
            }
            $password = $r->request->getString('password');
            $user = $this->em->getRepository(User::class)->findOneBy(['email'=>$email]);
            // Dummy verification reduces the account-existence timing difference.
            $valid = $this->policy->isLengthValid($password) && ($user ? $this->hasher->isPasswordValid($user, $password) : $this->portable->verify('$snvlt$pbkdf2$600000$c252bHQtZHVtbXktc2FsdA==$IAEQJBp1JfnsXQ8XDB6LXYEWo+n+nrshn7kNEuenKtQ=', $password));
            if (!$user || !$user->isActive() || !$valid) {
                $wait = $this->guard->fail($keys);
                $this->reject($wait ? 'Accès temporairement verrouillé. Patientez '.(int)ceil($wait/60).' minute(s).' : 'Identifiants incorrects.');
            }
            try {$this->exercises->select($user,$r->request->getString('exercise'));} catch (\Symfony\Component\Security\Core\Exception\AccessDeniedException $e) {$this->reject('Exercice non autorisé : choisissez un exercice ouvert ou prolongé, ou la sélection automatique. Contactez le Super Admin si aucun exercice n’est ouvert.');}
            if ($user->isTwoFactorEnabled()) {
                try { $id = $this->codes->issue($user, 'login'); }
                catch (\RuntimeException $e) { $this->reject($e->getMessage()); }
                $s->set('pending_login', ['user'=>$user->getId(),'code_id'=>$id,'expires'=>time()+300,'password_hash'=>$user->getPassword()]);
                // No authenticated token exists before the second factor is validated.
                $this->reject('Saisissez le code envoyé par email.');
            }
        }
        if (!$user->isActive() || !$this->exercises->current($user)) {$this->reject('Compte ou exercice non autorisé.');}
        $this->checkBlocked($keys);
        $s->remove('pending_login'); $this->guard->success($keys[0]);
        return new SelfValidatingPassport(new UserBadge($user->getUserIdentifier(), fn () => $user));
    }
    private function checkBlocked(array $keys): void
    {
        $wait=$this->guard->remaining($keys);
        if ($wait>0) { $this->reject('Accès temporairement verrouillé. Patientez '.(int)ceil($wait/60).' minute(s).'); }
    }
    public function onAuthenticationSuccess(Request $r, TokenInterface $token, string $firewallName): ?Response
    { $r->getSession()->set('snvlt_last_activity',time());return new RedirectResponse($this->urls->generate('app_dashboard')); }
    public function onAuthenticationFailure(Request $r, AuthenticationException $exception): ?Response
    {
        $pending=$r->getSession()->get('pending_login');
        if (!$pending || $r->attributes->get('_route') === 'app_otp') { $r->getSession()->getFlashBag()->add('error', $exception->getMessageKey()); }
        return new RedirectResponse($this->urls->generate($pending?'app_otp':'app_login'));
    }
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    { return new RedirectResponse($this->urls->generate('app_login')); }
}
