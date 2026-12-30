<?php

namespace App\Service;

/**
 * Verification serveur Google reCAPTCHA v2/v3.
 */
class ReCaptchaService
{
    private string $lastError = '';
    private string $lastTransportError = '';

    public function getSiteKey(): string
    {
        return trim($this->env('GOOGLE_RECAPTCHA_SITE_KEY'));
    }

    public function getSecretKey(): string
    {
        return trim($this->env('GOOGLE_RECAPTCHA_SECRET_KEY'));
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function verify(string $token, ?string $remoteIp = null): bool
    {
        $this->lastError = '';
        $this->lastTransportError = '';

        $secret = $this->getSecretKey();
        if ($secret === '') {
            $this->lastError = 'La verification robot est indisponible : cle secrete reCAPTCHA manquante.';
            return false;
        }

        $token = trim($token);
        if ($token === '') {
            $this->lastError = 'Veuillez valider la verification robot avant de vous connecter.';
            return false;
        }

        $params = [
            'secret' => $secret,
            'response' => $token,
        ];
        // Google ignore ou refuse parfois une IP locale/privee en developpement.
        if ($remoteIp && filter_var($remoteIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $params['remoteip'] = $remoteIp;
        }
        $payload = http_build_query($params);

        $endpoints = [
            'https://www.google.com/recaptcha/api/siteverify',
            'https://www.recaptcha.net/recaptcha/api/siteverify',
        ];

        $networkError = '';
        foreach ($endpoints as $endpoint) {
            $result = $this->post($endpoint, $payload);
            if ($result['body'] === null || $result['body'] === '') {
                $networkError = $result['error'];
                continue;
            }

            $data = json_decode($result['body'], true);
            if (!is_array($data)) {
                $networkError = 'Reponse Google invalide (HTTP ' . $result['http_code'] . ')';
                continue;
            }

            if (!empty($data['success'])) {
                return true;
            }

            $codes = isset($data['error-codes']) && is_array($data['error-codes'])
                ? implode(', ', array_map('strval', $data['error-codes']))
                : 'aucun code';
            $this->lastError = 'Verification robot echouee. Veuillez cocher la case reCAPTCHA.';
            if ($this->isDev()) {
                $this->lastError .= ' [' . $codes . ']';
            }
            $this->lastTransportError = 'Google a refuse le jeton : ' . $codes;
            error_log('[SNVLT reCAPTCHA] ' . $this->lastTransportError);
            return false;
        }

        $this->lastTransportError = $networkError ?: 'aucune reponse de Google';
        $this->lastError = 'Verification robot momentanement indisponible. Veuillez reessayer.';
        if ($this->isDev()) {
            $this->lastError .= ' [' . $this->lastTransportError . ']';
        }
        error_log('[SNVLT reCAPTCHA] Echec de la verification serveur : ' . $this->lastTransportError);

        return false;
    }

    private function env(string $name): string
    {
        $values = [
            $_ENV[$name] ?? null,
            $_SERVER[$name] ?? null,
            getenv($name) ?: null,
        ];
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }
        return '';
    }

    private function isDev(): bool
    {
        $appEnv = strtolower($this->env('APP_ENV'));
        return $appEnv === 'dev' || $appEnv === 'test' || $appEnv === 'local';
    }

    /**
     * @return array{body: ?string, error: string, http_code: int}
     */
    private function post(string $url, string $payload): array
    {
        if (function_exists('curl_init')) {
            $result = $this->postWithCurl($url, $payload, true);
            if ($result['body'] === null || $result['body'] === '') {
                // Certains reseaux locaux resolvent Google en IPv6 sans connectivite IPv6.
                if ($this->isConnectionError($result['error'])) {
                    $result = $this->postWithCurl($url, $payload, true, true);
                }
            }
            if ($result['body'] === null || $result['body'] === '') {
                // En developpement uniquement, certains postes Windows n'ont pas de
                // bundle CA cURL valide. On retente sans verification SSL pour
                // diagnostiquer, sans jamais desactiver cette verification en production.
                if ($this->isDev() && $this->isSslError($result['error'])) {
                    $result = $this->postWithCurl($url, $payload, false);
                }
            }
            if ($result['body'] !== null && $result['body'] !== '') {
                return $result;
            }
            // Dernier recours : flux PHP si cURL est indisponible ou bloque.
            $fallback = $this->postWithStream($url, $payload);
            if ($fallback['body'] === null && $this->isDev() && $this->isSslError($fallback['error'])) {
                $fallback = $this->postWithStream($url, $payload, false);
            }
            if ($fallback['body'] !== null && $fallback['body'] !== '') {
                return $fallback;
            }
            if ($result['error'] !== '') {
                return $result;
            }
            return $fallback;
        }

        return $this->postWithStream($url, $payload);
    }

    /**
     * @return array{body: ?string, error: string, http_code: int}
     */
    private function postWithCurl(string $url, string $payload, bool $verifySsl, bool $forceIpv4 = false): array
    {
        $ch = curl_init($url);
        $options = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_USERAGENT => 'SNVLT-reCAPTCHA/1.0',
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ];
        if ($forceIpv4 && defined('CURL_IPRESOLVE_V4')) {
            $options[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        if ($verifySsl) {
            $cert = $this->findCaBundle();
            if ($cert !== null) {
                $options[CURLOPT_CAINFO] = $cert;
            }
        }
        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            return [
                'body' => null,
                'error' => 'cURL ' . $errno . ' : ' . ($error !== '' ? $error : 'erreur reseau'),
                'http_code' => $httpCode,
            ];
        }

        return [
            'body' => is_string($body) ? $body : null,
            'error' => is_string($body) && $body !== '' ? '' : 'Reponse vide (HTTP ' . $httpCode . ')',
            'http_code' => $httpCode,
        ];
    }

    /**
     * @return array{body: ?string, error: string, http_code: int}
     */
    private function postWithStream(string $url, string $payload, bool $verifySsl = true): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => $verifySsl,
                'verify_peer_name' => $verifySsl,
            ],
        ]);
        $body = @file_get_contents($url, false, $context);
        $httpCode = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $httpCode = (int) $m[1];
        }
        if ($body === false) {
            $last = error_get_last();
            return [
                'body' => null,
                'error' => 'flux PHP : ' . ($last['message'] ?? 'echec de la requete'),
                'http_code' => $httpCode,
            ];
        }
        return [
            'body' => is_string($body) ? $body : null,
            'error' => $body === '' ? 'Reponse vide (HTTP ' . $httpCode . ')' : '',
            'http_code' => $httpCode,
        ];
    }

    private function isConnectionError(string $error): bool
    {
        $error = strtolower($error);
        return str_contains($error, 'curl 7 :')
            || str_contains($error, 'curl 6 :')
            || str_contains($error, 'curl 28')
            || str_contains($error, 'timed out')
            || str_contains($error, 'could not resolve')
            || str_contains($error, 'failed to connect');
    }

    private function isSslError(string $error): bool
    {
        $error = strtolower($error);
        return str_contains($error, 'ssl')
            || str_contains($error, 'certificate')
            || str_contains($error, 'cacert')
            || str_contains($error, 'curl 60')
            || str_contains($error, 'curl 51')
            || str_contains($error, 'curl 58')
            || str_contains($error, 'curl 77');
    }

    private function findCaBundle(): ?string
    {
        if (function_exists('openssl_get_cert_locations')) {
            $locations = openssl_get_cert_locations();
            foreach (['default_cert_file', 'default_cert_file_env'] as $key) {
                if (!empty($locations[$key]) && is_file($locations[$key])) {
                    return $locations[$key];
                }
            }
        }
        if (defined('PHP_WINDOWS_VERSION_BUILD')) {
            foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/wamp64/bin/php/cacert.pem', 'C:/php/extras/ssl/cacert.pem'] as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }
        return null;
    }
}
