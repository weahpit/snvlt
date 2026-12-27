<?php

namespace App\Service;

use App\Entity\User;

/**
 * Authentification a deux facteurs (TOTP compatible Google Authenticator / Authy).
 */
class TwoFactorService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 32): string
    {
        $bytes = random_bytes($length);
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::ALPHABET[ord($bytes[$i]) % 32];
        }
        return $secret;
    }

    public function getOtpAuthUri(User $user, string $secret): string
    {
        $label = rawurlencode('SNVLT:' . ($user->getEmail() ?: 'utilisateur'));
        return 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret)
            . '&issuer=' . rawurlencode('SNVLT') . '&algorithm=SHA1&digits=6&period=30';
    }

    /**
     * Verifie un code TOTP (fenetre +/- 30 secondes).
     */
    public function verifyCode(string $secret, string $code, ?int &$timeStep = null): bool
    {
        $code = preg_replace('/\s+/', '', trim($code));
        if (!preg_match('/^\d{6}$/', (string) $code)) {
            return false;
        }
        $key = $this->base32Decode($secret);
        if ($key === '') {
            return false;
        }
        $currentStep = (int) floor(time() / 30);
        foreach ([-1, 0, 1] as $offset) {
            $candidateStep = $currentStep + $offset;
            if (hash_equals($this->hotp($key, $candidateStep), (string) $code)) {
                $timeStep = $candidateStep;
                return true;
            }
        }
        return false;
    }

    /**
     * @return array<int, string> Codes de secours en clair (a afficher une seule fois)
     */
    public function generateBackupCodes(int $count = 8): array
    {
        $codes = [];
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($i = 0; $i < $count; $i++) {
            $code = '';
            for ($j = 0; $j < 8; $j++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $codes[] = substr($code, 0, 4) . '-' . substr($code, 4, 4);
        }
        return $codes;
    }

    /**
     * @param array<int, string> $codes
     * @return array<int, string>
     */
    public function hashBackupCodes(array $codes): array
    {
        $hashes = [];
        foreach ($codes as $code) {
            $hashes[] = password_hash($this->normalizeBackupCode($code), PASSWORD_DEFAULT);
        }
        return $hashes;
    }

    /**
     * Verifie un code TOTP ou un code de secours. Retourne les donnees a persister.
     *
     * @return array{ok: bool, step?: int, backup_codes?: array<int, string>}
     */
    public function verifyUserCode(User $user, string $code): array
    {
        $code = trim($code);
        $secret = (string) $user->getTwoFactorSecret();
        $step = null;
        if ($secret !== '' && $this->verifyCode($secret, $code, $step)) {
            $lastStep = $user->getTwoFactorLastStep();
            if ($lastStep === null || $step > $lastStep) {
                return ['ok' => true, 'step' => (int) $step];
            }
            return ['ok' => false];
        }

        $normalized = $this->normalizeBackupCode($code);
        $backupCodes = $user->getTwoFactorBackupCodes() ?? [];
        foreach ($backupCodes as $index => $hash) {
            if (is_string($hash) && password_verify($normalized, $hash)) {
                unset($backupCodes[$index]);
                return ['ok' => true, 'backup_codes' => array_values($backupCodes)];
            }
        }

        return ['ok' => false];
    }

    private function normalizeBackupCode(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    private function hotp(string $key, int $counter): string
    {
        $binaryCounter = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $secret));
        if ($secret === '') {
            return '';
        }
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';
        $map = array_flip(str_split(self::ALPHABET));
        foreach (str_split($secret) as $char) {
            if (!isset($map[$char])) {
                continue;
            }
            $buffer = ($buffer << 5) | $map[$char];
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }
        return $output;
    }
}
