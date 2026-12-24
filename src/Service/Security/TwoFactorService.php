<?php

namespace App\Service\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Gestion de l'authentification à double facteur (TOTP + codes de secours).
 */
class TwoFactorService
{
    public const SESSION_VERIFIED = 'snvlt_2fa_verified_user';
    public const SESSION_NEW_BACKUP_CODES = 'snvlt_2fa_new_backup_codes';
    public const SESSION_TARGET_PATH = 'snvlt_2fa_target_path';

    private const ISSUER = 'SNVLT';
    private const BACKUP_CODE_COUNT = 8;
    private const BACKUP_CODE_LENGTH = 8;
    private const BACKUP_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private TotpService $totp,
        private TwoFactorSecretCipher $cipher,
        private QrCodeService $qrCode,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Démarre l'activation : génère et enregistre un secret en attente de confirmation.
     *
     * @return string Le secret en clair (Base32) à afficher / encoder dans le QR code
     */
    public function beginSetup(User $user): string
    {
        $secret = $this->totp->generateSecret();

        $user->setTwoFactorEnabled(false);
        $user->setTwoFactorSecret($this->cipher->encrypt($secret));
        $user->setTwoFactorBackupCodes(null);
        $user->setTwoFactorConfirmedAt(null);
        $user->setTwoFactorLastStep(null);

        $this->entityManager->flush();

        return $secret;
    }

    public function cancelSetup(User $user): void
    {
        if ($user->isTwoFactorEnabled()) {
            return;
        }
        $user->setTwoFactorSecret(null);
        $user->setTwoFactorBackupCodes(null);
        $user->setTwoFactorConfirmedAt(null);
        $this->entityManager->flush();
    }

    /**
     * Confirme l'activation à partir d'un code TOTP valide et génère les codes de secours.
     *
     * @return array{0: bool, 1: list<string>} [succès, codes de secours en clair]
     */
    public function confirmSetup(User $user, string $code): array
    {
        $secret = $this->getDecryptedSecret($user);
        if ($secret === null) {
            return [false, []];
        }

        $step = $this->totp->verifyCode($secret, $code, 1, $user->getTwoFactorLastStep());
        if ($step === null) {
            return [false, []];
        }

        $plainCodes = $this->generateBackupCodes();

        $user->setTwoFactorBackupCodes($this->hashBackupCodes($plainCodes));
        $user->setTwoFactorEnabled(true);
        $user->setTwoFactorConfirmedAt(new \DateTimeImmutable());
        $user->setTwoFactorLastStep($step);
        $this->entityManager->flush();

        return [true, $plainCodes];
    }

    public function disable(User $user): void
    {
        $user->setTwoFactorEnabled(false);
        $user->setTwoFactorSecret(null);
        $user->setTwoFactorBackupCodes(null);
        $user->setTwoFactorConfirmedAt(null);
        $user->setTwoFactorLastStep(null);
        $this->entityManager->flush();
    }

    /**
     * Vérifie un code lors de la connexion (code TOTP à 6 chiffres ou code de secours).
     *
     * @return 'totp'|'backup'|null Le type de code accepté, ou null si invalide
     */
    public function verifyLoginCode(User $user, string $code): ?string
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        $secret = $this->getDecryptedSecret($user);
        if ($secret !== null) {
            $step = $this->totp->verifyCode($secret, $code, 1, $user->getTwoFactorLastStep());
            if ($step !== null) {
                $user->setTwoFactorLastStep($step);
                $this->entityManager->flush();

                return 'totp';
            }
        }

        if ($this->consumeBackupCode($user, $code)) {
            $this->entityManager->flush();

            return 'backup';
        }

        return null;
    }

    /**
     * @return list<string> Nouveaux codes de secours en clair (à afficher une seule fois)
     */
    public function regenerateBackupCodes(User $user): array
    {
        $plainCodes = $this->generateBackupCodes();
        $user->setTwoFactorBackupCodes($this->hashBackupCodes($plainCodes));
        $this->entityManager->flush();

        return $plainCodes;
    }

    /**
     * Contexte d'affichage pour la page de profil.
     *
     * @return array{enabled: bool, pending: bool, secret: ?string, secret_formatted: ?string, otpauth_uri: ?string, qr: ?string, backup_codes_count: int}
     */
    public function getProfileContext(User $user): array
    {
        $enabled = $user->isTwoFactorEnabled();
        $hasSecret = $user->getTwoFactorSecret() !== null && $user->getTwoFactorSecret() !== '';
        $pending = !$enabled && $hasSecret;

        $secret = null;
        $uri = null;
        $qr = null;

        if ($pending) {
            $secret = $this->getDecryptedSecret($user);
            if ($secret !== null) {
                $uri = $this->totp->getProvisioningUri($secret, (string) $user->getEmail(), self::ISSUER);
                $qr = $this->qrCode->dataUri($uri);
            }
        }

        $backupCodes = $user->getTwoFactorBackupCodes();

        return [
            'enabled' => $enabled,
            'pending' => $pending,
            'secret' => $secret,
            'secret_formatted' => $secret !== null ? trim(chunk_split($secret, 4, ' ')) : null,
            'otpauth_uri' => $uri,
            'qr' => $qr,
            'backup_codes_count' => is_array($backupCodes) ? count($backupCodes) : 0,
        ];
    }

    private function getDecryptedSecret(User $user): ?string
    {
        $secret = $this->cipher->decrypt($user->getTwoFactorSecret());

        return ($secret !== null && $secret !== '') ? $secret : null;
    }

    /**
     * @return list<string>
     */
    private function generateBackupCodes(): array
    {
        $codes = [];
        $alphabetLength = strlen(self::BACKUP_ALPHABET);

        for ($i = 0; $i < self::BACKUP_CODE_COUNT; $i++) {
            $raw = '';
            for ($j = 0; $j < self::BACKUP_CODE_LENGTH; $j++) {
                $raw .= self::BACKUP_ALPHABET[random_int(0, $alphabetLength - 1)];
            }
            $codes[] = substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
        }

        return $codes;
    }

    /**
     * @param list<string> $codes
     * @return list<string>
     */
    private function hashBackupCodes(array $codes): array
    {
        return array_map(
            fn (string $code): string => password_hash($this->normalizeBackupCode($code), PASSWORD_DEFAULT),
            $codes
        );
    }

    private function consumeBackupCode(User $user, string $code): bool
    {
        $hashes = $user->getTwoFactorBackupCodes();
        if (!is_array($hashes) || $hashes === []) {
            return false;
        }

        $normalized = $this->normalizeBackupCode($code);
        if (strlen($normalized) !== self::BACKUP_CODE_LENGTH) {
            return false;
        }

        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && password_verify($normalized, $hash)) {
                unset($hashes[$index]);
                $user->setTwoFactorBackupCodes(array_values($hashes));

                return true;
            }
        }

        return false;
    }

    private function normalizeBackupCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }
}
