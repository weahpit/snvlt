<?php

namespace App\Service\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Gere un jeton de session unique par utilisateur : a chaque nouvelle connexion,
 * les anciennes sessions ne correspondent plus au jeton enregistre et sont fermees.
 */
class SingleSessionService
{
    public const SESSION_KEY = 'snvlt_session_token';

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function start(User $user, Request $request): void
    {
        $token = bin2hex(random_bytes(32));

        if (is_callable([$user, 'setCurrentSessionToken'])) {
            $user->setCurrentSessionToken($token);
            $this->entityManager->flush();
        } else {
            // Compatibilite de deploiement : l'entite User du serveur peut encore etre
            // une version anterieure au correctif. On ecrit alors directement en base
            // pour ne jamais interrompre la connexion.
            $this->writeTokenToDatabase($user, $token);
        }

        if ($request->hasSession()) {
            $request->getSession()->set(self::SESSION_KEY, $token);
        }
    }

    /**
     * Retourne le jeton actif sans supposer que la methode existe dans l'entite deployee.
     */
    public function currentToken(User $user): ?string
    {
        if (is_callable([$user, 'getCurrentSessionToken'])) {
            $token = $user->getCurrentSessionToken();

            return is_string($token) && $token !== '' ? $token : null;
        }

        // Certaines versions intermediaires de l'entite peuvent avoir la propriete
        // sans le getter : on la lit par reflexion avant de passer en base.
        $reflection = new \ReflectionObject($user);
        if ($reflection->hasProperty('current_session_token')) {
            try {
                $property = $reflection->getProperty('current_session_token');
                $property->setAccessible(true);
                $token = $property->getValue($user);

                return is_string($token) && $token !== '' ? $token : null;
            } catch (\Throwable) {
                // On poursuit avec la lecture en base.
            }
        }

        return $this->readTokenFromDatabase($user);
    }

    private function writeTokenToDatabase(User $user, string $token): void
    {
        try {
            $this->entityManager->getConnection()->executeStatement(
                'UPDATE "user" SET current_session_token = :token WHERE id = :id',
                ['token' => $token, 'id' => $user->getId()]
            );
        } catch (\Throwable) {
            // Colonne ou table non migree : la session reste utilisable sans jeton unique.
        }
    }

    private function readTokenFromDatabase(User $user): ?string
    {
        try {
            $token = $this->entityManager->getConnection()->fetchOne(
                'SELECT current_session_token FROM "user" WHERE id = :id',
                ['id' => $user->getId()]
            );

            return is_string($token) && $token !== '' ? $token : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
