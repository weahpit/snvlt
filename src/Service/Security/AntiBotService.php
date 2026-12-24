<?php

namespace App\Service\Security;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Protection anti-bot sans dépendance externe :
 *  - défi arithmétique à réponse unique stocké en session ;
 *  - champ honeypot invisible ;
 *  - piège temporel (soumission trop rapide refusée) ;
 *  - expiration du défi (30 minutes).
 */
class AntiBotService
{
    private const SESSION_PREFIX = '_snvlt_antibot_';
    private const CHALLENGE_TTL = 1800;
    private const MIN_FILL_SECONDS = 2;

    public function __construct(
        private RequestStack $requestStack,
        private TranslatorInterface $translator
    ) {
    }

    /**
     * Crée et stocke un défi pour le contexte donné (login, register, reset_password, register_member).
     *
     * @return array{question: string, token: string}
     */
    public function createChallenge(string $context): array
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return ['question' => '', 'token' => ''];
        }

        $left = random_int(2, 9);
        $right = random_int(2, 9);
        $token = bin2hex(random_bytes(16));
        $answer = (string) ($left + $right);

        $request->getSession()->set($this->sessionKey($context), [
            'token' => $token,
            'answer_hash' => hash('sha256', $answer . '|' . $token),
            'issued_at' => time(),
            'expires_at' => time() + self::CHALLENGE_TTL,
        ]);

        return [
            'question' => $left . ' + ' . $right,
            'token' => $token,
        ];
    }

    /**
     * Valide le défi. Retourne null si la vérification est correcte, sinon un message d'erreur.
     *
     * @param array<string, mixed>|null $data Données du formulaire (par défaut les paramètres POST)
     */
    public function validate(Request $request, string $context, ?array $data = null): ?string
    {
        $data ??= $request->request->all();

        // 1. Honeypot : un visiteur humain ne remplit jamais ce champ caché.
        if (trim((string) ($data['ab_website'] ?? '')) !== '') {
            return $this->translator->trans('La vérification anti-robot a échoué. Veuillez réessayer.');
        }

        // 2. Le défi est à usage unique.
        $session = $request->getSession();
        $key = $this->sessionKey($context);
        $stored = $session->get($key);
        $session->remove($key);

        if (!is_array($stored) || empty($stored['token']) || empty($stored['answer_hash'])) {
            return $this->translator->trans('Le défi anti-robot a expiré. Rechargez la page et réessayez.');
        }

        $token = trim((string) ($data['ab_token'] ?? ''));
        if ($token === '' || !hash_equals((string) $stored['token'], $token)) {
            return $this->translator->trans('Le défi anti-robot est invalide. Rechargez la page et réessayez.');
        }

        if (time() > (int) $stored['expires_at']) {
            return $this->translator->trans('Le défi anti-robot a expiré. Rechargez la page et réessayez.');
        }

        // 3. Piège temporel : un bot soumet généralement le formulaire instantanément.
        if (time() - (int) $stored['issued_at'] < self::MIN_FILL_SECONDS) {
            return $this->translator->trans('Formulaire soumis trop rapidement. Patientez quelques secondes puis réessayez.');
        }

        $answer = preg_replace('/\s+/', '', trim((string) ($data['ab_answer'] ?? '')));
        if ($answer === '' || !hash_equals((string) $stored['answer_hash'], hash('sha256', $answer . '|' . $token))) {
            return $this->translator->trans('La réponse au défi anti-robot est incorrecte.');
        }

        return null;
    }

    private function sessionKey(string $context): string
    {
        return self::SESSION_PREFIX . preg_replace('/[^a-z0-9_]/i', '', $context);
    }
}
