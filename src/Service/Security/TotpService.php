<?php

namespace App\Service\Security;

/**
 * Implémentation autonome de TOTP (RFC 6238) basée sur HOTP (RFC 4226).
 * Compatible Google Authenticator, Microsoft Authenticator, Authy, etc.
 */
class TotpService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const PERIOD = 30;
    private const DIGITS = 6;
    private const SECRET_BYTES = 20; // 160 bits, recommandation RFC 4226

    /**
     * Génère un nouveau secret Base32 (sans padding).
     */
    public function generateSecret(): string
    {
        return $this->base32Encode(random_bytes(self::SECRET_BYTES));
    }

    /**
     * Construit l'URI otpauth:// à encoder dans le QR code.
     */
    public function getProvisioningUri(string $secret, string $account, string $issuer = 'SNVLT'): string
    {
        $label = rawurlencode($issuer) . ':' . rawurlencode($account);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $label,
            rawurlencode($secret),
            rawurlencode($issuer),
            self::DIGITS,
            self::PERIOD
        );
    }

    /**
     * Vérifie un code TOTP et retourne le pas de temps (time step) accepté, ou null.
     *
     * @param int|null $lastStep Dernier pas déjà utilisé (protection contre le rejeu)
     * @param int|null $now      Timestamp de référence (tests)
     */
    public function verifyCode(string $secret, string $code, int $window = 1, ?int $lastStep = null, ?int $now = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (!is_string($code) || !preg_match('/^\d{6}$/', $code)) {
            return null;
        }

        $key = $this->base32Decode($secret);
        if ($key === '') {
            return null;
        }

        $currentStep = intdiv($now ?? time(), self::PERIOD);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $step = $currentStep + $offset;
            if ($step < 0) {
                continue;
            }
            if ($lastStep !== null && $step <= $lastStep) {
                continue;
            }
            if (hash_equals($this->hotp($key, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Retourne le pas de temps courant (utile pour les tests / l'anti-rejeu).
     */
    public function getCurrentStep(?int $now = null): int
    {
        return intdiv($now ?? time(), self::PERIOD);
    }

    /**
     * Calcule un code HOTP pour un compteur donné.
     */
    public function hotp(string $binaryKey, int $counter): string
    {
        // Compteur 64 bits big-endian (partie haute à 0 pour nos valeurs).
        $binaryCounter = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $binaryKey, true);

        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($value % 1000000), self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $binary): string
    {
        $encoded = '';
        $bits = 0;
        $value = 0;
        $length = strlen($binary);

        for ($i = 0; $i < $length; $i++) {
            $value = ($value << 8) | ord($binary[$i]);
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $encoded .= self::ALPHABET[($value >> $bits) & 31];
            }
            if ($bits > 0) {
                $value &= (1 << $bits) - 1;
            } else {
                $value = 0;
            }
        }

        if ($bits > 0) {
            $encoded .= self::ALPHABET[($value << (5 - $bits)) & 31];
        }

        return $encoded;
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret));
        if ($secret === '') {
            return '';
        }

        $binary = '';
        $bits = 0;
        $value = 0;

        foreach (str_split($secret) as $char) {
            $position = strpos(self::ALPHABET, $char);
            if ($position === false) {
                continue;
            }
            $value = ($value << 5) | $position;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $binary .= chr(($value >> $bits) & 0xFF);
                if ($bits > 0) {
                    $value &= (1 << $bits) - 1;
                } else {
                    $value = 0;
                }
            }
        }

        return $binary;
    }
}
