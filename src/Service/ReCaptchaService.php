<?php

namespace App\Service;

/**
 * Verification serveur Google reCAPTCHA v2/v3.
 */
class ReCaptchaService
{
    private string $lastError = '';

    public function getSiteKey(): string
    {
        return (string) ($_ENV['GOOGLE_RECAPTCHA_SITE_KEY']
            ?? $_SERVER['GOOGLE_RECAPTCHA_SITE_KEY']
            ?? getenv('GOOGLE_RECAPTCHA_SITE_KEY')
            ?: '');
    }

    public function getSecretKey(): string
    {
        return (string) ($_ENV['GOOGLE_RECAPTCHA_SECRET_KEY']
            ?? $_SERVER['GOOGLE_RECAPTCHA_SECRET_KEY']
            ?? getenv('GOOGLE_RECAPTCHA_SECRET_KEY')
            ?: '');
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function verify(string $token, ?string $remoteIp = null): bool
    {
        $this->lastError = '';
        $secret = $this->getSecretKey();
        if ($secret === '') {
            $this->lastError = 'La verification robot est indisponible : cle secrete reCAPTCHA manquante.';
            return false;
        }
        if (trim($token) === '') {
            $this->lastError = 'Veuillez valider la verification robot avant de vous connecter.';
            return false;
        }

        $payload = http_build_query([
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $remoteIp ?: '',
        ]);
        $response = $this->post('https://www.google.com/recaptcha/api/siteverify', $payload);
        if ($response === null || $response === '') {
            $this->lastError = 'Verification robot momentanement indisponible. Veuillez reessayer.';
            return false;
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data['success'])) {
            $this->lastError = 'Verification robot echouee. Veuillez cocher la case reCAPTCHA.';
            return false;
        }

        return true;
    }

    private function post(string $url, string $payload): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            ]);
            $result = curl_exec($ch);
            curl_close($ch);
            return is_string($result) ? $result : null;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 12,
                'ignore_errors' => true,
            ],
        ]);
        $result = @file_get_contents($url, false, $context);
        return is_string($result) ? $result : null;
    }
}
